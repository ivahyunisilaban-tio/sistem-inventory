@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="page-header">
        <div>
            <div>
                <h3>Pengaturan Sistem</h3>
                <p>
                    Kelola identitas aplikasi dan informasi perusahaan.
                </p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Terjadi kesalahan:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('settings.update') }}" method="POST">
        @csrf
        @method('PUT')

        {{-- INFORMASI APLIKASI --}}
        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-window me-2 text-success"></i>
                    Informasi Aplikasi
                </h6>
            </div>

            <div class="card-body">
                <div class="row g-3">

                    <div class="col-md-6">
                        <label for="app_name" class="form-label">
                            Nama Aplikasi <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="app_name"
                            id="app_name"
                            class="form-control @error('app_name') is-invalid @enderror"
                            value="{{ old('app_name', $settings['app_name'] ?? 'Sistem Inventory') }}"
                            placeholder="Masukkan nama aplikasi"
                            required
                        >

                        @error('app_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="app_description" class="form-label">
                            Deskripsi Aplikasi
                        </label>

                        <input
                            type="text"
                            name="app_description"
                            id="app_description"
                            class="form-control @error('app_description') is-invalid @enderror"
                            value="{{ old('app_description', $settings['app_description'] ?? '') }}"
                            placeholder="Contoh: Sistem Manajemen Persediaan Barang"
                        >

                        @error('app_description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                </div>
            </div>
        </div>

        {{-- INFORMASI PERUSAHAAN --}}
        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-building me-2 text-success"></i>
                    Informasi Perusahaan
                </h6>
            </div>

            <div class="card-body">
                <div class="row g-3">

                    <div class="col-md-6">
                        <label for="company_name" class="form-label">
                            Nama Perusahaan
                        </label>

                        <input
                            type="text"
                            name="company_name"
                            id="company_name"
                            class="form-control @error('company_name') is-invalid @enderror"
                            value="{{ old('company_name', $settings['company_name'] ?? '') }}"
                            placeholder="Masukkan nama perusahaan"
                        >

                        @error('company_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="company_email" class="form-label">
                            Email Perusahaan
                        </label>

                        <input
                            type="email"
                            name="company_email"
                            id="company_email"
                            class="form-control @error('company_email') is-invalid @enderror"
                            value="{{ old('company_email', $settings['company_email'] ?? '') }}"
                            placeholder="contoh@perusahaan.com"
                        >

                        @error('company_email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="company_phone" class="form-label">
                            Nomor Telepon
                        </label>

                        <input
                            type="text"
                            name="company_phone"
                            id="company_phone"
                            class="form-control @error('company_phone') is-invalid @enderror"
                            value="{{ old('company_phone', $settings['company_phone'] ?? '') }}"
                            placeholder="Contoh: 081234567890"
                        >

                        @error('company_phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="company_website" class="form-label">
                            Website Perusahaan
                        </label>

                        <input
                            type="url"
                            name="company_website"
                            id="company_website"
                            class="form-control @error('company_website') is-invalid @enderror"
                            value="{{ old('company_website', $settings['company_website'] ?? '') }}"
                            placeholder="https://www.perusahaan.com"
                        >

                        @error('company_website')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="company_address" class="form-label">
                            Alamat Perusahaan
                        </label>

                        <textarea
                            name="company_address"
                            id="company_address"
                            rows="4"
                            class="form-control @error('company_address') is-invalid @enderror"
                            placeholder="Masukkan alamat lengkap perusahaan"
                        >{{ old('company_address', $settings['company_address'] ?? '') }}</textarea>

                        @error('company_address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                </div>
            </div>
        </div>

        {{-- TOMBOL SIMPAN --}}
        <div class="d-flex justify-content-end mb-4">
            <button type="submit" class="btn btn-success px-4">
                <i class="bi bi-save me-1"></i>
                Simpan Pengaturan
            </button>
        </div>

    </form>

</div>
@endsection
