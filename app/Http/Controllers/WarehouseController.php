<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    /**
     * Menampilkan daftar gudang.
     */
    public function index(Request $request)
    {
        $query = Warehouse::withCount('locations');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $warehouses = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return view('warehouses.index', compact('warehouses'));
    }

    /**
     * Menampilkan form tambah gudang.
     */
    public function create()
    {
        return view('warehouses.create');
    }

    /**
     * Menyimpan gudang baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'address' => [
                'nullable',
                'string',
            ],
            'description' => [
                'nullable',
                'string',
            ],
        ]);

        $warehouse = Warehouse::create($validated);

        app(AuditLogService::class)->created(
            'Gudang',
            'Menambahkan gudang: ' . $warehouse->name,
            [
                'name' => $warehouse->name,
                'address' => $warehouse->address,
                'description' => $warehouse->description,
            ]
        );

        return redirect()
            ->route('warehouses.index')
            ->with('success', 'Gudang berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit gudang.
     */
    public function edit(Warehouse $warehouse)
    {
        return view('warehouses.edit', compact('warehouse'));
    }

    /**
     * Memperbarui data gudang.
     */
    public function update(Request $request, Warehouse $warehouse)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'address' => [
                'nullable',
                'string',
            ],
            'description' => [
                'nullable',
                'string',
            ],
        ]);

        $fields = [
            'name',
            'address',
            'description',
        ];

        $oldValues = $warehouse->only($fields);

        $warehouse->update($validated);

        app(AuditLogService::class)->updated(
            'Gudang',
            'Mengubah data gudang: ' . $warehouse->name,
            $oldValues,
            $warehouse->fresh()->only($fields)
        );

        return redirect()
            ->route('warehouses.index')
            ->with('success', 'Gudang berhasil diperbarui.');
    }

    /**
     * Menghapus gudang.
     */
    public function destroy(Warehouse $warehouse)
    {
        // Gudang tidak boleh dihapus jika masih memiliki lokasi rak.
        if ($warehouse->locations()->exists()) {
            return redirect()
                ->route('warehouses.index')
                ->with('error', 'Gudang tidak dapat dihapus karena masih memiliki lokasi rak.');
        }

        // Cegah penghapusan jika gudang sudah memiliki transaksi.
        if (
            $warehouse->stockIns()->exists()
            || $warehouse->stockOuts()->exists()
            || $warehouse->stockOpnames()->exists()
        ) {
            return redirect()
                ->route('warehouses.index')
                ->with('error', 'Gudang tidak dapat dihapus karena sudah digunakan dalam transaksi.');
        }

        $oldValues = $warehouse->only([
            'name',
            'address',
            'description',
        ]);

        $warehouseName = $warehouse->name;

        $warehouse->delete();

        app(AuditLogService::class)->deleted(
            'Gudang',
            'Menghapus gudang: ' . $warehouseName,
            $oldValues
        );

        return redirect()
            ->route('warehouses.index')
            ->with('success', 'Gudang berhasil dihapus.');
    }
}
