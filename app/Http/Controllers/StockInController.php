<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\StockIn;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockInController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $stockIns = StockIn::with(['supplier', 'warehouse', 'user'])
            ->when($search, function ($query) use ($search) {
                $query->where('transaction_code', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('stock_ins.index', compact('stockIns'));
    }

    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();
        $warehouses = Warehouse::with('locations')->orderBy('name')->get();
        $items = Item::where('is_active', true)->orderBy('name')->get();

        return view('stock_ins.create', compact(
            'suppliers',
            'warehouses',
            'items'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'transaction_date' => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],

            'details' => ['required', 'array', 'min:1'],
            'details.*.item_id' => ['required', 'exists:items,id'],
            'details.*.warehouse_location_id' => [
                'required',
                'exists:warehouse_locations,id'
            ],
            'details.*.quantity' => ['required', 'integer', 'min:1'],
            'details.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($validated) {
            $transactionCode = 'BM-' . now()->format('Ymd') . '-' .
                Str::upper(Str::random(6));

            $stockIn = StockIn::create([
                'transaction_code' => $transactionCode,
                'supplier_id' => $validated['supplier_id'] ?? null,
                'warehouse_id' => $validated['warehouse_id'],
                'user_id' => auth()->id(),
                'transaction_date' => $validated['transaction_date'],
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['details'] as $detail) {
                $location = WarehouseLocation::whereKey(
                    $detail['warehouse_location_id']
                )->lockForUpdate()->firstOrFail();

                if ((int) $location->warehouse_id !== (int) $validated['warehouse_id']) {
                    throw ValidationException::withMessages([
                        'details' => 'Lokasi rak harus berasal dari gudang yang dipilih.',
                    ]);
                }

                $item = Item::whereKey($detail['item_id'])
                    ->where('is_active', true)
                    ->first();

                if (!$item) {
                    throw ValidationException::withMessages([
                        'details' => 'Barang tidak ditemukan atau sudah tidak aktif.',
                    ]);
                }

                $quantity = (int) $detail['quantity'];
                $unitPrice = (float) $detail['unit_price'];

                $stockIn->details()->create([
                    'item_id' => $item->id,
                    'warehouse_location_id' => $location->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $quantity * $unitPrice,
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
            }
        });

        return redirect()
            ->route('stock-ins.index')
            ->with('success', 'Transaksi barang masuk berhasil disimpan dan stok telah diperbarui.');
    }
}
