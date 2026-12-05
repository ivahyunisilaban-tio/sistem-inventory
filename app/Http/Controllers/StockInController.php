<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Stock;
use App\Models\StockIn;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockInController extends Controller
{
    /**
     * Menampilkan daftar transaksi barang masuk.
     */
    public function index(Request $request)
    {
        $query = StockIn::with([
            'supplier',
            'warehouse',
            'user',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }

        $stockIns = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return view('stock_ins.index', compact('stockIns'));
    }

    /**
     * Menampilkan form transaksi barang masuk.
     */
    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();

        $warehouses = Warehouse::with('locations')
            ->orderBy('name')
            ->get();

        $items = Item::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('stock_ins.create', compact(
            'suppliers',
            'warehouses',
            'items'
        ));
    }

    /**
     * Menyimpan transaksi barang masuk.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => [
                'nullable',
                'exists:suppliers,id',
            ],
            'warehouse_id' => [
                'required',
                'exists:warehouses,id',
            ],
            'transaction_date' => [
                'required',
                'date',
            ],
            'reference_number' => [
                'nullable',
                'string',
                'max:100',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
            'details' => [
                'required',
                'array',
                'min:1',
            ],
            'details.*.item_id' => [
                'required',
                'exists:items,id',
            ],
            'details.*.warehouse_location_id' => [
                'required',
                'exists:warehouse_locations,id',
            ],
            'details.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],
            'details.*.unit_price' => [
                'required',
                'numeric',
                'min:0',
            ],
        ]);

        $stockIn = DB::transaction(function () use ($validated) {

            $transactionCode = 'BM-'
                . now()->format('Ymd')
                . '-'
                . strtoupper(Str::random(6));

            $stockIn = StockIn::create([
                'transaction_code' => $transactionCode,
                'supplier_id' => $validated['supplier_id'] ?? null,
                'warehouse_id' => $validated['warehouse_id'],
                'user_id' => auth()->id(),
                'transaction_date' => $validated['transaction_date'],
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $totalQuantity = 0;
            $totalValue = 0;
            $auditDetails = [];
            $affectedItemIds = [];

            foreach ($validated['details'] as $detail) {

                $location = WarehouseLocation::whereKey(
                    $detail['warehouse_location_id']
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $location->warehouse_id !== (int) $validated['warehouse_id']) {
                    throw ValidationException::withMessages([
                        'details' => 'Lokasi rak tidak sesuai dengan gudang yang dipilih.',
                    ]);
                }

                // Barang harus aktif dan belum dihapus.
                $item = Item::whereKey($detail['item_id'])
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (!$item) {
                    throw ValidationException::withMessages([
                        'details' => 'Barang tidak ditemukan, sudah dihapus, atau sedang tidak aktif.',
                    ]);
                }

                $quantity = (int) $detail['quantity'];
                $unitPrice = (float) $detail['unit_price'];
                $subtotal = $quantity * $unitPrice;

                $stockIn->details()->create([
                    'item_id' => $item->id,
                    'warehouse_location_id' => $location->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);

                $stock = Stock::firstOrCreate(
                    [
                        'item_id' => $item->id,
                        'warehouse_location_id' => $location->id,
                    ],
                    [
                        'quantity' => 0,
                    ]
                );

                $stock = Stock::whereKey($stock->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $stock->increment('quantity', $quantity);

                $totalQuantity += $quantity;
                $totalValue += $subtotal;

                $affectedItemIds[] = $item->id;

                $auditDetails[] = [
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'location' => $location->rack_code,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ];
            }

            return [
                'stock_in' => $stockIn,
                'total_quantity' => $totalQuantity,
                'total_value' => $totalValue,
                'details' => $auditDetails,
                'affected_item_ids' => array_values(
                    array_unique($affectedItemIds)
                ),
            ];
        });

        $savedStockIn = $stockIn['stock_in'];

        // AUDIT LOG
        app(AuditLogService::class)->created(
            'Barang Masuk',
            'Mencatat transaksi barang masuk: '
                . $savedStockIn->transaction_code,
            [
                'transaction_code' => $savedStockIn->transaction_code,
                'warehouse_id' => $savedStockIn->warehouse_id,
                'supplier_id' => $savedStockIn->supplier_id,
                'transaction_date' => $savedStockIn->transaction_date,
                'reference_number' => $savedStockIn->reference_number,
                'total_quantity' => $stockIn['total_quantity'],
                'total_value' => $stockIn['total_value'],
                'details' => $stockIn['details'],
            ]
        );

        // NOTIFIKASI AKTIVITAS BARANG MASUK
        $notificationService = app(NotificationService::class);

        $notificationService->notifyStockActivity(
            'Barang Masuk',
            'Transaksi barang masuk berhasil dicatat dengan total '
                . number_format(
                    $stockIn['total_quantity'],
                    0,
                    ',',
                    '.'
                )
                . ' unit barang.',
            $savedStockIn->transaction_code
        );

        // PERIKSA STOK MINIMUM SETELAH TRANSAKSI
        $items = Item::whereIn(
            'id',
            $stockIn['affected_item_ids']
        )->get();

        foreach ($items as $item) {
            $notificationService->checkItemStock($item);
        }

        return redirect()
            ->route('stock-ins.index')
            ->with('success', 'Transaksi barang masuk berhasil disimpan.');
    }
}
