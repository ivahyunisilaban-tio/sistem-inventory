<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use App\Exports\InventoryReportExport;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    /**
     * Menampilkan halaman laporan inventory.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'type' => [
                'nullable',
                'in:all,stock-in,stock-out,stock',
            ],
            'start_date' => [
                'nullable',
                'date',
            ],
            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],
            'warehouse_id' => [
                'nullable',
                'exists:warehouses,id',
            ],
        ]);

        $type = $validated['type'] ?? 'all';
        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;
        $warehouseId = $validated['warehouse_id'] ?? null;

        $warehouses = Warehouse::orderBy('name')->get();

        $stockIns = collect();
        $stockOuts = collect();
        $stocks = collect();

        if (in_array($type, ['all', 'stock-in'], true)) {
            $stockIns = StockIn::with([
                'supplier',
                'warehouse',
                'user',
                'details.item',
                'details.warehouseLocation',
            ])
                ->when($startDate, function ($query) use ($startDate) {
                    $query->whereDate('transaction_date', '>=', $startDate);
                })
                ->when($endDate, function ($query) use ($endDate) {
                    $query->whereDate('transaction_date', '<=', $endDate);
                })
                ->when($warehouseId, function ($query) use ($warehouseId) {
                    $query->where('warehouse_id', $warehouseId);
                })
                ->latest('transaction_date')
                ->get();
        }

        if (in_array($type, ['all', 'stock-out'], true)) {
            $stockOuts = StockOut::with([
                'warehouse',
                'user',
                'details.item',
                'details.warehouseLocation',
            ])
                ->when($startDate, function ($query) use ($startDate) {
                    $query->whereDate('transaction_date', '>=', $startDate);
                })
                ->when($endDate, function ($query) use ($endDate) {
                    $query->whereDate('transaction_date', '<=', $endDate);
                })
                ->when($warehouseId, function ($query) use ($warehouseId) {
                    $query->where('warehouse_id', $warehouseId);
                })
                ->latest('transaction_date')
                ->get();
        }

        if ($type === 'stock') {
            $stocks = Stock::with([
                'item.category',
                'item.unit',
                'warehouseLocation.warehouse',
            ])
                ->whereHas('warehouseLocation', function ($query) use ($warehouseId) {
                    $query->when($warehouseId, function ($q) use ($warehouseId) {
                        $q->where('warehouse_id', $warehouseId);
                    });
                })
                ->get();
        }

        $totalStockIn = $stockIns->sum(function ($transaction) {
            return $transaction->details->sum('quantity');
        });

        $totalStockOut = $stockOuts->sum(function ($transaction) {
            return $transaction->details->sum('quantity');
        });

        $totalStock = $stocks->sum('quantity');

        return view('reports.index', compact(
            'type',
            'startDate',
            'endDate',
            'warehouseId',
            'warehouses',
            'stockIns',
            'stockOuts',
            'stocks',
            'totalStockIn',
            'totalStockOut',
            'totalStock'
        ));
    }
    
    /**
     * Mengekspor laporan ke format CSV yang dapat dibuka di Excel.
     */
    public function exportCsv(Request $request)
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:all,stock-in,stock-out,stock'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
        ]);

        $type = $validated['type'] ?? 'all';
        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;
        $warehouseId = $validated['warehouse_id'] ?? null;

        $fileName = 'laporan-inventory-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use (
            $type,
            $startDate,
            $endDate,
            $warehouseId
        ) {
            $file = fopen('php://output', 'w');

            // BOM agar karakter UTF-8 terbaca dengan baik di Excel.
            fwrite($file, "\xEF\xBB\xBF");

            if (in_array($type, ['all', 'stock-in'], true)) {
                fputcsv($file, [
                    'JENIS',
                    'KODE TRANSAKSI',
                    'TANGGAL',
                    'GUDANG',
                    'BARANG',
                    'KODE BARANG',
                    'JUMLAH',
                    'SUPPLIER',
                    'PETUGAS',
                ], ';');

                $stockIns = StockIn::with([
                    'warehouse',
                    'supplier',
                    'user',
                    'details.item',
                ])
                    ->when($startDate, fn ($query) =>
                        $query->whereDate('transaction_date', '>=', $startDate)
                    )
                    ->when($endDate, fn ($query) =>
                        $query->whereDate('transaction_date', '<=', $endDate)
                    )
                    ->when($warehouseId, fn ($query) =>
                        $query->where('warehouse_id', $warehouseId)
                    )
                    ->latest('transaction_date')
                    ->get();

                foreach ($stockIns as $transaction) {
                    foreach ($transaction->details as $detail) {
                        fputcsv($file, [
                            'Barang Masuk',
                            $transaction->transaction_code,
                            $transaction->transaction_date?->format('Y-m-d'),
                            $transaction->warehouse?->name,
                            $detail->item?->name,
                            $detail->item?->code,
                            $detail->quantity,
                            $transaction->supplier?->name,
                            $transaction->user?->name,
                        ], ';');
                    }
                }
            }

            if (in_array($type, ['all', 'stock-out'], true)) {
                if ($type === 'stock-out') {
                    fputcsv($file, [
                        'JENIS',
                        'KODE TRANSAKSI',
                        'TANGGAL',
                        'GUDANG',
                        'BARANG',
                        'KODE BARANG',
                        'JUMLAH',
                        'PENERIMA',
                        'PETUGAS',
                    ], ';');
                }

                $stockOuts = StockOut::with([
                    'warehouse',
                    'user',
                    'details.item',
                ])
                    ->when($startDate, fn ($query) =>
                        $query->whereDate('transaction_date', '>=', $startDate)
                    )
                    ->when($endDate, fn ($query) =>
                        $query->whereDate('transaction_date', '<=', $endDate)
                    )
                    ->when($warehouseId, fn ($query) =>
                        $query->where('warehouse_id', $warehouseId)
                    )
                    ->latest('transaction_date')
                    ->get();

                foreach ($stockOuts as $transaction) {
                    foreach ($transaction->details as $detail) {
                        fputcsv($file, [
                            'Barang Keluar',
                            $transaction->transaction_code,
                            $transaction->transaction_date?->format('Y-m-d'),
                            $transaction->warehouse?->name,
                            $detail->item?->name,
                            $detail->item?->code,
                            $detail->quantity,
                            $transaction->recipient_name,
                            $transaction->user?->name,
                        ], ';');
                    }
                }
            }

            if ($type === 'stock') {
                fputcsv($file, [
                    'KODE BARANG',
                    'NAMA BARANG',
                    'KATEGORI',
                    'GUDANG',
                    'LOKASI',
                    'JUMLAH STOK',
                    'STOK MINIMUM',
                    'STATUS',
                ], ';');

                $stocks = Stock::with([
                    'item.category',
                    'warehouseLocation.warehouse',
                ])
                    ->whereHas('warehouseLocation', function ($query) use ($warehouseId) {
                        $query->when($warehouseId, fn ($q) =>
                            $q->where('warehouse_id', $warehouseId)
                        );
                    })
                    ->get();

                foreach ($stocks as $stock) {
                    $minimum = $stock->item?->minimum_stock ?? 0;

                    fputcsv($file, [
                        $stock->item?->code,
                        $stock->item?->name,
                        $stock->item?->category?->name,
                        $stock->warehouseLocation?->warehouse?->name,
                        $stock->warehouseLocation?->rack_code,
                        $stock->quantity,
                        $minimum,
                        $stock->quantity <= $minimum ? 'Stok Minimum' : 'Aman',
                    ], ';');
                }
            }

            fclose($file);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
 * Mengekspor laporan ke format Excel.
 */
public function exportExcel(Request $request)
{
    $validated = $request->validate([
        'type' => ['nullable', 'in:all,stock-in,stock-out,stock'],
        'start_date' => ['nullable', 'date'],
        'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        'warehouse_id' => ['nullable', 'exists:warehouses,id'],
    ]);

    $type = $validated['type'] ?? 'all';

    $export = new InventoryReportExport(
        $type,
        $validated['start_date'] ?? null,
        $validated['end_date'] ?? null,
        isset($validated['warehouse_id'])
            ? (int) $validated['warehouse_id']
            : null
    );

    $fileName = 'laporan-inventory-' . now()->format('Ymd-His') . '.xlsx';

    return Excel::download($export, $fileName);
}

}
