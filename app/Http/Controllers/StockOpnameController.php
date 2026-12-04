<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\StockOpname;
use App\Models\Item;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockOpnameController extends Controller
{
    public function index(Request $request)
    {
        $query = StockOpname::with([
            'warehouse',
            'user',
            'approver',
            'details.item',
            'details.warehouseLocation',
        ])->withCount('details');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('opname_code', 'like', "%{$search}%")
                    ->orWhereHas('warehouse', function ($warehouseQuery) use ($search) {
                        $warehouseQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $opnames = $query->latest('opname_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('stock_opnames.index', compact('opnames'));
    }

    public function create()
    {
        $warehouses = Warehouse::with('locations')
            ->orderBy('name')
            ->get();

        $items = Item::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('stock_opnames.create', compact(
            'warehouses',
            'items'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'opname_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],

            'details' => ['required', 'array', 'min:1'],
            'details.*.item_id' => ['required', 'exists:items,id'],
            'details.*.warehouse_location_id' => [
                'required',
                'exists:warehouse_locations,id'
            ],
            'details.*.physical_quantity' => [
                'required',
                'integer',
                'min:0'
            ],
        ]);

        DB::transaction(function () use ($validated) {
            $opname = StockOpname::create([
                'opname_code' => 'OP-' . now()->format('Ymd') . '-' .
                    Str::upper(Str::random(6)),
                'warehouse_id' => $validated['warehouse_id'],
                'user_id' => auth()->id(),
                'opname_date' => $validated['opname_date'],
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);

            $seen = [];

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
                        'details' => 'Barang tidak ditemukan atau tidak aktif.',
                    ]);
                }

                $key = $item->id . '-' . $location->id;

                if (isset($seen[$key])) {
                    throw ValidationException::withMessages([
                        'details' => 'Barang dan lokasi rak yang sama tidak boleh dimasukkan dua kali.',
                    ]);
                }

                $seen[$key] = true;

                $stock = Stock::where('item_id', $item->id)
                    ->where('warehouse_location_id', $location->id)
                    ->lockForUpdate()
                    ->first();

                $systemQuantity = $stock ? $stock->quantity : 0;
                $physicalQuantity = (int) $detail['physical_quantity'];

                $opname->details()->create([
                    'item_id' => $item->id,
                    'warehouse_location_id' => $location->id,
                    'system_quantity' => $systemQuantity,
                    'physical_quantity' => $physicalQuantity,
                    'difference' => $physicalQuantity - $systemQuantity,
                ]);
            }
        });

        return redirect()
            ->route('stock-opnames.index')
            ->with('success', 'Data stock opname berhasil dibuat dan menunggu persetujuan Admin.');
    }

    public function approve(Request $request, StockOpname $stockOpname)
    {
        $validated = $request->validate([
            'approval_notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($stockOpname, $validated) {
            $opname = StockOpname::whereKey($stockOpname->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($opname->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Stock opname ini sudah diproses sebelumnya.',
                ]);
            }

            $details = $opname->details()->get();

            foreach ($details as $detail) {
                $location = WarehouseLocation::whereKey(
                    $detail->warehouse_location_id
                )->lockForUpdate()->firstOrFail();

                $stock = Stock::where('item_id', $detail->item_id)
                    ->where('warehouse_location_id', $detail->warehouse_location_id)
                    ->lockForUpdate()
                    ->first();

                if (!$stock) {
                    $stock = Stock::create([
                        'item_id' => $detail->item_id,
                        'warehouse_location_id' => $detail->warehouse_location_id,
                        'quantity' => $detail->physical_quantity,
                    ]);
                } else {
                    $stock->update([
                        'quantity' => $detail->physical_quantity,
                    ]);
                }
            }

            $opname->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'approval_notes' => $validated['approval_notes'] ?? null,
            ]);
        });

        return redirect()
            ->route('stock-opnames.index')
            ->with('success', 'Stock opname disetujui dan stok telah disesuaikan.');
    }

    public function reject(Request $request, StockOpname $stockOpname)
    {
        $validated = $request->validate([
            'approval_notes' => ['required', 'string'],
        ]);

        $opname = StockOpname::whereKey($stockOpname->id)
            ->where('status', 'pending')
            ->firstOrFail();

        $opname->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_notes' => $validated['approval_notes'],
        ]);

        return redirect()
            ->route('stock-opnames.index')
            ->with('success', 'Stock opname ditolak.');
    }
}
