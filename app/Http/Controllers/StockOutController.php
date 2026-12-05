<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Stock;
use App\Models\StockOut;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockOutController extends Controller
{
    /**
     * Menampilkan daftar transaksi barang keluar.
     */
    public function index(Request $request)
    {
        $query = StockOut::with([
            'warehouse',
            'user',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%");
            });
        }

        $stockOuts = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return view('stock_outs.index', compact('stockOuts'));
    }

    /**
     * Menampilkan form transaksi barang keluar.
     */
    public function create()
    {
        $warehouses = Warehouse::with('locations')
            ->orderBy('name')
            ->get();

        $items = Item::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('stock_outs.create', compact(
            'warehouses',
            'items'
        ));
    }

    /**
     * Menyimpan transaksi barang keluar.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => [
                'required',
                'exists:warehouses,id',
            ],
            'transaction_date' => [
                'required',
                'date',
            ],
            'recipient_name' => [
                'nullable',
                'string',
                'max:255',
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
        ]);

        $result = DB::transaction(function () use ($validated) {

            $transactionCode = 'BK-'
                . now()->format('Ymd')
                . '-'
                . strtoupper(Str::random(6));

            $stockOut = StockOut::create([
                'transaction_code' => $transactionCode,
                'warehouse_id' => $validated['warehouse_id'],
                'user_id' => auth()->id(),
                'transaction_date' => $validated['transaction_date'],
                'recipient_name' => $validated['recipient_name'] ?? null,
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $totalQuantity = 0;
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

                $item = Item::whereKey($detail['item_id'])
                    ->where('is_active', true)
                    ->first();

                if (!$item) {
                    throw ValidationException::withMessages([
                        'details' => 'Barang tidak ditemukan atau sedang tidak aktif.',
                    ]);
                }

                $quantity = (int) $detail['quantity'];

                $stock = Stock::where('item_id', $item->id)
                    ->where('warehouse_location_id', $location->id)
                    ->lockForUpdate()
                    ->first();

                if (!$stock || $stock->quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'details' => 'Stok barang ' . $item->name
                            . ' tidak mencukupi di lokasi '
                            . $location->rack_code . '.',
                    ]);
                }

                $stockOut->details()->create([
                    'item_id' => $item->id,
                    'warehouse_location_id' => $location->id,
                    'quantity' => $quantity,
                ]);

                $stock->decrement('quantity', $quantity);

                $totalQuantity += $quantity;

                $affectedItemIds[] = $item->id;

                $auditDetails[] = [
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'location' => $location->rack_code,
                    'quantity' => $quantity,
                ];
            }

            return [
                'stock_out' => $stockOut,
                'total_quantity' => $totalQuantity,
                'details' => $auditDetails,
                'affected_item_ids' => array_unique($affectedItemIds),
            ];
        });

        $savedStockOut = $result['stock_out'];

        // AUDIT LOG
        app(AuditLogService::class)->created(
            'Barang Keluar',
            'Mencatat transaksi barang keluar: ' . $savedStockOut->transaction_code,
            [
                'transaction_code' => $savedStockOut->transaction_code,
                'warehouse_id' => $savedStockOut->warehouse_id,
                'transaction_date' => $savedStockOut->transaction_date,
                'recipient_name' => $savedStockOut->recipient_name,
                'reference_number' => $savedStockOut->reference_number,
                'total_quantity' => $result['total_quantity'],
                'details' => $result['details'],
            ]
        );

        // NOTIFIKASI AKTIVITAS BARANG KELUAR
        $notificationService = app(NotificationService::class);

        $notificationService->notifyStockActivity(
            'Barang Keluar',
            'Transaksi barang keluar berhasil dicatat dengan total '
                . number_format($result['total_quantity'], 0, ',', '.')
                . ' unit barang.',
            $savedStockOut->transaction_code
        );

        // PERIKSA STOK MINIMUM SETELAH TRANSAKSI
        $items = Item::whereIn('id', $result['affected_item_ids'])->get();

        foreach ($items as $item) {
            $notificationService->checkItemStock($item);
        }

        return redirect()
            ->route('stock-outs.index')
            ->with('success', 'Transaksi barang keluar berhasil disimpan.');
    }
}
