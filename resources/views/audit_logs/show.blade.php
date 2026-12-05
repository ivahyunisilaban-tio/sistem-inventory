@extends('layouts.app')

@section('title', 'Detail Audit Log')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
        <div>
            <h3>Detail Audit Log</h3>
            <p>Informasi lengkap aktivitas pengguna.</p>
        </div>
    </div>

    <a href="{{ route('audit-logs.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="content-card">
    <h5 class="mb-3">Informasi Aktivitas</h5>

    <div class="table-responsive">
        <table class="table table-bordered">
            <tr>
                <th width="220">Pengguna</th>
                <td>{{ $auditLog->user->name ?? 'Pengguna tidak tersedia' }}</td>
            </tr>

            <tr>
                <th>Jenis Aktivitas</th>
                <td>{{ ucfirst($auditLog->action) }}</td>
            </tr>

            <tr>
                <th>Modul</th>
                <td>{{ $auditLog->module }}</td>
            </tr>

            <tr>
                <th>Deskripsi</th>
                <td>{{ $auditLog->description }}</td>
            </tr>

            <tr>
                <th>IP Address</th>
                <td>{{ $auditLog->ip_address ?? '-' }}</td>
            </tr>

            <tr>
                <th>User Agent</th>
                <td class="text-break">{{ $auditLog->user_agent ?? '-' }}</td>
            </tr>

            <tr>
                <th>Waktu Aktivitas</th>
                <td>{{ $auditLog->created_at->format('d/m/Y H:i:s') }}</td>
            </tr>
        </table>
    </div>

    <hr>

    <div class="row g-4">
        <div class="col-md-6">
            <h6 class="fw-bold mb-3">Data Sebelum Perubahan</h6>

            @if($auditLog->old_values)
                <pre class="bg-light border rounded p-3 text-wrap"><code>{{ json_encode($auditLog->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</code></pre>
            @else
                <div class="alert alert-light border">
                    Tidak ada data sebelumnya.
                </div>
            @endif
        </div>

        <div class="col-md-6">
            <h6 class="fw-bold mb-3">Data Setelah Perubahan</h6>

            @if($auditLog->new_values)
                <pre class="bg-light border rounded p-3 text-wrap"><code>{{ json_encode($auditLog->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</code></pre>
            @else
                <div class="alert alert-light border">
                    Tidak ada data setelah perubahan.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
