@extends('layouts.app')

@section('title', 'Tambah Barang Masuk')

@section('content')
<div class="page-header">
    <div>
        <h3>Tambah Barang Masuk</h3>
        <p>Catat barang yang diterima oleh gudang.</p>
    </div>
</div>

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

@if($warehouses->isEmpty())
    <div class="alert alert-warning">
        Belum ada data gudang. Tambahkan gudang dan lokasi rak terlebih dahulu sebelum mencatat barang masuk.
    </div>
@endif

@if($items->isEmpty())
    <div class="alert alert-warning">
        Belum ada barang aktif. Tambahkan data barang terlebih dahulu.
    </div>
@endif

<div class="content-card">
    <form action="{{ route('stock-ins.store') }}" method="POST">
        @csrf

        <h5 class="mb-3">Informasi Transaksi</h5>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Tanggal Transaksi <span class="text-danger">*</span></label>
                <input
                    type="date"
                    name="transaction_date"
                    class="form-control"
                    value="{{ old('transaction_date', now()->toDateString()) }}"
                    required
                >
            </div>

            <div class="col-md-6">
                <label class="form-label">Supplier</label>
                <select name="supplier_id" class="form-select">
                    <option value="">-- Pilih Supplier (Opsional) --</option>
                    @foreach($suppliers as $supplier)
                        <option
                            value="{{ $supplier->id }}"
                            @selected(old('supplier_id') == $supplier->id)
                        >
                            {{ $supplier->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Gudang <span class="text-danger">*</span></label>
                <select
                    name="warehouse_id"
                    id="warehouse_id"
                    class="form-select"
                    required
                >
                    <option value="">-- Pilih Gudang --</option>
                    @foreach($warehouses as $warehouse)
                        <option
                            value="{{ $warehouse->id }}"
                            @selected(old('warehouse_id') == $warehouse->id)
                        >
                            {{ $warehouse->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Nomor Referensi</label>
                <input
                    type="text"
                    name="reference_number"
                    class="form-control"
                    value="{{ old('reference_number') }}"
                    placeholder="Contoh: INV-001"
                >
            </div>

            <div class="col-12">
                <label class="form-label">Catatan</label>
                <textarea
                    name="notes"
                    class="form-control"
                    rows="2"
                    placeholder="Catatan tambahan..."
                >{{ old('notes') }}</textarea>
            </div>
        </div>

        <hr class="my-4">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Detail Barang</h5>
            <button type="button" class="btn btn-outline-success btn-sm" id="add-detail">
                <i class="bi bi-plus-circle me-1"></i> Tambah Barang
            </button>
        </div>

        <div id="details-container"></div>

        <template id="detail-template">
            <div class="border rounded p-3 mb-3 detail-row">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <strong class="detail-number">Barang</strong>
                    <button type="button" class="btn btn-outline-danger btn-sm remove-detail">
                        <i class="bi bi-trash"></i> Hapus
                    </button>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
                        <select name="details[__INDEX__][item_id]" class="form-select" required>
                            <option value="">-- Pilih Barang --</option>
                            @foreach($items as $item)
                                <option value="{{ $item->id }}">
                                    {{ $item->code }} - {{ $item->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Lokasi Rak <span class="text-danger">*</span></label>
                        <select
                            name="details[__INDEX__][warehouse_location_id]"
                            class="form-select location-select"
                            required
                        >
                            <option value="">-- Pilih Lokasi Rak --</option>
                            @foreach($warehouses as $warehouse)
                                @foreach($warehouse->locations as $location)
                                    <option
                                        value="{{ $location->id }}"
                                        data-warehouse-id="{{ $warehouse->id }}"
                                    >
                                        {{ $warehouse->name }} - {{ $location->rack_code }}
                                        ({{ $location->location_name }})
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            name="details[__INDEX__][quantity]"
                            class="form-control"
                            min="1"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Harga Satuan (Rp) <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            name="details[__INDEX__][unit_price]"
                            class="form-control"
                            min="0"
                            step="0.01"
                            value="0"
                            required
                        >
                    </div>
                </div>
            </div>
        </template>

        <hr class="my-4">

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('stock-ins.index') }}" class="btn btn-secondary">
                Batal
            </a>

            <button
                type="submit"
                class="btn btn-success"
                @disabled($warehouses->isEmpty() || $items->isEmpty())
            >
                <i class="bi bi-save me-1"></i> Simpan Transaksi
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('details-container');
    const template = document.getElementById('detail-template');
    const addButton = document.getElementById('add-detail');
    const warehouseSelect = document.getElementById('warehouse_id');

    let detailIndex = 0;

    function filterLocations(row) {
        const locationSelect = row.querySelector('.location-select');
        const selectedWarehouse = warehouseSelect.value;

        locationSelect.value = '';

        Array.from(locationSelect.options).forEach(option => {
            if (!option.dataset.warehouseId) {
                option.hidden = false;
                return;
            }

            option.hidden = option.dataset.warehouseId !== selectedWarehouse;
        });
    }

    function updateNumbers() {
        container.querySelectorAll('.detail-row').forEach((row, index) => {
            row.querySelector('.detail-number').textContent = 'Barang ' + (index + 1);
        });
    }

    function addDetail() {
        const html = template.innerHTML.replaceAll('__INDEX__', detailIndex);
        container.insertAdjacentHTML('beforeend', html);

        const row = container.lastElementChild;
        filterLocations(row);

        detailIndex++;
        updateNumbers();
    }

    addButton.addEventListener('click', addDetail);

    container.addEventListener('click', function (event) {
        const button = event.target.closest('.remove-detail');

        if (!button) return;

        button.closest('.detail-row').remove();
        updateNumbers();
    });

    warehouseSelect.addEventListener('change', function () {
        container.querySelectorAll('.detail-row').forEach(filterLocations);
    });

    addDetail();
});
</script>
@endpush
