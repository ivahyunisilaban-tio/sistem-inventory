@extends('layouts.app')

@section('title', 'Tambah Barang')

@section('content')
<div class="page-header">
    <div>
        <h3>Tambah Barang</h3>
        <p>Tambahkan data barang baru ke dalam sistem inventory.</p>
    </div>
</div>

<div class="content-card">
    <form action="{{ route('items.store') }}" method="POST">
        @csrf

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="code" class="form-label">
                    Kode Barang <span class="text-danger">*</span>
                </label>
                <input type="text"
                       name="code"
                       id="code"
                       class="form-control @error('code') is-invalid @enderror"
                       value="{{ old('code') }}"
                       placeholder="Contoh: BRG-001"
                       required>
                @error('code')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6 mb-3">
                <label for="name" class="form-label">
                    Nama Barang <span class="text-danger">*</span>
                </label>
                <input type="text"
                       name="name"
                       id="name"
                       class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name') }}"
                       placeholder="Masukkan nama barang"
                       required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6 mb-3">
                <label for="category_id" class="form-label">
                    Kategori <span class="text-danger">*</span>
                </label>
                <select name="category_id"
                        id="category_id"
                        class="form-select @error('category_id') is-invalid @enderror"
                        required>
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}"
                            {{ old('category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6 mb-3">
                <label for="unit_id" class="form-label">
                    Satuan <span class="text-danger">*</span>
                </label>
                <select name="unit_id"
                        id="unit_id"
                        class="form-select @error('unit_id') is-invalid @enderror"
                        required>
                    <option value="">-- Pilih Satuan --</option>
                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}"
                            {{ old('unit_id') == $unit->id ? 'selected' : '' }}>
                            {{ $unit->name }} ({{ $unit->abbreviation }})
                        </option>
                    @endforeach
                </select>
                @error('unit_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6 mb-3">
                <label for="minimum_stock" class="form-label">
                    Stok Minimum <span class="text-danger">*</span>
                </label>
                <input type="number"
                       name="minimum_stock"
                       id="minimum_stock"
                       class="form-control @error('minimum_stock') is-invalid @enderror"
                       value="{{ old('minimum_stock', 0) }}"
                       min="0"
                       required>
                @error('minimum_stock')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6 mb-3">
                <label for="is_active" class="form-label">
                    Status Barang <span class="text-danger">*</span>
                </label>
                <select name="is_active"
                        id="is_active"
                        class="form-select @error('is_active') is-invalid @enderror"
                        required>
                    <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>
                        Aktif
                    </option>
                    <option value="0" {{ old('is_active') == '0' ? 'selected' : '' }}>
                        Tidak Aktif
                    </option>
                </select>
                @error('is_active')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 mb-3">
                <label for="description" class="form-label">Deskripsi Barang</label>
                <textarea name="description"
                          id="description"
                          rows="4"
                          class="form-control @error('description') is-invalid @enderror"
                          placeholder="Masukkan deskripsi barang">{{ old('description') }}</textarea>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-save me-1"></i> Simpan Barang
            </button>
            <a href="{{ route('items.index') }}" class="btn btn-secondary">
                Kembali
            </a>
        </div>
    </form>
</div>
@endsection
