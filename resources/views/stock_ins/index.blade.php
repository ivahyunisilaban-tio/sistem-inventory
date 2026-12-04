@extends('layouts.app')

@section('title', 'Barang Masuk')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <div>
            <h3>Barang Masuk</h3>
            <p>Daftar transaksi barang masuk ke gudang.</p>
    </div>
    </div>

    <a href="{{ route('stock-ins.create') }}" class="btn btn-success">
        <i class="bi bi-plus-circle me-1"></i> Tambah Barang Masuk
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="content-card">
    <form action="{{ route('stock-ins.index') }}" method="GET" class="row g-2 mb-3">
        <div class="col-md-5">
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Cari kode transaksi atau nomor referensi..."
                value="{{ request('search') }}"
            >
        </div>

        <div class="col-auto">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-search me-1"></i> Cari
            </button>

            <a href="{{ route('stock-ins.index') }}" class="btn btn-secondary">
                Reset
            </a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>No.</th>
                    <th>Kode Transaksi</th>
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th>Gudang</th>
                    <th>Dicatat Oleh</th>
                </tr>
            </thead>

            <tbody>
                @forelse($stockIns as $index => $stockIn)
                    <tr>
                        <td>{{ $stockIns->firstItem() + $index }}</td>
                        <td>
                            <span class="fw-semibold">
                                {{ $stockIn->transaction_code }}
                            </span>
                            @if($stockIn->reference_number)
                                <div class="small text-muted">
                                    Referensi: {{ $stockIn->reference_number }}
                                </div>
                            @endif
                        </td>
                        <td>
                            {{ \Carbon\Carbon::parse($stockIn->transaction_date)->format('d-m-Y') }}
                        </td>
                        <td>{{ $stockIn->supplier->name ?? '-' }}</td>
                        <td>{{ $stockIn->warehouse->name ?? '-' }}</td>
                        <td>{{ $stockIn->user->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Belum ada transaksi barang masuk.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $stockIns->links() }}
    </div>
</div>
@endsection
