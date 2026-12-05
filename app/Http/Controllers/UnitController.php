<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    /**
     * Menampilkan daftar satuan.
     */
    public function index(Request $request)
    {
        $query = Unit::query();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('abbreviation', 'like', "%{$search}%");
            });
        }

        $units = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return view('units.index', compact('units'));
    }

    /**
     * Menampilkan form tambah satuan.
     */
    public function create()
    {
        return view('units.create');
    }

    /**
     * Menyimpan satuan baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:units,name',
            ],
            'abbreviation' => [
                'required',
                'string',
                'max:50',
                'unique:units,abbreviation',
            ],
        ]);

        $unit = Unit::create($validated);

        app(AuditLogService::class)->created(
            'Satuan',
            'Menambahkan satuan: ' . $unit->name,
            [
                'name' => $unit->name,
                'abbreviation' => $unit->abbreviation,
            ]
        );

        return redirect()
            ->route('units.index')
            ->with('success', 'Satuan berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit satuan.
     */
    public function edit(Unit $unit)
    {
        return view('units.edit', compact('unit'));
    }

    /**
     * Memperbarui satuan.
     */
    public function update(Request $request, Unit $unit)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('units', 'name')->ignore($unit->id),
            ],
            'abbreviation' => [
                'required',
                'string',
                'max:50',
                Rule::unique('units', 'abbreviation')->ignore($unit->id),
            ],
        ]);

        $oldValues = $unit->only([
            'name',
            'abbreviation',
        ]);

        $unit->update($validated);

        app(AuditLogService::class)->updated(
            'Satuan',
            'Mengubah satuan: ' . $unit->name,
            $oldValues,
            $unit->fresh()->only([
                'name',
                'abbreviation',
            ])
        );

        return redirect()
            ->route('units.index')
            ->with('success', 'Satuan berhasil diperbarui.');
    }

    /**
     * Menghapus satuan.
     */
    public function destroy(Unit $unit)
    {
        // Satuan tidak boleh dihapus jika masih digunakan barang.
        if ($unit->items()->exists()) {
            return redirect()
                ->route('units.index')
                ->with('error', 'Satuan tidak dapat dihapus karena masih digunakan oleh barang.');
        }

        $oldValues = $unit->only([
            'name',
            'abbreviation',
        ]);

        $unitName = $unit->name;

        $unit->delete();

        app(AuditLogService::class)->deleted(
            'Satuan',
            'Menghapus satuan: ' . $unitName,
            $oldValues
        );

        return redirect()
            ->route('units.index')
            ->with('success', 'Satuan berhasil dihapus.');
    }
}
