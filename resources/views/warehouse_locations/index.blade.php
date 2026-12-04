@extends('layouts.app')

@section('title', 'Data Lokasi Rak')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <div>
            <h3>Data Lokasi Rak</h3>
            <p>Kelola lokasi penyimpanan rak pada setiap gudang.</p>
        </div>
    </div>

    <a href="{{ route('warehouse-locations.create') }}" class="btn btn-success">
        <i class="bi bi-plus-circle me-1"></i> Tambah Lokasi Rak
    </a>
</div>

<div class="content-card">
    <form action="{{ route('warehouse-locations.index') }}" method="GET" class="mb-3">
        <div class="row g-2">
            <div class="col-md-5">
                <input type="text"
                       name="search"
                       class="form-control"
                       placeholder="Cari kode rak, nama lokasi, atau gudang..."
                       value="{{ request('search') }}">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-search me-1"></i> Cari
                </button>
                <a href="{{ route('warehouse-locations.index') }}" class="btn btn-secondary">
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
                    <th>Gudang</th>
                    <th>Kode Rak</th>
                    <th>Nama Lokasi</th>
                    <th>Keterangan</th>
                    <th width="150">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($locations as $location)
                    <tr>
                        <td>{{ $locations->firstItem() + $loop->index }}</td>
                        <td>{{ $location->warehouse->name ?? '-' }}</td>
                        <td>
                            <span class="badge bg-success">
                                {{ $location->rack_code }}
                            </span>
                        </td>
                        <td>{{ $location->location_name }}</td>
                        <td>{{ $location->description ?? '-' }}</td>
                        <td>
                            <a href="{{ route('warehouse-locations.edit', $location->id) }}"
                               class="btn btn-sm btn-warning">
                                <i class="bi bi-pencil-square"></i>
                            </a>

                            <form action="{{ route('warehouse-locations.destroy', $location->id) }}"
                                  method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Yakin ingin menghapus lokasi rak ini?')">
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
                        <td colspan="6" class="text-center text-muted py-4">
                            Belum ada data lokasi rak.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $locations->links() }}
    </div>
</div>
@endsection
