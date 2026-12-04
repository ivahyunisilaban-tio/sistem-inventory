@extends('layouts.app')

@section('title', 'Tambah Satuan')

@section('content')
<div class="page-header">
    <div>
        <h3 >Tambah Satuan</h3>
        <p>Tambahkan satuan baru untuk kebutuhan data barang.</p>
    </div>
    
    <a href="{{ route('categories.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="content-card">
    <form action="{{ route('units.store') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label">Nama Satuan <span class="text-danger">*</span></label>
            <input type="text"
                   name="name"
                   id="name"
                   class="form-control @error('name') is-invalid @enderror"
                   value="{{ old('name') }}"
                   placeholder="Contoh: Kilogram"
                   required>
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="abbreviation" class="form-label">Singkatan <span class="text-danger">*</span></label>
            <input type="text"
                   name="abbreviation"
                   id="abbreviation"
                   class="form-control @error('abbreviation') is-invalid @enderror"
                   value="{{ old('abbreviation') }}"
                   placeholder="Contoh: Kg"
                   required>
            @error('abbreviation')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-save me-1"></i> Simpan
            </button>
            <a href="{{ route('units.index') }}" class="btn btn-secondary">
                Kembali
            </a>
        </div>
    </form>
</div>
@endsection
