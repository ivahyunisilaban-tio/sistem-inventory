<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarehouseLocationController extends Controller
{
    /**
     * Menampilkan daftar lokasi rak.
     */
    public function index(Request $request)
    {
        $query = WarehouseLocation::with('warehouse');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('rack_code', 'like', "%{$search}%")
                    ->orWhere('location_name', 'like', "%{$search}%")
                    ->orWhereHas('warehouse', function ($warehouseQuery) use ($search) {
                        $warehouseQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $locations = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return view('warehouse_locations.index', compact('locations'));
    }

    /**
     * Menampilkan form tambah lokasi rak.
     */
    public function create()
    {
        $warehouses = Warehouse::orderBy('name')->get();

        return view('warehouse_locations.create', compact('warehouses'));
    }

    /**
     * Menyimpan lokasi rak baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => [
                'required',
                'exists:warehouses,id',
            ],
            'rack_code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('warehouse_locations', 'rack_code')
                    ->where(fn ($query) => $query->where('warehouse_id', $request->warehouse_id)),
            ],
            'location_name' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
            ],
        ]);

        $location = WarehouseLocation::create($validated);

        $location->load('warehouse');

        app(AuditLogService::class)->created(
            'Lokasi Rak',
            'Menambahkan lokasi rak: ' . $location->rack_code
                . ' pada gudang ' . $location->warehouse->name,
            [
                'warehouse_id' => $location->warehouse_id,
                'warehouse_name' => $location->warehouse->name,
                'rack_code' => $location->rack_code,
                'location_name' => $location->location_name,
                'description' => $location->description,
            ]
        );

        return redirect()
            ->route('warehouse-locations.index')
            ->with('success', 'Lokasi rak berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit lokasi rak.
     */
    public function edit(WarehouseLocation $warehouseLocation)
    {
        $warehouses = Warehouse::orderBy('name')->get();

        $location = $warehouseLocation;

        return view('warehouse_locations.edit', compact(
            'location',
            'warehouses'
        ));
    }

    /**
     * Memperbarui lokasi rak.
     */
    public function update(Request $request, WarehouseLocation $warehouseLocation)
    {
        $validated = $request->validate([
            'warehouse_id' => [
                'required',
                'exists:warehouses,id',
            ],
            'rack_code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('warehouse_locations', 'rack_code')
                    ->where(fn ($query) => $query->where('warehouse_id', $request->warehouse_id))
                    ->ignore($warehouseLocation->id),
            ],
            'location_name' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
            ],
        ]);

        $fields = [
            'warehouse_id',
            'rack_code',
            'location_name',
            'description',
        ];

        $oldValues = $warehouseLocation->only($fields);
        $oldValues['warehouse_name'] = $warehouseLocation->warehouse?->name;

        $warehouseLocation->update($validated);

        $warehouseLocation->load('warehouse');

        $newValues = $warehouseLocation->fresh()
            ->load('warehouse')
            ->only($fields);

        $newValues['warehouse_name'] = $warehouseLocation->warehouse?->name;

        app(AuditLogService::class)->updated(
            'Lokasi Rak',
            'Mengubah lokasi rak: ' . $warehouseLocation->rack_code,
            $oldValues,
            $newValues
        );

        return redirect()
            ->route('warehouse-locations.index')
            ->with('success', 'Lokasi rak berhasil diperbarui.');
    }

    /**
     * Menghapus lokasi rak.
     */
    public function destroy(WarehouseLocation $warehouseLocation)
    {
        // Lokasi tidak boleh dihapus jika masih memiliki stok.
        if ($warehouseLocation->stocks()->exists()) {
            return redirect()
                ->route('warehouse-locations.index')
                ->with('error', 'Lokasi rak tidak dapat dihapus karena masih memiliki data stok.');
        }

        // Lokasi tidak boleh dihapus jika sudah digunakan dalam transaksi.
        if (
            $warehouseLocation->stockInDetails()->exists()
            || $warehouseLocation->stockOutDetails()->exists()
            || $warehouseLocation->stockOpnameDetails()->exists()
        ) {
            return redirect()
                ->route('warehouse-locations.index')
                ->with('error', 'Lokasi rak tidak dapat dihapus karena sudah digunakan dalam riwayat transaksi.');
        }

        $warehouseLocation->load('warehouse');

        $oldValues = [
            'warehouse_id' => $warehouseLocation->warehouse_id,
            'warehouse_name' => $warehouseLocation->warehouse?->name,
            'rack_code' => $warehouseLocation->rack_code,
            'location_name' => $warehouseLocation->location_name,
            'description' => $warehouseLocation->description,
        ];

        $rackCode = $warehouseLocation->rack_code;

        $warehouseLocation->delete();

        app(AuditLogService::class)->deleted(
            'Lokasi Rak',
            'Menghapus lokasi rak: ' . $rackCode,
            $oldValues
        );

        return redirect()
            ->route('warehouse-locations.index')
            ->with('success', 'Lokasi rak berhasil dihapus.');
    }
}
