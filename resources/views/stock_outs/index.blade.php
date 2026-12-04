@extends('layouts.app')

@section('title', 'Barang Keluar')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <div>
            <h3>Barang Keluar</h3>
            <p>Daftar transaksi pengeluaran barang dari gudang.</p>
        </div>
    </div>

    <a href="{{ route('stock-outs.create') }}" class="btn btn-success">
        <i class="bi bi-plus-circle me-1"></i> Tambah Barang Keluar
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="content-card">
    <form action="{{ route('stock-outs.index') }}" method="GET" class="row g-2 mb-3">
        <div class="col-md-5">
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Cari kode transaksi, referensi, atau penerima..."
                value="{{ request('search') }}"
            >
        </div>

        <div class="col-auto">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-search me-1"></i> Cari
            </button>

            <a href="{{ route('stock-outs.index') }}" class="btn btn-secondary">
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
                    <th>Gudang</th>
                    <th>Penerima</th>
                    <th>Dicatat Oleh</th>
                </tr>
            </thead>

            <tbody>
                @forelse($stockOuts as $index => $stockOut)
                    <tr>
                        <td>{{ $stockOuts->firstItem() + $index }}</td>

                        <td>
                            <span class="fw-semibold">
                                {{ $stockOut->transaction_code }}
                            </span>

                            @if($stockOut->reference_number)
                                <div class="small text-muted">
                                    Referensi: {{ $stockOut->reference_number }}
                                </div>
                            @endif
                        </td>

                        <td>
                            {{ \Carbon\Carbon::parse($stockOut->transaction_date)->format('d-m-Y') }}
                        </td>

                        <td>{{ $stockOut->warehouse->name ?? '-' }}</td>
                        <td>{{ $stockOut->recipient_name ?? '-' }}</td>
                        <td>{{ $stockOut->user->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Belum ada transaksi barang keluar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $stockOuts->links() }}
    </div>
</div>
@endsection