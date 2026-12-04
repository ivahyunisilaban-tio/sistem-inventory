@extends('layouts.app')

@section('title', 'Stock Opname')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
        <div>
            <h3>Stock Opname</h3>
            <p>Daftar pemeriksaan dan penyesuaian stok barang.</p>
        </div>
    </div>

    <a href="{{ route('stock-opnames.create') }}" class="btn btn-success">
        <i class="bi bi-plus-circle me-1"></i> Tambah Stock Opname
    </a>
</div>

<div class="content-card">
    <form method="GET" action="{{ route('stock-opnames.index') }}" class="row g-2 mb-4">
        <div class="col-md-5">
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Cari kode opname atau nama gudang..."
                value="{{ request('search') }}"
            >
        </div>

        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>
                    Menunggu Persetujuan
                </option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>
                    Disetujui
                </option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>
                    Ditolak
                </option>
            </select>
        </div>

        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-search me-1"></i> Cari
            </button>
            <a href="{{ route('stock-opnames.index') }}" class="btn btn-outline-secondary">
                Reset
            </a>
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

    @if($opnames->count() > 0)
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Kode Opname</th>
                        <th>Tanggal</th>
                        <th>Gudang</th>
                        <th>Petugas</th>
                        <th>Jumlah Detail</th>
                        <th>Status</th>
                        <th width="100">Rincian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($opnames as $index => $opname)
                        <tr>
                            <td>{{ $opnames->firstItem() + $index }}</td>
                            <td>
                                <strong>{{ $opname->opname_code }}</strong>
                            </td>
                            <td>{{ $opname->opname_date->format('d/m/Y') }}</td>
                            <td>{{ $opname->warehouse->name ?? '-' }}</td>
                            <td>{{ $opname->user->name ?? '-' }}</td>
                            <td>{{ $opname->details_count }} barang</td>
                            <td>
                                @if($opname->status === 'pending')
                                    <span class="badge bg-warning text-dark">Menunggu</span>
                                @elseif($opname->status === 'approved')
                                    <span class="badge bg-success">Disetujui</span>
                                @else
                                    <span class="badge bg-danger">Ditolak</span>
                                @endif
                            </td>
                            <td>
                                <button
                                    class="btn btn-sm btn-outline-success"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#detail-{{ $opname->id }}"
                                >
                                    Lihat
                                </button>
                            </td>
                        </tr>

                        <tr class="collapse" id="detail-{{ $opname->id }}">
                            <td colspan="8" class="bg-light p-3">
                                <h6 class="fw-bold mb-3">Rincian Stock Opname</h6>

                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered bg-white">
                                        <thead>
                                            <tr>
                                                <th>Barang</th>
                                                <th>Lokasi Rak</th>
                                                <th>Stok Sistem</th>
                                                <th>Stok Fisik</th>
                                                <th>Selisih</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($opname->details as $detail)
                                                <tr>
                                                    <td>{{ $detail->item->name ?? '-' }}</td>
                                                    <td>{{ $detail->warehouseLocation->rack_code ?? '-' }}</td>
                                                    <td>{{ $detail->system_quantity }}</td>
                                                    <td>{{ $detail->physical_quantity }}</td>
                                                    <td>
                                                        @if($detail->difference > 0)
                                                            <span class="text-success fw-bold">
                                                                +{{ $detail->difference }}
                                                            </span>
                                                        @elseif($detail->difference < 0)
                                                            <span class="text-danger fw-bold">
                                                                {{ $detail->difference }}
                                                            </span>
                                                        @else
                                                            <span class="text-muted">0</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                @if($opname->notes)
                                    <p class="mb-2">
                                        <strong>Catatan:</strong> {{ $opname->notes }}
                                    </p>
                                @endif

                                @if($opname->status !== 'pending')
                                    <p class="mb-1">
                                        <strong>
                                            {{ $opname->status === 'approved' ? 'Disetujui oleh:' : 'Diproses oleh:' }}
                                        </strong>
                                        {{ $opname->approver->name ?? '-' }}
                                    </p>

                                    @if($opname->approval_notes)
                                        <p class="mb-0">
                                            <strong>Catatan persetujuan:</strong>
                                            {{ $opname->approval_notes }}
                                        </p>
                                    @endif
                                @endif

                                @if(auth()->user()->role?->slug === 'admin' && $opname->status === 'pending')
                                    <hr>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <form
                                                action="{{ route('stock-opnames.approve', $opname) }}"
                                                method="POST"
                                                onsubmit="return confirm('Setujui opname ini dan sesuaikan stok sistem dengan stok fisik?')"
                                            >
                                                @csrf

                                                <label class="form-label fw-semibold">
                                                    Catatan Persetujuan (opsional)
                                                </label>

                                                <textarea
                                                    name="approval_notes"
                                                    class="form-control mb-2"
                                                    rows="2"
                                                    placeholder="Catatan persetujuan..."
                                                ></textarea>

                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="bi bi-check-circle me-1"></i>
                                                    Setujui Opname
                                                </button>
                                            </form>
                                        </div>

                                        <div class="col-md-6">
                                            <form
                                                action="{{ route('stock-opnames.reject', $opname) }}"
                                                method="POST"
                                                onsubmit="return confirm('Tolak pengajuan stock opname ini?')"
                                            >
                                                @csrf

                                                <label class="form-label fw-semibold">
                                                    Alasan Penolakan
                                                </label>

                                                <textarea
                                                    name="approval_notes"
                                                    class="form-control mb-2"
                                                    rows="2"
                                                    placeholder="Tuliskan alasan penolakan..."
                                                    required
                                                ></textarea>

                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="bi bi-x-circle me-1"></i>
                                                    Tolak Opname
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $opnames->links() }}
        </div>
    @else
        <div class="text-center py-5">
            <i class="bi bi-clipboard-check display-4 text-muted"></i>
            <h6 class="mt-3">Belum ada data Stock Opname</h6>
            <p class="text-muted mb-0">Data pemeriksaan stok yang dibuat akan tampil di sini.</p>
        </div>
    @endif
</div>
@endsection
