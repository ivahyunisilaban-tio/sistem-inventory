<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /**
     * Menampilkan daftar kategori.
     */
    public function index(Request $request)
    {
        $query = Category::query();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where('name', 'like', "%{$search}%");
        }

        $categories = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return view('categories.index', compact('categories'));
    }

    /**
     * Menampilkan form tambah kategori.
     */
    public function create()
    {
        return view('categories.create');
    }

    /**
     * Menyimpan kategori baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:categories,name',
            ],
            'description' => [
                'nullable',
                'string',
            ],
        ]);

        $category = Category::create($validated);

        // Catat aktivitas penambahan kategori.
        app(AuditLogService::class)->created(
            'Kategori',
            'Menambahkan kategori: ' . $category->name,
            [
                'name' => $category->name,
                'description' => $category->description,
            ]
        );

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit kategori.
     */
    public function edit(Category $category)
    {
        return view('categories.edit', compact('category'));
    }

    /**
     * Memperbarui kategori.
     */
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
            'description' => [
                'nullable',
                'string',
            ],
        ]);

        // Ambil data sebelum perubahan.
        $oldValues = $category->only([
            'name',
            'description',
        ]);

        $category->update($validated);

        // Catat aktivitas perubahan kategori.
        app(AuditLogService::class)->updated(
            'Kategori',
            'Mengubah kategori: ' . $category->name,
            $oldValues,
            $category->fresh()->only([
                'name',
                'description',
            ])
        );

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    /**
     * Menghapus kategori.
     */
    public function destroy(Category $category)
    {
        // Pastikan kategori tidak sedang digunakan barang.
        if ($category->items()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh barang.');
        }

        // Simpan data sebelum penghapusan.
        $oldValues = $category->only([
            'name',
            'description',
        ]);

        $categoryName = $category->name;

        $category->delete();

        // Catat aktivitas penghapusan kategori.
        app(AuditLogService::class)->deleted(
            'Kategori',
            'Menghapus kategori: ' . $categoryName,
            $oldValues
        );

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }
}
