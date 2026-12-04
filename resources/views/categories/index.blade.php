@extends('layouts.app')

@section('title', 'Data Kategori')

@section('content')

<div class="page-header">
    <div>
        <h3>Data Kategori</h3>
        <p>Kelola kategori barang dalam sistem inventory.</p>
    </div>

    <a href="{{ route('categories.create') }}" class="btn btn-success">
        <i class="bi bi-plus-circle me-1"></i> Tambah Kategori
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="content-card">

    <form action="{{ route('categories.index') }}" method="GET" class="mb-4">
        <div class="row g-2">
            <div class="col-md-5">
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Cari nama kategori..."
                    value="{{ request('search') }}"
                >
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-search"></i> Cari
                </button>

                <a href="{{ route('categories.index') }}" class="btn btn-secondary">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead>
                <tr>
                    <th width="65">No.</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th width="130">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td>{{ $categories->firstItem() + $loop->index }}</td>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->description ?: '-' }}</td>
                        <td>
                            <a
                                href="{{ route('categories.edit', $category->id) }}"
                                class="btn btn-sm btn-warning"
                                title="Edit"
                            >
                                <i class="bi bi-pencil-square"></i>
                            </a>

                            <form
                                action="{{ route('categories.destroy', $category->id) }}"
                                method="POST"
                                class="d-inline"
                                onsubmit="return confirm('Yakin ingin menghapus kategori ini?')"
                            >
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                            Belum ada data kategori.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-end mt-3">
        {{ $categories->links('pagination::bootstrap-5') }}
    </div>

</div>

@endsection
