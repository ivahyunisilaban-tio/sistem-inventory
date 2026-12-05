<?php

namespace App\Exports;

use App\Models\Stock;
use App\Models\StockIn;
use App\Models\StockOut;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InventoryReportExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    protected string $type;
    protected ?string $startDate;
    protected ?string $endDate;
    protected ?int $warehouseId;

    public function __construct(
        string $type = 'all',
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $warehouseId = null
    ) {
        $this->type = $type;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->warehouseId = $warehouseId;
    }

    public function headings(): array
    {
        if ($this->type === 'stock') {
            return [
                'KODE BARANG',
                'NAMA BARANG',
                'KATEGORI',
                'GUDANG',
                'LOKASI',
                'JUMLAH STOK',
                'STOK MINIMUM',
                'STATUS',
            ];
        }

        return [
            'JENIS',
            'KODE TRANSAKSI',
            'TANGGAL',
            'GUDANG',
            'BARANG',
            'KODE BARANG',
            'JUMLAH',
            'SUPPLIER / PENERIMA',
            'PETUGAS',
        ];
    }

    public function collection(): Collection
    {
        if ($this->type === 'stock') {
            return Stock::with([
                'item.category',
                'warehouseLocation.warehouse',
            ])
                ->whereHas('warehouseLocation', function ($query) {
                    $query->when(
                        $this->warehouseId,
                        fn ($q) => $q->where('warehouse_id', $this->warehouseId)
                    );
                })
                ->get()
                ->map(function ($stock) {
                    $minimum = $stock->item?->minimum_stock ?? 0;

                    return [
                        $stock->item?->code,
                        $stock->item?->name,
                        $stock->item?->category?->name,
                        $stock->warehouseLocation?->warehouse?->name,
                        $stock->warehouseLocation?->rack_code,
                        $stock->quantity,
                        $minimum,
                        $stock->quantity <= $minimum ? 'Stok Minimum' : 'Aman',
                    ];
                });
        }

        $rows = collect();

        if (in_array($this->type, ['all', 'stock-in'], true)) {
            $stockIns = StockIn::with([
                'warehouse',
                'supplier',
                'user',
                'details.item',
            ])
                ->when($this->startDate, fn ($query) =>
                    $query->whereDate('transaction_date', '>=', $this->startDate)
                )
                ->when($this->endDate, fn ($query) =>
                    $query->whereDate('transaction_date', '<=', $this->endDate)
                )
                ->when($this->warehouseId, fn ($query) =>
                    $query->where('warehouse_id', $this->warehouseId)
                )
                ->latest('transaction_date')
                ->get();

            foreach ($stockIns as $transaction) {
                foreach ($transaction->details as $detail) {
                    $rows->push([
                        'Barang Masuk',
                        $transaction->transaction_code,
                        $transaction->transaction_date?->format('Y-m-d'),
                        $transaction->warehouse?->name,
                        $detail->item?->name,
                        $detail->item?->code,
                        $detail->quantity,
                        $transaction->supplier?->name,
                        $transaction->user?->name,
                    ]);
                }
            }
        }

        if (in_array($this->type, ['all', 'stock-out'], true)) {
            $stockOuts = StockOut::with([
                'warehouse',
                'user',
                'details.item',
            ])
                ->when($this->startDate, fn ($query) =>
                    $query->whereDate('transaction_date', '>=', $this->startDate)
                )
                ->when($this->endDate, fn ($query) =>
                    $query->whereDate('transaction_date', '<=', $this->endDate)
                )
                ->when($this->warehouseId, fn ($query) =>
                    $query->where('warehouse_id', $this->warehouseId)
                )
                ->latest('transaction_date')
                ->get();

            foreach ($stockOuts as $transaction) {
                foreach ($transaction->details as $detail) {
                    $rows->push([
                        'Barang Keluar',
                        $transaction->transaction_code,
                        $transaction->transaction_date?->format('Y-m-d'),
                        $transaction->warehouse?->name,
                        $detail->item?->name,
                        $detail->item?->code,
                        $detail->quantity,
                        $transaction->recipient_name,
                        $transaction->user?->name,
                    ]);
                }
            }
        }

        return $rows;
    }
}
