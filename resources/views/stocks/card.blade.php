@extends('layouts.app')

@section('title', 'Kartu Stok')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <div>
            <h3>Kartu Stok Barang</h3>
            <p>Riwayat pergerakan stok barang.</p>
        </div>
    </div>

    <a href="{{ route('stocks.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="content-card mb-4">
    <h5 class="mb-3">Informasi Barang</h5>

    <div class="row g-3">
        <div class="col-md-4">
            <small class="text-muted">Kode Barang</small>
            <div class="fw-semibold">{{ $item->code }}</div>
        </div>

        <div class="col-md-4">
            <small class="text-muted">Nama Barang</small>
            <div class="fw-semibold">{{ $item->name }}</div>
        </div>

        <div class="col-md-4">
            <small class="text-muted">Kategori</small>
            <div class="fw-semibold">{{ $item->category->name ?? '-' }}</div>
        </div>

        <div class="col-md-4">
            <small class="text-muted">Satuan</small>
            <div class="fw-semibold">{{ $item->unit->abbreviation ?? '-' }}</div>
        </div>

        <div class="col-md-4">
            <small class="text-muted">Stok Minimum</small>
            <div class="fw-semibold">{{ number_format($item->minimum_stock) }}</div>
        </div>

        <div class="col-md-4">
            <small class="text-muted">Stok Saat Ini</small>
            <div class="fw-bold text-success fs-5">
                {{ number_format($currentStock) }}
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="content-card">
            <small class="text-muted">Total Barang Masuk</small>
            <h4 class="text-success mb-0">
                {{ number_format($totalIn) }}
            </h4>
        </div>
    </div>

    <div class="col-md-4">
        <div class="content-card">
            <small class="text-muted">Total Barang Keluar</small>
            <h4 class="text-danger mb-0">
                {{ number_format($totalOut) }}
            </h4>
        </div>
    </div>

    <div class="col-md-4">
        <div class="content-card">
            <small class="text-muted">Stok Saat Ini</small>
            <h4 class="mb-0">
                {{ number_format($currentStock) }}
            </h4>
        </div>
    </div>
</div>

<div class="content-card">
    <h5 class="mb-3">Riwayat Pergerakan Stok</h5>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>No.</th>
                    <th>Tanggal</th>
                    <th>Kode Transaksi</th>
                    <th>Jenis Transaksi</th>
                    <th>Gudang</th>
                    <th>Lokasi Rak</th>
                    <th>Masuk</th>
                    <th>Keluar</th>
                    <th>Dicatat Oleh</th>
                </tr>
            </thead>

            <tbody>
                @forelse($movements as $index => $movement)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($movement['date'])->format('d-m-Y') }}</td>
                        <td>{{ $movement['code'] }}</td>
                        <td>
                            @if($movement['type'] === 'Barang Masuk')
                                <span class="badge bg-success">Barang Masuk</span>
                            @else
                                <span class="badge bg-danger">Barang Keluar</span>
                            @endif
                        </td>
                        <td>{{ $movement['warehouse'] }}</td>
                        <td>{{ $movement['location'] }}</td>
                        <td class="text-success">
                            {{ $movement['quantity_in'] > 0 ? '+' . number_format($movement['quantity_in']) : '-' }}
                        </td>
                        <td class="text-danger">
                            {{ $movement['quantity_out'] > 0 ? '-' . number_format($movement['quantity_out']) : '-' }}
                        </td>
                        <td>{{ $movement['user'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">
                            Belum ada riwayat pergerakan stok.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
