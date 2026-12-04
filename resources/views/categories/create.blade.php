@extends('layouts.app')

@section('title', 'Tambah Kategori')

@section('content')

<div class="page-header">
    <div>
        <h3>Tambah Kategori</h3>
        <p>Tambahkan kategori barang baru ke dalam sistem.</p>
    </div>
</div>

<div class="content-card">

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Periksa kembali data yang dimasukkan.</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('categories.store') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label">
                Nama Kategori <span class="text-danger">*</span>
            </label>

            <input
                type="text"
                name="name"
                id="name"
                class="form-control"
                value="{{ old('name') }}"
                placeholder="Contoh: Elektronik"
                required
            >
        </div>

        <div class="mb-4">
            <label for="description" class="form-label">Deskripsi</label>

            <textarea
                name="description"
                id="description"
                rows="4"
                class="form-control"
                placeholder="Masukkan deskripsi kategori (opsional)"
            >{{ old('description') }}</textarea>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('categories.index') }}" class="btn btn-secondary">
                Batal
            </a>

            <button type="submit" class="btn btn-success">
                <i class="bi bi-save me-1"></i> Simpan Kategori
            </button>
        </div>
    </form>

</div>

@endsection
