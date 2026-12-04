<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\Warehouse;

class DashboardController extends Controller
{
    public function index()
    {
        $totalItems = Item::count();
        $totalCategories = Category::count();
        $totalSuppliers = Supplier::count();
        $totalWarehouses = Warehouse::count();

        return view('dashboard.index', compact(
            'totalItems',
            'totalCategories',
            'totalSuppliers',
            'totalWarehouses'
        ));
    }
}
