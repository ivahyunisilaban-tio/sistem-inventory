<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarehouseLocationController extends Controller
{
    public function index(Request $request)
    {
        $locations = WarehouseLocation::with('warehouse')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('rack_code', 'like', "%{$search}%")
                      ->orWhere('location_name', 'like', "%{$search}%")
                      ->orWhereHas('warehouse', function ($warehouseQuery) use ($search) {
                          $warehouseQuery->where('name', 'like', "%{$search}%");
                      });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('warehouse_locations.index', compact('locations'));
    }

    public function create()
    {
        $warehouses = Warehouse::orderBy('name')->get();

        return view('warehouse_locations.create', compact('warehouses'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'rack_code' => [
                'required', 'string', 'max:50',
                Rule::unique('warehouse_locations')
                    ->where('warehouse_id', $request->warehouse_id),
            ],
            'location_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        WarehouseLocation::create($validated);

        return redirect()->route('warehouse-locations.index')
            ->with('success', 'Lokasi rak berhasil ditambahkan.');
    }

    public function edit(WarehouseLocation $warehouseLocation)
    {
        $warehouses = Warehouse::orderBy('name')->get();

        return view('warehouse_locations.edit', compact(
            'warehouseLocation',
            'warehouses'
        ));
    }

    public function update(Request $request, WarehouseLocation $warehouseLocation)
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'rack_code' => [
                'required', 'string', 'max:50',
                Rule::unique('warehouse_locations')
                    ->where('warehouse_id', $request->warehouse_id)
                    ->ignore($warehouseLocation->id),
            ],
            'location_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $warehouseLocation->update($validated);

        return redirect()->route('warehouse-locations.index')
            ->with('success', 'Lokasi rak berhasil diperbarui.');
    }

    public function destroy(WarehouseLocation $warehouseLocation)
    {
        $warehouseLocation->delete();

        return redirect()->route('warehouse-locations.index')
            ->with('success', 'Lokasi rak berhasil dihapus.');
    }
}
