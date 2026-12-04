@extends('layouts.app')

@section('title', 'Tambah Stock Opname')

@section('content')
<div class="page-header">
    <div>
        <h3>Tambah Stock Opname</h3>
        <p>Catat hasil penghitungan fisik barang di gudang.</p>
    </div>
</div>

<div class="content-card">
    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Periksa kembali data yang dimasukkan:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('stock-opnames.store') }}" method="POST" id="opnameForm">
        @csrf

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label">Gudang <span class="text-danger">*</span></label>
                <select name="warehouse_id" id="warehouse_id" class="form-select" required>
                    <option value="">Pilih Gudang</option>
                    @foreach($warehouses as $warehouse)
                        <option
                            value="{{ $warehouse->id }}"
                            {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}
                        >
                            {{ $warehouse->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Tanggal Opname <span class="text-danger">*</span></label>
                <input
                    type="date"
                    name="opname_date"
                    class="form-control"
                    value="{{ old('opname_date', date('Y-m-d')) }}"
                    required
                >
            </div>

            <div class="col-12">
                <label class="form-label">Catatan</label>
                <textarea
                    name="notes"
                    class="form-control"
                    rows="2"
                    placeholder="Catatan pemeriksaan stok (opsional)"
                >{{ old('notes') }}</textarea>
            </div>
        </div>

        <hr>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-1">Rincian Barang</h5>
                <small class="text-muted">
                    Masukkan jumlah fisik sesuai hasil penghitungan di gudang.
                </small>
            </div>

            <button type="button" class="btn btn-outline-success btn-sm" id="addDetail">
                <i class="bi bi-plus-circle me-1"></i> Tambah Barang
            </button>
        </div>

        <div id="detailContainer">
            <div class="detail-row border rounded p-3 mb-3">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">Barang <span class="text-danger">*</span></label>
                        <select name="details[0][item_id]" class="form-select item-select" required>
                            <option value="">Pilih Barang</option>
                            @foreach($items as $item)
                                <option value="{{ $item->id }}">
                                    {{ $item->code }} - {{ $item->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Lokasi Rak <span class="text-danger">*</span></label>
                        <select
                            name="details[0][warehouse_location_id]"
                            class="form-select location-select"
                            required
                        >
                            <option value="">Pilih Lokasi Rak</option>
                            @foreach($warehouses as $warehouse)
                                @foreach($warehouse->locations as $location)
                                    <option
                                        value="{{ $location->id }}"
                                        data-warehouse-id="{{ $warehouse->id }}"
                                    >
                                        {{ $warehouse->name }} - {{ $location->rack_code }}
                                        {{ $location->location_name ? ' - '.$location->location_name : '' }}
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Jumlah Fisik <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            name="details[0][physical_quantity]"
                            class="form-control"
                            min="0"
                            value="0"
                            required
                        >
                    </div>

                    <div class="col-md-1">
                        <button type="button" class="btn btn-outline-danger remove-detail w-100" disabled>
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-info">
            <i class="bi bi-info-circle me-1"></i>
            Jumlah stok sistem akan diambil otomatis oleh sistem saat data disimpan.
            Selisih stok dihitung berdasarkan jumlah fisik dikurangi jumlah stok sistem.
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('stock-opnames.index') }}" class="btn btn-secondary">
                Kembali
            </a>
            <button type="submit" class="btn btn-success">
                <i class="bi bi-save me-1"></i> Simpan Stock Opname
            </button>
        </div>
    </form>
</div>

{{-- Template baris barang --}}
<template id="detailTemplate">
    <div class="detail-row border rounded p-3 mb-3">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Barang <span class="text-danger">*</span></label>
                <select class="form-select item-select" required>
                    <option value="">Pilih Barang</option>
                    @foreach($items as $item)
                        <option value="{{ $item->id }}">
                            {{ $item->code }} - {{ $item->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Lokasi Rak <span class="text-danger">*</span></label>
                <select class="form-select location-select" required>
                    <option value="">Pilih Lokasi Rak</option>
                    @foreach($warehouses as $warehouse)
                        @foreach($warehouse->locations as $location)
                            <option
                                value="{{ $location->id }}"
                                data-warehouse-id="{{ $warehouse->id }}"
                            >
                                {{ $warehouse->name }} - {{ $location->rack_code }}
                                {{ $location->location_name ? ' - '.$location->location_name : '' }}
                            </option>
                        @endforeach
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">Jumlah Fisik <span class="text-danger">*</span></label>
                <input type="number" class="form-control" min="0" value="0" required>
            </div>

            <div class="col-md-1">
                <button type="button" class="btn btn-outline-danger remove-detail w-100">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </div>
    </div>
</template>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('detailContainer');
    const template = document.getElementById('detailTemplate');
    const warehouseSelect = document.getElementById('warehouse_id');
    const addButton = document.getElementById('addDetail');

    let detailIndex = 1;

    function filterLocations(row) {
        const selectedWarehouse = warehouseSelect.value;
        const locationSelect = row.querySelector('.location-select');

        locationSelect.value = '';

        Array.from(locationSelect.options).forEach(option => {
            if (!option.value) {
                option.hidden = false;
                return;
            }

            option.hidden = !selectedWarehouse ||
                option.dataset.warehouseId !== selectedWarehouse;
        });

        locationSelect.disabled = !selectedWarehouse;
    }

    function updateRemoveButtons() {
        const rows = container.querySelectorAll('.detail-row');

        rows.forEach(row => {
            row.querySelector('.remove-detail').disabled = rows.length === 1;
        });
    }

    function assignNames(row, index) {
        row.querySelector('.item-select').name = `details[${index}][item_id]`;
        row.querySelector('.location-select').name =
            `details[${index}][warehouse_location_id]`;
        row.querySelector('input[type="number"]').name =
            `details[${index}][physical_quantity]`;
    }

    warehouseSelect.addEventListener('change', function () {
        container.querySelectorAll('.detail-row').forEach(filterLocations);
    });

    addButton.addEventListener('click', function () {
        const fragment = template.content.cloneNode(true);
        const row = fragment.querySelector('.detail-row');

        assignNames(row, detailIndex);
        detailIndex++;

        container.appendChild(fragment);

        const addedRow = container.lastElementChild;
        filterLocations(addedRow);
        updateRemoveButtons();
    });

    container.addEventListener('click', function (event) {
        const removeButton = event.target.closest('.remove-detail');

        if (!removeButton) return;

        const rows = container.querySelectorAll('.detail-row');

        if (rows.length > 1) {
            removeButton.closest('.detail-row').remove();
            updateRemoveButtons();
        }
    });

    container.querySelectorAll('.detail-row').forEach(filterLocations);
    updateRemoveButtons();
});
</script>
@endpush
