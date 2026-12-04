<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        User::updateOrCreate(
            ['email' => 'admin@inventory.test'],
            [
                'name' => 'Administrator',
                'username' => 'admin',
                'password' => Hash::make('Admin12345!'),
                'role_id' => $adminRole->id,
            ]
        );
    }
}
