@extends('layouts.app')

@section('title', 'Manajemen Stok')

@section('content')
<div class="page-header">
    <div>
        <h3>Manajemen Stok</h3>
        <p>Pantau persediaan barang berdasarkan jumlah stok.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted mb-1">Total Barang Aktif</p>
                    <h3 class="mb-0">{{ number_format($totalItems) }}</h3>
                </div>
                <i class="bi bi-box-seam fs-1 text-success"></i>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted mb-1">Barang Stok Minimum</p>
                    <h3 class="mb-0 text-danger">{{ number_format($minimumItems) }}</h3>
                </div>
                <i class="bi bi-exclamation-triangle fs-1 text-danger"></i>
            </div>
        </div>
    </div>
</div>

<div class="content-card">
    <form action="{{ route('stocks.index') }}" method="GET" class="row g-2 mb-3">
        <div class="col-md-5">
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Cari kode atau nama barang..."
                value="{{ request('search') }}"
            >
        </div>

        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <option value="minimum" @selected(request('status') === 'minimum')>
                    Stok Minimum
                </option>
                <option value="safe" @selected(request('status') === 'safe')>
                    Stok Aman
                </option>
            </select>
        </div>

        <div class="col-auto">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-search me-1"></i> Cari
            </button>

            <a href="{{ route('stocks.index') }}" class="btn btn-secondary">
                Reset
            </a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>No.</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Satuan</th>
                    <th>Stok Tersedia</th>
                    <th>Stok Minimum</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($items as $index => $item)
                    @php
                        $quantity = (int) ($item->stocks_sum_quantity ?? 0);
                        $isMinimum = $quantity <= $item->minimum_stock;
                    @endphp

                    <tr>
                        <td>{{ $items->firstItem() + $index }}</td>
                        <td>{{ $item->code }}</td>
                        <td class="fw-semibold">{{ $item->name }}</td>
                        <td>{{ $item->category->name ?? '-' }}</td>
                        <td>{{ $item->unit->abbreviation ?? '-' }}</td>
                        <td>{{ number_format($quantity) }}</td>
                        <td>{{ number_format($item->minimum_stock) }}</td>
                        <td>
                            @if($isMinimum)
                                <span class="badge bg-danger">Stok Minimum</span>
                            @else
                                <span class="badge bg-success">Aman</span>
                            @endif
                        </td>
                        <td>
                            <a
                                href="{{ route('stocks.card', $item->id) }}"
                                class="btn btn-sm btn-outline-primary"
                            >
                                <i class="bi bi-journal-text"></i> Kartu Stok
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">
                            Data stok tidak ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $items->links() }}
    </div>
</div>
@endsection
