
@extends('layouts.app')

@section('title', 'Data Barang')

@section('content')

<div class="page-header">
    <div>
        <h3>Data Barang</h3>
        <p>Kelola seluruh data barang inventory.</p>
    </div>

    <a href="{{ route('items.create') }}" class="btn btn-success">
        <i class="bi bi-plus-circle me-1"></i> Tambah Barang
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="content-card">

    <form action="{{ route('items.index') }}" method="GET" class="mb-4">
        <div class="row g-2">
            <div class="col-md-5">
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Cari kode atau nama barang..."
                    value="{{ request('search') }}"
                >
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-search"></i> Cari
                </button>

                <a href="{{ route('items.index') }}" class="btn btn-secondary">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Satuan</th>
                    <th>Stok Minimum</th>
                    <th>Status</th>
                    <th width="140">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td>{{ $items->firstItem() + $loop->index }}</td>
                        <td>{{ $item->code }}</td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->category->name ?? '-' }}</td>
                        <td>{{ $item->unit->abbreviation ?? $item->unit->name ?? '-' }}</td>
                        <td>{{ $item->minimum_stock }}</td>
                        <td>
                            @if($item->is_active)
                                <span class="badge bg-success">Aktif</span>
                            @else
                                <span class="badge bg-secondary">Tidak Aktif</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('items.edit', $item->id) }}"
                               class="btn btn-sm btn-warning">
                                <i class="bi bi-pencil-square"></i>
                            </a>

                            <form action="{{ route('items.destroy', $item->id) }}"
                                  method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                            Belum ada data barang.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-end mt-3">
        {{ $items->links('pagination::bootstrap-5') }}
    </div>

</div>

@endsection
