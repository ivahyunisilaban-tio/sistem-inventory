@extends('layouts.app')

@section('title', 'Data Gudang')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h3>Data Gudang</h3>
        <p>Kelola informasi gudang penyimpanan barang.</p>
    </div>

    <a href="{{ route('warehouses.create') }}" class="btn btn-success">
        <i class="bi bi-plus-circle me-1"></i> Tambah Gudang
    </a>
</div>

<div class="content-card">
    <form action="{{ route('warehouses.index') }}" method="GET" class="mb-3">
        <div class="row g-2">
            <div class="col-md-5">
                <input type="text"
                       name="search"
                       class="form-control"
                       placeholder="Cari nama atau alamat gudang..."
                       value="{{ request('search') }}">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-search me-1"></i> Cari
                </button>
                <a href="{{ route('warehouses.index') }}" class="btn btn-secondary">
                    Reset
                </a>
            </div>
        </div>
    </form>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th width="60">No</th>
                    <th>Nama Gudang</th>
                    <th>Alamat</th>
                    <th>Jumlah Lokasi Rak</th>
                    <th width="150">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($warehouses as $warehouse)
                    <tr>
                        <td>{{ $warehouses->firstItem() + $loop->index }}</td>
                        <td>{{ $warehouse->name }}</td>
                        <td>{{ $warehouse->address ?? '-' }}</td>
                        <td>
                            <span class="badge bg-info text-dark">
                                {{ $warehouse->locations_count ?? 0 }} lokasi
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('warehouses.edit', $warehouse->id) }}"
                               class="btn btn-sm btn-warning">
                                <i class="bi bi-pencil-square"></i>
                            </a>

                            <form action="{{ route('warehouses.destroy', $warehouse->id) }}"
                                  method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Yakin ingin menghapus gudang ini?')">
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
                        <td colspan="5" class="text-center text-muted py-4">
                            Belum ada data gudang.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $warehouses->links() }}
    </div>
</div>
@endsection
