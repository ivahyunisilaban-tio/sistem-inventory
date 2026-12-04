@extends('layouts.app')

@section('title', 'Tambah Gudang')

@section('content')
<div class="page-header">
    <div>
        <h3>Tambah Gudang</h3>
        <p>Tambahkan lokasi gudang baru ke sistem inventory.</p>
    </div>
</div>

<div class="content-card">
    <form action="{{ route('warehouses.store') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label">
                Nama Gudang <span class="text-danger">*</span>
            </label>
            <input type="text"
                   name="name"
                   id="name"
                   class="form-control @error('name') is-invalid @enderror"
                   value="{{ old('name') }}"
                   placeholder="Contoh: Gudang Utama"
                   required>
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="address" class="form-label">Alamat Gudang</label>
            <textarea name="address"
                      id="address"
                      rows="3"
                      class="form-control @error('address') is-invalid @enderror"
                      placeholder="Masukkan alamat gudang">{{ old('address') }}</textarea>
            @error('address')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Keterangan</label>
            <textarea name="description"
                      id="description"
                      rows="3"
                      class="form-control @error('description') is-invalid @enderror"
                      placeholder="Keterangan tambahan mengenai gudang">{{ old('description') }}</textarea>
            @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-save me-1"></i> Simpan
            </button>
            <a href="{{ route('warehouses.index') }}" class="btn btn-secondary">
                Kembali
            </a>
        </div>
    </form>
</div>
@endsection
