<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\Stock;
use App\Models\StockIn;
use App\Models\StockOut;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $totalItems = Item::where('is_active', true)->count();

        $totalCategories = Category::count();

        $totalSuppliers = Supplier::count();

        $totalWarehouses = Warehouse::count();

        $totalStockIn = StockIn::count();

        $totalStockOut = StockOut::count();

        $totalStock = Stock::sum('quantity');

        $minimumStockItems = Item::where('is_active', true)
            ->withSum('stocks', 'quantity')
            ->get()
            ->filter(function ($item) {
                return ($item->stocks_sum_quantity ?? 0)
                    <= $item->minimum_stock;
            });

        $stockInChart = StockIn::join(
                'stock_in_details',
                'stock_ins.id',
                '=',
                'stock_in_details.stock_in_id'
            )
            ->select(
                DB::raw('DATE(stock_ins.transaction_date) as date'),
                DB::raw('SUM(stock_in_details.quantity) as total')
            )
            ->whereDate(
                'stock_ins.transaction_date',
                '>=',
                now()->subDays(6)->toDateString()
            )
            ->groupBy(DB::raw('DATE(stock_ins.transaction_date)'))
            ->get()
            ->keyBy('date');

        $stockOutChart = StockOut::join(
                'stock_out_details',
                'stock_outs.id',
                '=',
                'stock_out_details.stock_out_id'
            )
            ->select(
                DB::raw('DATE(stock_outs.transaction_date) as date'),
                DB::raw('SUM(stock_out_details.quantity) as total')
            )
            ->whereDate(
                'stock_outs.transaction_date',
                '>=',
                now()->subDays(6)->toDateString()
            )
            ->groupBy(DB::raw('DATE(stock_outs.transaction_date)'))
            ->get()
            ->keyBy('date');

        $chartLabels = [];
        $stockInData = [];
        $stockOutData = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();

            $chartLabels[] = now()->subDays($i)->format('d/m');

            $stockInData[] = (int) ($stockInChart[$date]->total ?? 0);

            $stockOutData[] = (int) ($stockOutChart[$date]->total ?? 0);
        }

        $recentStockIns = StockIn::with([
                'supplier',
                'warehouse',
                'user',
            ])
            ->latest('transaction_date')
            ->latest('id')
            ->limit(5)
            ->get();

        $recentStockOuts = StockOut::with([
                'warehouse',
                'user',
            ])
            ->latest('transaction_date')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dashboard.index', compact(
            'totalItems',
            'totalCategories',
            'totalSuppliers',
            'totalWarehouses',
            'totalStockIn',
            'totalStockOut',
            'totalStock',
            'minimumStockItems',
            'chartLabels',
            'stockInData',
            'stockOutData',
            'recentStockIns',
            'recentStockOuts'
        ));
    }
}
