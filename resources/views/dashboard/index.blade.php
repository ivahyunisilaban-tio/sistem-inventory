@extends('layouts.app')
@section('title', 'Dashboard')

@push('styles')
<style>
    .stat-card {
        background: white;
        border: 0;
        border-radius: 12px;
        padding: 22px;
        height: 100%;
        box-shadow: 0 2px 10px rgba(0,0,0,.04);
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        background: #e5f4eb;
        color: #198754;
    }

    .stat-number {
        font-size: 28px;
        font-weight: bold;
        margin-top: 15px;
    }

    .dashboard-card {
        background: white;
        border: 0;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,.04);
    }

    .table-dashboard th {
        font-size: 13px;
        color: #6c757d;
        font-weight: 600;
        white-space: nowrap;
    }

    .table-dashboard td {
        font-size: 13px;
        vertical-align: middle;
    }
</style>
@endpush

@section('content')

<div class="page-header">
    <div>
        <h3>Dashboard</h3>
        <p>Ringkasan informasi sistem inventory</p>
    </div>

    <div class="text-end">
        <strong>{{ auth()->user()->name }}</strong>
        <div class="text-secondary small">
            {{ auth()->user()->role?->name ?? '-' }}
        </div>
    </div>
</div>

{{-- STATISTIK UTAMA --}}
<div class="row g-4">

    @php
        $statistics = [
            [
                'label' => 'Total Barang',
                'value' => $totalItems,
                'icon' => 'bi-box-seam',
            ],
            [
                'label' => 'Total Kategori',
                'value' => $totalCategories,
                'icon' => 'bi-tags',
            ],
            [
                'label' => 'Total Supplier',
                'value' => $totalSuppliers,
                'icon' => 'bi-truck',
            ],
            [
                'label' => 'Total Gudang',
                'value' => $totalWarehouses,
                'icon' => 'bi-building',
            ],
        ];
    @endphp

    @foreach($statistics as $statistic)
        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi {{ $statistic['icon'] }}"></i>
                </div>

                <div class="text-secondary mt-3">
                    {{ $statistic['label'] }}
                </div>

                <div class="stat-number">
                    {{ number_format($statistic['value'], 0, ',', '.') }}
                </div>
            </div>
        </div>
    @endforeach

</div>

{{-- STATISTIK PERSEDIAAN --}}
<div class="row g-4 mt-1">

    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-box-arrow-in-down"></i>
            </div>
            <div class="text-secondary mt-3">Total Transaksi Barang Masuk</div>
            <div class="stat-number text-success">
                {{ number_format($totalStockIn, 0, ',', '.') }}
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-box-arrow-up"></i>
            </div>
            <div class="text-secondary mt-3">Total Transaksi Barang Keluar</div>
            <div class="stat-number text-danger">
                {{ number_format($totalStockOut, 0, ',', '.') }}
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-boxes"></i>
            </div>
            <div class="text-secondary mt-3">Total Persediaan</div>
            <div class="stat-number text-primary">
                {{ number_format($totalStock, 0, ',', '.') }}
            </div>
            <small class="text-secondary">Unit barang</small>
        </div>
    </div>

</div>

{{-- GRAFIK --}}
<div class="dashboard-card mt-4">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h5 class="fw-bold mb-1">Grafik Barang Masuk dan Keluar</h5>
                <p class="text-secondary small mb-0">
                    Aktivitas transaksi selama 7 hari terakhir
                </p>
            </div>
        </div>

        <canvas id="stockChart" height="100"></canvas>
    </div>
</div>

{{-- STOK MINIMUM --}}
<div class="dashboard-card mt-4">
    <div class="card-body p-4">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-1">Peringatan Stok Minimum</h5>
                <p class="text-secondary small mb-0">
                    Barang yang stoknya mencapai atau di bawah batas minimum
                </p>
            </div>

            <span class="badge bg-danger">
                {{ $minimumStockItems->count() }} Barang
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-dashboard table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th class="text-end">Stok Saat Ini</th>
                        <th class="text-end">Stok Minimum</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($minimumStockItems as $item)
                        <tr>
                            <td>{{ $item->code }}</td>
                            <td>{{ $item->name }}</td>
                            <td class="text-end fw-bold text-danger">
                                {{ number_format($item->stocks_sum_quantity ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="text-end">
                                {{ number_format($item->minimum_stock, 0, ',', '.') }}
                            </td>
                            <td>
                                <span class="badge bg-danger">Stok Minimum</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-success py-4">
                                <i class="bi bi-check-circle"></i>
                                Semua stok barang dalam kondisi aman.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>
</div>

{{-- TRANSAKSI TERBARU --}}
<div class="row g-4 mt-1">

    <div class="col-xl-6">
        <div class="dashboard-card h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Barang Masuk Terbaru</h5>

                <div class="table-responsive">
                    <table class="table table-dashboard table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Kode Transaksi</th>
                                <th>Supplier</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($recentStockIns as $transaction)
                                <tr>
                                    <td class="fw-semibold">
                                        {{ $transaction->transaction_code }}
                                    </td>
                                    <td>{{ $transaction->supplier?->name ?? '-' }}</td>
                                    <td>
                                        {{ $transaction->transaction_date?->format('d/m/Y') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3">
                                        Belum ada transaksi barang masuk.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="dashboard-card h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Barang Keluar Terbaru</h5>

                <div class="table-responsive">
                    <table class="table table-dashboard table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Kode Transaksi</th>
                                <th>Penerima</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($recentStockOuts as $transaction)
                                <tr>
                                    <td class="fw-semibold">
                                        {{ $transaction->transaction_code }}
                                    </td>
                                    <td>{{ $transaction->recipient_name ?? '-' }}</td>
                                    <td>
                                        {{ $transaction->transaction_date?->format('d/m/Y') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3">
                                        Belum ada transaksi barang keluar.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

</div>

<div class="text-secondary small mt-4">
    &copy; {{ date('Y') }} Sistem Inventory
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('stockChart');

    if (!canvas) {
        return;
    }

    new Chart(canvas, {
        type: 'bar',

        data: {
            labels: @json($chartLabels),

            datasets: [
                {
                    label: 'Barang Masuk',
                    data: @json($stockInData),
                    backgroundColor: '#198754',
                    borderRadius: 5
                },
                {
                    label: 'Barang Keluar',
                    data: @json($stockOutData),
                    backgroundColor: '#dc3545',
                    borderRadius: 5
                }
            ]
        },

        options: {
            responsive: true,

            interaction: {
                intersect: false,
                mode: 'index'
            },

            plugins: {
                legend: {
                    position: 'bottom'
                }
            },

            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });
});
</script>
@endpush
