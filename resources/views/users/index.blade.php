@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="page-header">
        <div>
            <div>
                <h3>Manajemen Pengguna</h3>
                <p>
                    Kelola akun pengguna dan hak akses sistem inventory.
                </p>
            </div>
        </div>

        @if(auth()->user()->role?->permissions->contains('slug', 'users.manage'))
            <a href="{{ route('users.create') }}" class="btn btn-success">
                <i class="bi bi-plus-circle me-1"></i>
                Tambah Pengguna
            </a>
        @endif
    </div>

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

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <form action="{{ route('users.index') }}" method="GET">
                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Cari Pengguna</label>
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Nama, username, atau email..."
                            value="{{ request('search') }}"
                        >
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Filter Role</label>
                        <select name="role_id" class="form-select">
                            <option value="">Semua Role</option>

                            @foreach($roles as $role)
                                <option
                                    value="{{ $role->id }}"
                                    {{ request('role_id') == $role->id ? 'selected' : '' }}
                                >
                                    {{ $role->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Cari
                        </button>

                        <a href="{{ route('users.index') }}" class="btn btn-secondary">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>

                </div>
            </form>

        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Daftar Pengguna</h6>
                <span class="badge bg-primary">
                    {{ $users->total() }} Pengguna
                </span>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" width="60">No</th>
                            <th>Nama Pengguna</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th width="160" class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($users as $index => $user)
                            <tr>
                                <td class="ps-3">
                                    {{ $users->firstItem() + $index }}
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $user->name }}
                                    </div>
                                    <small class="text-muted">
                                        ID: {{ $user->id }}
                                    </small>
                                </td>

                                <td>{{ $user->username }}</td>

                                <td>{{ $user->email }}</td>

                                <td>
                                    @php
                                        $roleColor = match($user->role?->slug) {
                                            'admin' => 'danger',
                                            'staf-gudang' => 'primary',
                                            'pimpinan' => 'success',
                                            default => 'secondary',
                                        };
                                    @endphp

                                    <span class="badge bg-{{ $roleColor }}">
                                        {{ $user->role?->name ?? 'Tidak memiliki role' }}
                                    </span>
                                </td>

                                <td class="text-center">
                                    @if(auth()->user()->role?->permissions->contains('slug', 'users.manage'))

                                        <a
                                            href="{{ route('users.edit', $user->id) }}"
                                            class="btn btn-sm btn-warning"
                                            title="Edit"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        @if(auth()->id() !== $user->id)
                                            <form
                                                action="{{ route('users.destroy', $user->id) }}"
                                                method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Yakin ingin menghapus pengguna ini?')"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-danger"
                                                    title="Hapus"
                                                >
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif

                                    @else
                                        <span class="text-muted">Tidak ada aksi</span>
                                    @endif
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="bi bi-people fs-1 text-muted"></i>
                                    <p class="text-muted mt-2 mb-0">
                                        Data pengguna tidak ditemukan.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>

            </div>
        </div>

        @if($users->hasPages())
            <div class="card-footer bg-white">
                {{ $users->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
