@extends('layouts.app')

@section('title', 'Laporan Inventory')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div>
                <h3>Laporan Inventory</h3>
                <p>
                    Rekapitulasi transaksi dan persediaan barang.
                </p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FILTER LAPORAN --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Filter Laporan</h6>
        </div>

        <div class="card-body">
            <form action="{{ route('reports.index') }}" method="GET">
                <div class="row g-3">

                    <div class="col-md-3">
                        <label class="form-label">Jenis Laporan</label>
                        <select name="type" class="form-select">
                            <option value="all" {{ $type === 'all' ? 'selected' : '' }}>
                                Semua Transaksi
                            </option>
                            <option value="stock-in" {{ $type === 'stock-in' ? 'selected' : '' }}>
                                Barang Masuk
                            </option>
                            <option value="stock-out" {{ $type === 'stock-out' ? 'selected' : '' }}>
                                Barang Keluar
                            </option>
                            <option value="stock" {{ $type === 'stock' ? 'selected' : '' }}>
                                Stok Saat Ini
                            </option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tanggal Mulai</label>
                        <input
                            type="date"
                            name="start_date"
                            class="form-control"
                            value="{{ $startDate }}"
                        >
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tanggal Akhir</label>
                        <input
                            type="date"
                            name="end_date"
                            class="form-control"
                            value="{{ $endDate }}"
                        >
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Gudang</label>
                        <select name="warehouse_id" class="form-select">
                            <option value="">Semua Gudang</option>
                            @foreach($warehouses as $warehouse)
                                <option
                                    value="{{ $warehouse->id }}"
                                    {{ (string) $warehouseId === (string) $warehouse->id ? 'selected' : '' }}
                                >
                                    {{ $warehouse->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-funnel"></i> Tampilkan
                        </button>

                        <a href="{{ route('reports.index') }}" class="btn btn-light border">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                        </a>
                            @if(auth()->user()->role?->permissions->contains('slug', 'reports.export'))
                                <a href="{{ route('reports.export-excel', request()->query()) }}"
                                class="btn btn-success">
                                    <i class="bi bi-file-earmark-excel"></i>
                                    Ekspor Excel (.xlsx)
                                </a>
                            @endif

                        <button type="button" onclick="window.print()" class="btn btn-danger">
                            <i class="bi bi-file-earmark-pdf"></i>
                            Cetak / PDF
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>

    {{-- RINGKASAN --}}
    @if($type !== 'stock')
        <div class="row g-3 mb-4">

            @if(in_array($type, ['all', 'stock-in']))
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-muted small">Total Barang Masuk</div>
                            <h3 class="fw-bold text-success mb-0">
                                {{ number_format($totalStockIn, 0, ',', '.') }}
                            </h3>
                            <small class="text-muted">Unit barang</small>
                        </div>
                    </div>
                </div>
            @endif

            @if(in_array($type, ['all', 'stock-out']))
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-muted small">Total Barang Keluar</div>
                            <h3 class="fw-bold text-danger mb-0">
                                {{ number_format($totalStockOut, 0, ',', '.') }}
                            </h3>
                            <small class="text-muted">Unit barang</small>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    @else
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Total Stok</div>
                        <h3 class="fw-bold text-primary mb-0">
                            {{ number_format($totalStock, 0, ',', '.') }}
                        </h3>
                        <small class="text-muted">Unit barang</small>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- LAPORAN BARANG MASUK --}}
    @if(in_array($type, ['all', 'stock-in']))
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-box-arrow-in-down text-success"></i>
                    Laporan Barang Masuk
                </h6>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Kode Transaksi</th>
                                <th>Tanggal</th>
                                <th>Gudang</th>
                                <th>Supplier</th>
                                <th>Petugas</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($stockIns as $transaction)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="fw-semibold">
                                        {{ $transaction->transaction_code }}
                                    </td>
                                    <td>
                                        {{ $transaction->transaction_date?->format('d/m/Y') }}
                                    </td>
                                    <td>{{ $transaction->warehouse?->name ?? '-' }}</td>
                                    <td>{{ $transaction->supplier?->name ?? '-' }}</td>
                                    <td>{{ $transaction->user?->name ?? '-' }}</td>
                                    <td class="text-end fw-semibold text-success">
                                        {{ number_format($transaction->details->sum('quantity'), 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Tidak ada data barang masuk.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- LAPORAN BARANG KELUAR --}}
    @if(in_array($type, ['all', 'stock-out']))
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-box-arrow-up text-danger"></i>
                    Laporan Barang Keluar
                </h6>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Kode Transaksi</th>
                                <th>Tanggal</th>
                                <th>Gudang</th>
                                <th>Penerima</th>
                                <th>Petugas</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($stockOuts as $transaction)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="fw-semibold">
                                        {{ $transaction->transaction_code }}
                                    </td>
                                    <td>
                                        {{ $transaction->transaction_date?->format('d/m/Y') }}
                                    </td>
                                    <td>{{ $transaction->warehouse?->name ?? '-' }}</td>
                                    <td>{{ $transaction->recipient_name ?? '-' }}</td>
                                    <td>{{ $transaction->user?->name ?? '-' }}</td>
                                    <td class="text-end fw-semibold text-danger">
                                        {{ number_format($transaction->details->sum('quantity'), 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Tidak ada data barang keluar.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- LAPORAN STOK --}}
    @if($type === 'stock')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-box-seam text-primary"></i>
                    Laporan Stok Barang
                </h6>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Gudang</th>
                                <th>Lokasi</th>
                                <th class="text-end">Stok</th>
                                <th class="text-end">Stok Minimum</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($stocks as $stock)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $stock->item?->code ?? '-' }}</td>
                                    <td>{{ $stock->item?->name ?? '-' }}</td>
                                    <td>{{ $stock->item?->category?->name ?? '-' }}</td>
                                    <td>{{ $stock->warehouseLocation?->warehouse?->name ?? '-' }}</td>
                                    <td>{{ $stock->warehouseLocation?->rack_code ?? '-' }}</td>
                                    <td class="text-end fw-semibold">
                                        {{ number_format($stock->quantity, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end">
                                        {{ number_format($stock->item?->minimum_stock ?? 0, 0, ',', '.') }}
                                    </td>
                                    <td>
                                        @if($stock->item && $stock->quantity <= $stock->item->minimum_stock)
                                            <span class="badge bg-danger">Stok Minimum</span>
                                        @else
                                            <span class="badge bg-success">Aman</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        Tidak ada data stok.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection
@push('styles')
<style>
    @media print {
        body {
            background: #fff !important;
        }

        .sidebar,
        .navbar,
        .no-print,
        form,
        button,
        .btn,
        .pagination,
        footer {
            display: none !important;
        }

        .main-content,
        .content,
        .container-fluid {
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .card {
            border: 1px solid #ddd !important;
            box-shadow: none !important;
            break-inside: avoid;
        }

        .card-header {
            background: #fff !important;
            color: #000 !important;
        }

        table {
            width: 100% !important;
            font-size: 10px !important;
        }

        th, td {
            padding: 6px !important;
            color: #000 !important;
        }

        .badge {
            border: 1px solid #999;
            color: #000 !important;
            background: #fff !important;
        }

        h4, h6 {
            color: #000 !important;
        }

        @page {
            size: A4 landscape;
            margin: 12mm;
        }
    }
</style>
@endpush