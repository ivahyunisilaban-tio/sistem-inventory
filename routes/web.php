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
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;

// ==========================================
// LOGIN
// ==========================================

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLoginForm'])
        ->middleware('guest')
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');
});

// ==========================================
// LOGOUT
// ==========================================

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ==========================================
// ROUTE YANG WAJIB LOGIN
// ==========================================

Route::middleware('auth')->group(function () {

    // DASHBOARD
    Route::middleware('permission:dashboard.view')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');
    });

    // KATEGORI
    Route::middleware('permission:categories.manage')->group(function () {
        Route::resource('categories', CategoryController::class)
            ->except(['show']);
    });

    // SATUAN
    Route::middleware('permission:units.manage')->group(function () {
        Route::resource('units', UnitController::class)
            ->except(['show']);
    });

    // GUDANG DAN LOKASI RAK
    Route::middleware('permission:warehouses.manage')->group(function () {
        Route::resource('warehouses', WarehouseController::class)
            ->except(['show']);

        Route::resource('warehouse-locations', WarehouseLocationController::class)
            ->except(['show']);
    });

    // MASTER DATA BARANG
    Route::prefix('items')
        ->name('items.')
        ->group(function () {

            Route::get('/', [ItemController::class, 'index'])
                ->middleware('permission:items.view')
                ->name('index');

            Route::get('/create', [ItemController::class, 'create'])
                ->middleware('permission:items.create')
                ->name('create');

            Route::post('/', [ItemController::class, 'store'])
                ->middleware('permission:items.create')
                ->name('store');

            Route::get('/{item}/edit', [ItemController::class, 'edit'])
                ->middleware('permission:items.update')
                ->name('edit');

            Route::put('/{item}', [ItemController::class, 'update'])
                ->middleware('permission:items.update')
                ->name('update');

            Route::delete('/{item}', [ItemController::class, 'destroy'])
                ->middleware('permission:items.delete')
                ->name('destroy');
        });

    // SUPPLIER
    Route::middleware('permission:suppliers.manage')->group(function () {
        Route::resource('suppliers', SupplierController::class)
            ->except(['show']);
    });

    // BARANG MASUK
    Route::middleware('permission:stock-in.manage')
        ->prefix('stock-ins')
        ->name('stock-ins.')
        ->group(function () {

            Route::get('/', [StockInController::class, 'index'])
                ->name('index');

            Route::get('/create', [StockInController::class, 'create'])
                ->name('create');

            Route::post('/', [StockInController::class, 'store'])
                ->name('store');
        });

    // BARANG KELUAR
    Route::middleware('permission:stock-out.manage')
        ->prefix('stock-outs')
        ->name('stock-outs.')
        ->group(function () {

            Route::get('/', [StockOutController::class, 'index'])
                ->name('index');

            Route::get('/create', [StockOutController::class, 'create'])
                ->name('create');

            Route::post('/', [StockOutController::class, 'store'])
                ->name('store');
        });

    // STOK BARANG
    Route::middleware('permission:stocks.view')
        ->prefix('stocks')
        ->name('stocks.')
        ->group(function () {

            Route::get('/', [StockController::class, 'index'])
                ->name('index');

            Route::get('/{item}/card', [StockController::class, 'card'])
                ->name('card');
        });

    // STOCK OPNAME
    Route::middleware('permission:stock-opname.manage')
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

    // PERSETUJUAN STOCK OPNAME
    Route::middleware('permission:adjustments.approve')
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

    // AUDIT LOG
    Route::middleware('permission:audit-logs.view')
        ->prefix('audit-logs')
        ->name('audit-logs.')
        ->group(function () {

            Route::get('/', [AuditLogController::class, 'index'])
                ->name('index');

            Route::get('/{auditLog}', [AuditLogController::class, 'show'])
                ->name('show');
        });

    // MANAJEMEN PENGGUNA
    Route::prefix('users')
        ->name('users.')
        ->group(function () {

            Route::get('/', [UserController::class, 'index'])
                ->middleware('permission:users.view')
                ->name('index');

            Route::get('/create', [UserController::class, 'create'])
                ->middleware('permission:users.manage')
                ->name('create');

            Route::post('/', [UserController::class, 'store'])
                ->middleware('permission:users.manage')
                ->name('store');

            Route::get('/{user}/edit', [UserController::class, 'edit'])
                ->middleware('permission:users.manage')
                ->name('edit');

            Route::put('/{user}', [UserController::class, 'update'])
                ->middleware('permission:users.manage')
                ->name('update');

            Route::delete('/{user}', [UserController::class, 'destroy'])
                ->middleware('permission:users.manage')
                ->name('destroy');
        });

    // PENGATURAN SISTEM
    Route::middleware('permission:settings.manage')
        ->prefix('settings')
        ->name('settings.')
        ->group(function () {

            Route::get('/', [SettingsController::class, 'index'])
                ->name('index');

            Route::put('/', [SettingsController::class, 'update'])
                ->name('update');
        });

    // NOTIFIKASI
    Route::prefix('notifications')
        ->name('notifications.')
        ->group(function () {

            Route::get('/', [NotificationController::class, 'index'])
                ->name('index');

            Route::patch('/read-all', [NotificationController::class, 'markAllAsRead'])
                ->name('read-all');

            Route::patch('/{notification}/read', [NotificationController::class, 'markAsRead'])
                ->name('read');
        });

        /*
        |--------------------------------------------------------------------------
        | Reports
        |--------------------------------------------------------------------------
        */

        Route::middleware('permission:reports.view')->prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])
                ->name('index');
        });
        Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])
        ->middleware('permission:reports.export')
        ->name('reports.export-csv');

        Route::get('/reports/export-excel', [ReportController::class, 'exportExcel'])
        ->middleware('permission:reports.export')
        ->name('reports.export-excel');
});

