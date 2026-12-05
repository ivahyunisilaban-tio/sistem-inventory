<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'app_name',
                'value' => 'Sistem Inventory',
                'group' => 'general',
            ],
            [
                'key' => 'app_description',
                'value' => 'Aplikasi Manajemen Persediaan Barang',
                'group' => 'general',
            ],
            [
                'key' => 'company_name',
                'value' => 'Nama Perusahaan',
                'group' => 'company',
            ],
            [
                'key' => 'company_email',
                'value' => 'admin@inventory.test',
                'group' => 'company',
            ],
            [
                'key' => 'company_phone',
                'value' => '',
                'group' => 'company',
            ],
            [
                'key' => 'company_address',
                'value' => '',
                'group' => 'company',
            ],
            [
                'key' => 'company_website',
                'value' => '',
                'group' => 'company',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::firstOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'group' => $setting['group'],
                ]
            );
        }
    }
}
