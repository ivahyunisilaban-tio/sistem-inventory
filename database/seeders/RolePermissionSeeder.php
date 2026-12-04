<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Mengelola seluruh sistem inventory',
            ],
            [
                'name' => 'Staf Gudang',
                'slug' => 'staf-gudang',
                'description' => 'Mengelola operasional gudang',
            ],
            [
                'name' => 'Pimpinan',
                'slug' => 'pimpinan',
                'description' => 'Melihat informasi dan laporan inventory',
            ],
        ];

        foreach ($roles as $data) {
            Role::updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
        }

        $permissions = [
            ['name' => 'Lihat Dashboard', 'slug' => 'dashboard.view', 'module' => 'dashboard'],
            ['name' => 'Lihat Pengguna', 'slug' => 'users.view', 'module' => 'users'],
            ['name' => 'Kelola Pengguna', 'slug' => 'users.manage', 'module' => 'users'],
            ['name' => 'Lihat Barang', 'slug' => 'items.view', 'module' => 'items'],
            ['name' => 'Tambah Barang', 'slug' => 'items.create', 'module' => 'items'],
            ['name' => 'Ubah Barang', 'slug' => 'items.update', 'module' => 'items'],
            ['name' => 'Hapus Barang', 'slug' => 'items.delete', 'module' => 'items'],
            ['name' => 'Kelola Kategori', 'slug' => 'categories.manage', 'module' => 'categories'],
            ['name' => 'Kelola Satuan', 'slug' => 'units.manage', 'module' => 'units'],
            ['name' => 'Kelola Supplier', 'slug' => 'suppliers.manage', 'module' => 'suppliers'],
            ['name' => 'Kelola Lokasi', 'slug' => 'warehouses.manage', 'module' => 'warehouses'],
            ['name' => 'Barang Masuk', 'slug' => 'stock-in.manage', 'module' => 'transactions'],
            ['name' => 'Barang Keluar', 'slug' => 'stock-out.manage', 'module' => 'transactions'],
            ['name' => 'Lihat Stok', 'slug' => 'stocks.view', 'module' => 'stocks'],
            ['name' => 'Stock Opname', 'slug' => 'stock-opname.manage', 'module' => 'stock-opname'],
            ['name' => 'Persetujuan Penyesuaian', 'slug' => 'adjustments.approve', 'module' => 'adjustments'],
            ['name' => 'Lihat Laporan', 'slug' => 'reports.view', 'module' => 'reports'],
            ['name' => 'Ekspor Laporan', 'slug' => 'reports.export', 'module' => 'reports'],
            ['name' => 'Lihat Audit Log', 'slug' => 'audit-logs.view', 'module' => 'audit-logs'],
            ['name' => 'Pengaturan Sistem', 'slug' => 'settings.manage', 'module' => 'settings'],
        ];

        foreach ($permissions as $data) {
            Permission::updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
        }

        $admin = Role::where('slug', 'admin')->firstOrFail();
        $staf = Role::where('slug', 'staf-gudang')->firstOrFail();
        $pimpinan = Role::where('slug', 'pimpinan')->firstOrFail();

        // Admin mendapatkan seluruh permission.
        $admin->permissions()->sync(
            Permission::pluck('id')->all()
        );

        // Hak akses Staf Gudang.
        $stafPermissions = [
            'dashboard.view',
            'items.view',
            'stock-in.manage',
            'stock-out.manage',
            'stocks.view',
            'stock-opname.manage',
        ];

        $staf->permissions()->sync(
            Permission::whereIn('slug', $stafPermissions)
                ->pluck('id')
                ->all()
        );

        // Hak akses Pimpinan.
        $pimpinanPermissions = [
            'dashboard.view',
            'items.view',
            'stocks.view',
            'reports.view',
            'reports.export',
            'audit-logs.view',
        ];

        $pimpinan->permissions()->sync(
            Permission::whereIn('slug', $pimpinanPermissions)
                ->pluck('id')
                ->all()
        );
    }
}
