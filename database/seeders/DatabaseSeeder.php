<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Roles & Permissions
        $this->call(RolePermissionSeeder::class);

        // 2. Buat Akun Super Admin Platform Awal jika belum ada
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@socialcare.org'],
            [
                'name' => 'Super Admin SocialCare',
                'password' => Hash::make('Admin123!@#'),
                'email_verified_at' => now(),
            ]
        );

        if (! $superAdmin->hasRole(RoleEnum::SUPER_ADMIN_PLATFORM->value)) {
            $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);
        }

        // 3. Seed Pipeline Data Demo Komprehensif (Multi-Tenant, Program, Transaksi, Bansos, Keuangan)
        $this->call(DemoDataSeeder::class);
    }
}
