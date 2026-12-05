@extends('layouts.app')
@section('title', 'Notifikasi')

@section('content')
<div class="container-fluid">

    <div class="page-header">
        <div>
            <h3>Notifikasi</h3>
            <p>Informasi dan pemberitahuan aktivitas sistem inventory.</p>
        </div>

        @if($unreadCount > 0)
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                @method('PATCH')

                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check2-all me-1"></i>
                    Tandai Semua Dibaca
                </button>
            </form>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i>
            {{ session('success') }}

            <button type="button" class="btn-close"
                data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Belum Dibaca</p>
                        <div class="stat-number text-danger">
                            {{ $unreadCount }}
                        </div>
                    </div>

                    <div class="stat-icon"
                        style="background:#fdeaea;color:#dc3545;">
                        <i class="bi bi-bell"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Total Notifikasi</p>
                        <div class="stat-number">
                            {{ $notifications->total() }}
                        </div>
                    </div>

                    <div class="stat-icon">
                        <i class="bi bi-bell-fill"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0">
                <i class="bi bi-bell me-2 text-success"></i>
                Semua Notifikasi
            </h5>

            <span class="badge bg-danger">
                {{ $unreadCount }} Belum Dibaca
            </span>
        </div>

        @forelse($notifications as $notification)

            @php
                $data = $notification->data;
                $type = $data['type'] ?? 'general';

                $icon = match($type) {
                    'low_stock' => 'bi-exclamation-triangle-fill',
                    'stock_activity' => 'bi-box-seam',
                    'stock_opname' => 'bi-clipboard-check',
                    default => 'bi-bell',
                };

                $color = match($type) {
                    'low_stock' => 'danger',
                    'stock_activity' => 'primary',
                    'stock_opname' => 'warning',
                    default => 'secondary',
                };

                $statusLabel = match($data['status'] ?? '') {
                    'pending' => 'Menunggu Persetujuan',
                    'approved' => 'Disetujui',
                    'rejected' => 'Ditolak',
                    default => null,
                };

                $activity = $data['activity'] ?? null;
            @endphp

            <div class="d-flex align-items-start gap-3 p-3 mb-3 rounded border
                {{ $notification->read_at ? 'bg-white' : 'bg-light' }}">

                <div class="rounded-circle bg-{{ $color }} bg-opacity-10
                    text-{{ $color }} d-flex align-items-center justify-content-center"
                    style="width:48px;height:48px;flex-shrink:0;">

                    <i class="bi {{ $icon }} fs-5"></i>
                </div>

                <div class="flex-grow-1" style="min-width:0;">

                    <div class="d-flex justify-content-between flex-wrap gap-2">

                        <h6 class="fw-bold mb-1">
                            {{ $data['title'] ?? 'Notifikasi Sistem' }}

                            @if(!$notification->read_at)
                                <span class="badge bg-danger ms-1">Baru</span>
                            @endif
                        </h6>

                        <small class="text-muted">
                            {{ $notification->created_at->format('d/m/Y H:i') }}
                        </small>

                    </div>

                    <p class="text-muted mb-2">
                        {{ $data['message'] ?? 'Ada pemberitahuan baru dari sistem.' }}
                    </p>

                    @if($type === 'stock_activity' && $activity)
                        <div class="small mb-2">
                            <span class="badge bg-primary">
                                {{ $activity }}
                            </span>
                        </div>
                    @endif

                    @if(isset($data['item_code']))
                        <div class="small text-muted mb-2">
                            <div>
                                <i class="bi bi-upc me-1"></i>
                                Kode Barang: {{ $data['item_code'] }}
                            </div>

                            <div>
                                <i class="bi bi-box me-1"></i>
                                Nama Barang: {{ $data['item_name'] ?? '-' }}
                            </div>

                            <div>
                                <i class="bi bi-boxes me-1"></i>
                                Stok Saat Ini:
                                <strong>{{ $data['current_stock'] ?? 0 }}</strong>
                                |
                                Stok Minimum:
                                <strong>{{ $data['minimum_stock'] ?? 0 }}</strong>
                            </div>
                        </div>
                    @endif

                    @if(isset($data['transaction_code']))
                        <div class="small text-muted mb-2">
                            <i class="bi bi-receipt me-1"></i>
                            Kode Transaksi:
                            <strong>{{ $data['transaction_code'] }}</strong>
                        </div>
                    @endif

                    @if(isset($data['opname_code']))
                        <div class="small text-muted mb-2">
                            <i class="bi bi-clipboard-check me-1"></i>
                            Kode Opname:
                            <strong>{{ $data['opname_code'] }}</strong>

                            @if($statusLabel)
                                <span class="badge bg-{{ $color }} ms-1">
                                    {{ $statusLabel }}
                                </span>
                            @endif
                        </div>
                    @endif

                    <div class="d-flex flex-wrap align-items-center gap-2 mt-3">

                        @if(!$notification->read_at)
                            <form
                                action="{{ route('notifications.read', $notification->id) }}"
                                method="POST">

                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                    class="btn btn-sm btn-outline-success">

                                    <i class="bi bi-check2 me-1"></i>
                                    Tandai Dibaca
                                </button>
                            </form>
                        @else
                            <span class="small text-success">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                Sudah Dibaca
                            </span>
                        @endif

                        @if(!empty($data['url']))
                            <a href="{{ $data['url'] }}"
                                class="btn btn-sm btn-outline-primary">

                                <i class="bi bi-arrow-right me-1"></i>
                                Lihat Detail
                            </a>
                        @endif

                    </div>

                </div>
            </div>

        @empty

            <div class="text-center py-5">

                <i class="bi bi-bell-slash text-muted"
                    style="font-size:3rem;"></i>

                <h5 class="mt-3">Belum Ada Notifikasi</h5>

                <p class="text-muted mb-0">
                    Notifikasi aktivitas sistem akan muncul di halaman ini.
                </p>

            </div>

        @endforelse

        @if($notifications->hasPages())
            <div class="mt-4">
                {{ $notifications->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
