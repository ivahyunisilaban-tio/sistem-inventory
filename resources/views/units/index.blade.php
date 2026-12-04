@extends('layouts.app')

@section('title', 'Data Satuan')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h3>Data Satuan</h3>
        <p class="text-muted mb-0">Kelola satuan barang dalam sistem inventory.</p>
    </div>

    <a href="{{ route('units.create') }}" class="btn btn-success">
        <i class="bi bi-plus-circle me-1"></i> Tambah Satuan
    </a>
    
</div>

<div class="content-card">
    <form action="{{ route('units.index') }}" method="GET" class="mb-3">
        <div class="row g-2">
            <div class="col-md-5">
                <input type="text"
                       name="search"
                       class="form-control"
                       placeholder="Cari nama atau singkatan satuan..."
                       value="{{ request('search') }}">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-search me-1"></i> Cari
                </button>
                <a href="{{ route('units.index') }}" class="btn btn-secondary">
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
                    <th>Nama Satuan</th>
                    <th>Singkatan</th>
                    <th width="160">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($units as $unit)
                    <tr>
                        <td>{{ $units->firstItem() + $loop->index }}</td>
                        <td>{{ $unit->name }}</td>
                        <td>{{ $unit->abbreviation }}</td>
                        <td>
                            <a href="{{ route('units.edit', $unit->id) }}"
                               class="btn btn-sm btn-warning">
                                <i class="bi bi-pencil-square"></i>
                            </a>

                            <form action="{{ route('units.destroy', $unit->id) }}"
                                  method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Yakin ingin menghapus satuan ini?')">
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
                        <td colspan="4" class="text-center text-muted py-4">
                            Belum ada data satuan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $units->links() }}
    </div>
</div>
@endsection
