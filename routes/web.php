<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WarehouseLocationController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockOpnameController;

// Login
Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');
});

// Halaman setelah login
Route::middleware(['auth', 'permission:dashboard.view'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');
});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'permission:categories.manage'])->group(function () {
    Route::resource('categories', CategoryController::class)
        ->except(['show']);
});

Route::middleware(['auth', 'permission:units.manage'])->group(function () {
    Route::resource('units', UnitController::class)
        ->except(['show']);
});

Route::middleware(['auth', 'permission:warehouses.manage'])->group(function () {
    Route::resource('warehouses', WarehouseController::class)
        ->except(['show']);

    Route::resource('warehouse-locations', WarehouseLocationController::class)
        ->except(['show']);
});

// Master Data Barang
Route::get('/items', [ItemController::class, 'index'])
    ->middleware('permission:items.view')
    ->name('items.index');

Route::get('/items/create', [ItemController::class, 'create'])
    ->middleware('permission:items.create')
    ->name('items.create');

Route::post('/items', [ItemController::class, 'store'])
    ->middleware('permission:items.create')
    ->name('items.store');

Route::get('/items/{item}/edit', [ItemController::class, 'edit'])
    ->middleware('permission:items.update')
    ->name('items.edit');

Route::put('/items/{item}', [ItemController::class, 'update'])
    ->middleware('permission:items.update')
    ->name('items.update');

Route::delete('/items/{item}', [ItemController::class, 'destroy'])
    ->middleware('permission:items.delete')
    ->name('items.destroy');

// Master Data Supplier
Route::middleware(['auth', 'permission:suppliers.manage'])->group(function () {
    Route::resource('suppliers', SupplierController::class)
        ->except(['show']);
});

Route::middleware(['auth', 'permission:stock-in.manage'])
    ->prefix('stock-ins')
    ->name('stock-ins.')
    ->group(function () {
        Route::get('/', [StockInController::class, 'index'])->name('index');
        Route::get('/create', [StockInController::class, 'create'])->name('create');
        Route::post('/', [StockInController::class, 'store'])->name('store');
    });

Route::middleware(['auth', 'permission:stock-out.manage'])
    ->prefix('stock-outs')
    ->name('stock-outs.')
    ->group(function () {
        Route::get('/', [StockOutController::class, 'index'])->name('index');
        Route::get('/create', [StockOutController::class, 'create'])->name('create');
        Route::post('/', [StockOutController::class, 'store'])->name('store');
    });

Route::middleware(['auth', 'permission:stocks.view'])
    ->prefix('stocks')
    ->name('stocks.')
    ->group(function () {
        Route::get('/', [StockController::class, 'index'])->name('index');
        Route::get('/{item}/card', [StockController::class, 'card'])
            ->name('card');
    });

Route::middleware(['auth', 'permission:stock-opname.manage'])
    ->prefix('stock-opnames')
    ->name('stock-opnames.')
    ->group(function () {
        Route::get('/', [StockOpnameController::class, 'index'])
            ->name('index');

        Route::get('/create', [StockOpnameController::class, 'create'])
            ->name('create');

        Route::post('/', [StockOpnameController::class, 'store'])
            ->name('store');
    });

Route::middleware(['auth', 'permission:adjustments.approve'])
    ->prefix('stock-opnames')
    ->name('stock-opnames.')
    ->group(function () {
        Route::post('/{stockOpname}/approve', [
            StockOpnameController::class,
            'approve'
        ])->name('approve');

        Route::post('/{stockOpname}/reject', [
            StockOpnameController::class,
            'reject'
        ])->name('reject');
    });