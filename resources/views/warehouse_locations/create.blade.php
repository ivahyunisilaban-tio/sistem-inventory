@extends('layouts.app')

@section('title', 'Tambah Lokasi Rak')

@section('content')
<div class="page-header">
    <div>
        <h3>Tambah Lokasi Rak</h3>
        <p>Tambahkan lokasi rak pada gudang yang tersedia.</p>
    </div>
</div>

<div class="content-card">
    <form action="{{ route('warehouse-locations.store') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label for="warehouse_id" class="form-label">
                Gudang <span class="text-danger">*</span>
            </label>
            <select name="warehouse_id"
                    id="warehouse_id"
                    class="form-select @error('warehouse_id') is-invalid @enderror"
                    required>
                <option value="">-- Pilih Gudang --</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}"
                        {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                        {{ $warehouse->name }}
                    </option>
                @endforeach
            </select>
            @error('warehouse_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="rack_code" class="form-label">
                Kode Rak <span class="text-danger">*</span>
            </label>
            <input type="text"
                   name="rack_code"
                   id="rack_code"
                   class="form-control @error('rack_code') is-invalid @enderror"
                   value="{{ old('rack_code') }}"
                   placeholder="Contoh: RAK-A01"
                   required>
            @error('rack_code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="location_name" class="form-label">
                Nama Lokasi <span class="text-danger">*</span>
            </label>
            <input type="text"
                   name="location_name"
                   id="location_name"
                   class="form-control @error('location_name') is-invalid @enderror"
                   value="{{ old('location_name') }}"
                   placeholder="Contoh: Rak Elektronik"
                   required>
            @error('location_name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Keterangan</label>
            <textarea name="description"
                      id="description"
                      rows="3"
                      class="form-control @error('description') is-invalid @enderror"
                      placeholder="Keterangan tambahan lokasi rak">{{ old('description') }}</textarea>
            @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-save me-1"></i> Simpan
            </button>
            <a href="{{ route('warehouse-locations.index') }}" class="btn btn-secondary">
                Kembali
            </a>
        </div>
    </form>
</div>
@endsection
