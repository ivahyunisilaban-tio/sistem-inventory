<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\StockOut;
use App\Models\Item;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockOutController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $stockOuts = StockOut::with(['warehouse', 'user'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('transaction_code', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhere('recipient_name', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('stock_outs.index', compact('stockOuts'));
    }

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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'transaction_date' => ['required', 'date'],
            'recipient_name' => ['nullable', 'string', 'max:150'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],

            'details' => ['required', 'array', 'min:1'],
            'details.*.item_id' => ['required', 'exists:items,id'],
            'details.*.warehouse_location_id' => [
                'required',
                'exists:warehouse_locations,id'
            ],
            'details.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($validated) {
            $stockOut = StockOut::create([
                'transaction_code' => 'BK-' . now()->format('Ymd') . '-' .
                    Str::upper(Str::random(6)),
                'warehouse_id' => $validated['warehouse_id'],
                'user_id' => auth()->id(),
                'transaction_date' => $validated['transaction_date'],
                'recipient_name' => $validated['recipient_name'] ?? null,
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['details'] as $detail) {
                $location = WarehouseLocation::whereKey(
                    $detail['warehouse_location_id']
                )->lockForUpdate()->firstOrFail();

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
                        'details' => 'Barang tidak ditemukan atau sudah tidak aktif.',
                    ]);
                }

                $stock = Stock::where('item_id', $item->id)
                    ->where('warehouse_location_id', $location->id)
                    ->lockForUpdate()
                    ->first();

                $quantity = (int) $detail['quantity'];

                if (!$stock || $stock->quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'details' => "Stok {$item->name} tidak mencukupi pada lokasi {$location->rack_code}.",
                    ]);
                }

                $stockOut->details()->create([
                    'item_id' => $item->id,
                    'warehouse_location_id' => $location->id,
                    'quantity' => $quantity,
                ]);

                $stock->decrement('quantity', $quantity);
            }
        });

        return redirect()
            ->route('stock-outs.index')
            ->with('success', 'Transaksi barang keluar berhasil disimpan dan stok telah diperbarui.');
    }
}
