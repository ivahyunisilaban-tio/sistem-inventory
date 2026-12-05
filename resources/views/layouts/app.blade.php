<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $appName = \App\Models\Setting::getValue('app_name', 'Sistem Inventory');
    @endphp

    <title>@yield('title', $appName) - {{ $appName }}</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background: #f5f7f6;
            font-family: Arial, sans-serif;
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #198754;
            color: white;
            padding: 25px 18px;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar h4 {
            font-weight: bold;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px 14px;
            margin-bottom: 8px;
            border-radius: 7px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255,255,255,.2);
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
            min-height: 100vh;
        }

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

        .content-card {
            background: white;
            border: 0;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .page-header h3 {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .page-header p {
            color: #6c757d;
            margin-bottom: 0;
        }

        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .page-header {
                align-items: flex-start;
                flex-direction: column;
            }
        }

                .sidebar {
            height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            position: fixed;
            top: 0;
            left: 0;
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background-color: #adb5bd;
            border-radius: 10px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }
    </style>

    @stack('styles')
</head>
<body>

    <aside class="sidebar">

        <h4>
            <i class="bi bi-box-seam"></i>
            {{ $appName }}
        </h4>

        <a href="{{ route('dashboard') }}"
           class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid me-2"></i> Dashboard
        </a>

        {{-- NOTIFIKASI --}}
        <a href="{{ route('notifications.index') }}"
           class="{{ request()->routeIs('notifications.*') ? 'active' : '' }}">
            <i class="bi bi-bell me-2"></i>
            Notifikasi

            @php
                $unreadNotificationCount = auth()->user()
                    ->unreadNotifications()
                    ->count();
            @endphp

            @if($unreadNotificationCount > 0)
                <span class="badge bg-danger rounded-pill float-end">
                    {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                </span>
            @endif
        </a>

        <a href="{{ route('items.index') }}"
           class="{{ request()->routeIs('items.*') ? 'active' : '' }}">
            <i class="bi bi-box-seam me-2"></i> Data Barang
        </a>

        <a href="{{ route('categories.index') }}"
           class="{{ request()->routeIs('categories.*') ? 'active' : '' }}">
            <i class="bi bi-tags me-2"></i> Kategori
        </a>

        <a href="{{ route('units.index') }}"
           class="{{ request()->routeIs('units.*') ? 'active' : '' }}">
            <i class="bi bi-rulers me-2"></i> Satuan
        </a>

        <a href="{{ route('suppliers.index') }}"
           class="{{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
            <i class="bi bi-truck me-2"></i> Supplier
        </a>

        <a href="{{ route('warehouses.index') }}"
           class="{{ request()->routeIs('warehouses.*') ? 'active' : '' }}">
            <i class="bi bi-building me-2"></i> Gudang
        </a>

        <a href="{{ route('warehouse-locations.index') }}"
           class="{{ request()->routeIs('warehouse-locations.*') ? 'active' : '' }}">
            <i class="bi bi-geo-alt me-2"></i> Lokasi Rak
        </a>

        <a href="{{ route('stock-ins.index') }}"
           class="{{ request()->routeIs('stock-ins.*') ? 'active' : '' }}">
            <i class="bi bi-box-arrow-in-down me-2"></i> Barang Masuk
        </a>

        <a href="{{ route('stock-outs.index') }}"
           class="{{ request()->routeIs('stock-outs.*') ? 'active' : '' }}">
            <i class="bi bi-box-arrow-up me-2"></i> Barang Keluar
        </a>

        <a href="{{ route('stocks.index') }}"
           class="{{ request()->routeIs('stocks.*') ? 'active' : '' }}">
            <i class="bi bi-boxes me-2"></i> Stok Barang
        </a>

        <a href="{{ route('stock-opnames.index') }}"
           class="{{ request()->routeIs('stock-opnames.*') ? 'active' : '' }}">
            <i class="bi bi-clipboard-check me-2"></i> Stock Opname
        </a>

        @if(auth()->user()->role?->permissions->contains('slug', 'audit-logs.view'))
            <a href="{{ route('audit-logs.index') }}"
               class="{{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                <i class="bi bi-journal-text me-2"></i> Audit Log
            </a>
        @endif

        @if(auth()->user()->role?->permissions->contains('slug', 'users.view'))
            <a href="{{ route('users.index') }}"
               class="{{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="bi bi-people me-2"></i> Manajemen Pengguna
            </a>
        @endif

        @if(auth()->user()->role?->permissions->contains('slug', 'settings.manage'))
            <a href="{{ route('settings.index') }}"
               class="{{ request()->routeIs('settings.*') ? 'active' : '' }}">
                <i class="bi bi-gear me-2"></i> Pengaturan Sistem
            </a>
        @endif

        @if(auth()->user()->role?->permissions->contains('slug', 'reports.view'))
            <a href="{{ route('reports.index') }}"
            class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <i class="bi bi-clipboard-data me-2"></i> Laporan
            </a>
        @endif

        <hr class="border-light">

        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf

            <button type="submit" class="btn btn-outline-light btn-sm w-100">
                <i class="bi bi-box-arrow-right me-1"></i> Logout
            </button>
        </form>

    </aside>

    <main class="main-content">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    @stack('scripts')

</body>
</html>
