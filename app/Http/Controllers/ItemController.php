<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Category;
use App\Models\Unit;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    /**
     * Menampilkan daftar barang.
     */
    public function index(Request $request)
    {
        $query = Item::with(['category', 'unit']);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $items = $query->latest()->paginate(10)->withQueryString();

        return view('items.index', compact('items'));
    }

    /**
     * Menampilkan form tambah barang.
     */
    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $units = Unit::orderBy('name')->get();

        return view('items.create', compact('categories', 'units'));
    }

    /**
     * Menyimpan barang baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:255',
                'unique:items,code',
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'category_id' => [
                'required',
                'exists:categories,id',
            ],
            'unit_id' => [
                'required',
                'exists:units,id',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'minimum_stock' => [
                'required',
                'integer',
                'min:0',
            ],
            'is_active' => [
                'nullable',
                'boolean',
            ],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $item = Item::create($validated);

        // Catat aktivitas penambahan barang.
        app(AuditLogService::class)->created(
            'Barang',
            'Menambahkan barang: ' . $item->name,
            [
                'code' => $item->code,
                'name' => $item->name,
                'category_id' => $item->category_id,
                'unit_id' => $item->unit_id,
                'description' => $item->description,
                'minimum_stock' => $item->minimum_stock,
                'is_active' => $item->is_active,
            ]
        );

        return redirect()
            ->route('items.index')
            ->with('success', 'Data barang berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit barang.
     */
    public function edit(Item $item)
    {
        $categories = Category::orderBy('name')->get();
        $units = Unit::orderBy('name')->get();

        return view('items.edit', compact(
            'item',
            'categories',
            'units'
        ));
    }

    /**
     * Memperbarui data barang.
     */
    public function update(Request $request, Item $item)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('items', 'code')->ignore($item->id),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'category_id' => [
                'required',
                'exists:categories,id',
            ],
            'unit_id' => [
                'required',
                'exists:units,id',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'minimum_stock' => [
                'required',
                'integer',
                'min:0',
            ],
            'is_active' => [
                'nullable',
                'boolean',
            ],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        // Ambil data sebelum perubahan.
        $oldValues = $item->only([
            'code',
            'name',
            'category_id',
            'unit_id',
            'description',
            'minimum_stock',
            'is_active',
        ]);

        $item->update($validated);

        // Catat aktivitas perubahan barang.
        app(AuditLogService::class)->updated(
            'Barang',
            'Mengubah data barang: ' . $item->name,
            $oldValues,
            $item->fresh()->only([
                'code',
                'name',
                'category_id',
                'unit_id',
                'description',
                'minimum_stock',
                'is_active',
            ])
        );

        return redirect()
            ->route('items.index')
            ->with('success', 'Data barang berhasil diperbarui.');
    }

    /**
     * Menghapus barang menggunakan Soft Delete.
     */
    public function destroy(Item $item)
    {
        // Simpan data sebelum dihapus.
        $oldValues = $item->only([
            'code',
            'name',
            'category_id',
            'unit_id',
            'description',
            'minimum_stock',
            'is_active',
        ]);

        $itemName = $item->name;

        $item->delete();

        // Catat aktivitas penghapusan barang.
        app(AuditLogService::class)->deleted(
            'Barang',
            'Menghapus barang: ' . $itemName,
            $oldValues
        );

        return redirect()
            ->route('items.index')
            ->with('success', 'Data barang berhasil dihapus.');
    }
}
