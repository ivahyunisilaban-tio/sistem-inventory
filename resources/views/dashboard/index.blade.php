
@extends('layouts.app')

@section('title', 'Dashboard')

@push('styles')
<style>
    .stat-card {
        background: white;
        border: 0;
        border-radius: 12px;
        padding: 22px;
        height: 100%;
        box-shadow: 0 2px 10px rgba(0,0,0,.04);
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        background: #e5f4eb;
        color: #198754;
    }

    .stat-number {
        font-size: 28px;
        font-weight: bold;
        margin-top: 15px;
    }
</style>
@endpush

@section('content')

<div class="page-header">
    <div>
        <h3>Dashboard</h3>
        <p>Ringkasan informasi sistem inventory</p>
    </div>

    <div class="text-end">
        <strong>{{ auth()->user()->name }}</strong>
        <div class="text-secondary small">
            {{ auth()->user()->role->name }}
        </div>
    </div>
</div>

<div class="row g-4">

    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-box-seam"></i>
            </div>
            <div class="text-secondary mt-3">Total Barang</div>
            <div class="stat-number">{{ $totalItems }}</div>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-tags"></i>
            </div>
            <div class="text-secondary mt-3">Total Kategori</div>
            <div class="stat-number">{{ $totalCategories }}</div>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-truck"></i>
            </div>
            <div class="text-secondary mt-3">Total Supplier</div>
            <div class="stat-number">{{ $totalSuppliers }}</div>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-building"></i>
            </div>
            <div class="text-secondary mt-3">Total Gudang</div>
            <div class="stat-number">{{ $totalWarehouses }}</div>
        </div>
    </div>

</div>

<div class="card border-0 shadow-sm mt-4">
    <div class="card-body p-4">
        <h5 class="fw-bold">Selamat Datang!</h5>
        <p class="text-secondary mb-0">
            Selamat datang di Sistem Inventory.
            Gunakan menu navigasi untuk mengelola data persediaan barang.
        </p>
    </div>
</div>

<div class="text-secondary small mt-4">
    &copy; {{ date('Y') }} Sistem Inventory
</div>

@endsection