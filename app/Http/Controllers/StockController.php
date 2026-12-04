<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockInDetail;
use App\Models\StockOutDetail;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;
        $status = $request->status;

        $items = Item::with(['category', 'unit'])
            ->withSum('stocks', 'quantity')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($status === 'minimum', function ($query) {
                $query->whereHas('stocks')
                    ->havingRaw(
                        'COALESCE((SELECT SUM(stocks.quantity)
                            FROM stocks
                            WHERE stocks.item_id = items.id), 0) <= items.minimum_stock'
                    );
            })
            ->when($status === 'safe', function ($query) {
                $query->havingRaw(
                    'COALESCE((SELECT SUM(stocks.quantity)
                        FROM stocks
                        WHERE stocks.item_id = items.id), 0) > items.minimum_stock'
                );
            })
            ->where('is_active', true)
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $totalItems = Item::where('is_active', true)->count();

        $minimumItems = Item::where('is_active', true)
            ->whereRaw(
                '(SELECT COALESCE(SUM(stocks.quantity), 0)
                FROM stocks
                WHERE stocks.item_id = items.id) <= items.minimum_stock'
            )
            ->count();

        return view('stocks.index', compact(
            'items',
            'totalItems',
            'minimumItems'
        ));
    }

    public function card(Item $item)
    {
        $item->load(['category', 'unit']);

        $stockInDetails = StockInDetail::with([
            'stockIn.warehouse',
            'stockIn.user',
            'warehouseLocation',
        ])
            ->where('item_id', $item->id)
            ->get()
            ->map(function ($detail) {
                return [
                    'date' => $detail->stockIn->transaction_date,
                    'code' => $detail->stockIn->transaction_code,
                    'type' => 'Barang Masuk',
                    'warehouse' => $detail->stockIn->warehouse->name ?? '-',
                    'location' => $detail->warehouseLocation->rack_code ?? '-',
                    'quantity_in' => $detail->quantity,
                    'quantity_out' => 0,
                    'user' => $detail->stockIn->user->name ?? '-',
                ];
            });

        $stockOutDetails = StockOutDetail::with([
            'stockOut.warehouse',
            'stockOut.user',
            'warehouseLocation',
        ])
            ->where('item_id', $item->id)
            ->get()
            ->map(function ($detail) {
                return [
                    'date' => $detail->stockOut->transaction_date,
                    'code' => $detail->stockOut->transaction_code,
                    'type' => 'Barang Keluar',
                    'warehouse' => $detail->stockOut->warehouse->name ?? '-',
                    'location' => $detail->warehouseLocation->rack_code ?? '-',
                    'quantity_in' => 0,
                    'quantity_out' => $detail->quantity,
                    'user' => $detail->stockOut->user->name ?? '-',
                ];
            });

        $movements = $stockInDetails
            ->concat($stockOutDetails)
            ->sortBy('date')
            ->values();

        $totalIn = $movements->sum('quantity_in');
        $totalOut = $movements->sum('quantity_out');

        $currentStock = $item->stocks()->sum('quantity');

        return view('stocks.card', compact(
            'item',
            'movements',
            'totalIn',
            'totalOut',
            'currentStock'
        ));
    }
}
