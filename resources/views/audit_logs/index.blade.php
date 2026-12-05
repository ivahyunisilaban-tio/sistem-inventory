 @extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
<div class="page-header">
    <div>
        <h3>Audit Log</h3>
        <p>
            Riwayat aktivitas pengguna dalam sistem inventory.
        </p>
    </div>
</div>

<div class="content-card">
    <form method="GET" action="{{ route('audit-logs.index') }}" class="row g-3 mb-4">

        <div class="col-md-4">
            <label class="form-label">Pencarian</label>
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Cari pengguna atau aktivitas..."
                value="{{ request('search') }}"
            >
        </div>

        <div class="col-md-2">
            <label class="form-label">Modul</label>
            <select name="module" class="form-select">
                <option value="">Semua Modul</option>
                @foreach($modules as $module)
                    <option
                        value="{{ $module }}"
                        {{ request('module') == $module ? 'selected' : '' }}
                    >
                        {{ $module }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <label class="form-label">Aktivitas</label>
            <select name="action" class="form-select">
                <option value="">Semua Aktivitas</option>
                <option value="create" {{ request('action') == 'create' ? 'selected' : '' }}>
                    Tambah
                </option>
                <option value="update" {{ request('action') == 'update' ? 'selected' : '' }}>
                    Ubah
                </option>
                <option value="delete" {{ request('action') == 'delete' ? 'selected' : '' }}>
                    Hapus
                </option>
                <option value="activity" {{ request('action') == 'activity' ? 'selected' : '' }}>
                    Aktivitas Umum
                </option>
            </select>
        </div>

        <div class="col-md-2">
            <label class="form-label">Dari Tanggal</label>
            <input
                type="date"
                name="start_date"
                class="form-control"
                value="{{ request('start_date') }}"
            >
        </div>

        <div class="col-md-2">
            <label class="form-label">Sampai Tanggal</label>
            <input
                type="date"
                name="end_date"
                class="form-control"
                value="{{ request('end_date') }}"
            >
        </div>

        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-search me-1"></i> Filter
            </button>

            <a href="{{ route('audit-logs.index') }}" class="btn btn-outline-secondary">
                Reset
            </a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>No.</th>
                    <th>Pengguna</th>
                    <th>Aktivitas</th>
                    <th>Modul</th>
                    <th>Deskripsi</th>
                    <th>IP Address</th>
                    <th>Waktu</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($logs as $index => $log)
                    <tr>
                        <td>{{ $logs->firstItem() + $index }}</td>

                        <td>
                            <strong>{{ $log->user->name ?? 'Pengguna tidak tersedia' }}</strong>
                        </td>

                        <td>
                            @if($log->action === 'create')
                                <span class="badge bg-success">Tambah</span>
                            @elseif($log->action === 'update')
                                <span class="badge bg-warning text-dark">Ubah</span>
                            @elseif($log->action === 'delete')
                                <span class="badge bg-danger">Hapus</span>
                            @else
                                <span class="badge bg-secondary">Aktivitas</span>
                            @endif
                        </td>

                        <td>{{ $log->module }}</td>

                        <td>{{ $log->description }}</td>

                        <td>{{ $log->ip_address ?? '-' }}</td>

                        <td>
                            {{ $log->created_at->format('d/m/Y H:i:s') }}
                        </td>

                        <td>
                            <a
                                href="{{ route('audit-logs.show', $log) }}"
                                class="btn btn-sm btn-outline-success"
                                title="Lihat detail"
                            >
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5">
                            <i class="bi bi-journal-text display-5 text-muted"></i>
                            <p class="mt-3 mb-0 text-muted">
                                Belum ada aktivitas yang tercatat.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $logs->links() }}
    </div>
</div>
@endsection
