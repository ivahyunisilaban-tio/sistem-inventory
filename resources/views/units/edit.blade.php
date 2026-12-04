@extends('layouts.app')

@section('title', 'Edit Satuan')

@section('content')
<div class="page-header">
    <div>
        <h3>Edit Satuan</h3>
        <p>Ubah informasi satuan barang.</p>
    </div>
</div>

<div class="content-card">
    <form action="{{ route('units.update', $unit->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label for="name" class="form-label">Nama Satuan <span class="text-danger">*</span></label>
            <input type="text"
                   name="name"
                   id="name"
                   class="form-control @error('name') is-invalid @enderror"
                   value="{{ old('name', $unit->name) }}"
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
                   value="{{ old('abbreviation', $unit->abbreviation) }}"
                   required>
            @error('abbreviation')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-save me-1"></i> Simpan Perubahan
            </button>
            <a href="{{ route('units.index') }}" class="btn btn-secondary">
                Kembali
            </a>
        </div>
    </form>
</div>
@endsection
