<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeds reference data only. No user accounts or passwords are created here:
     * create the first Super Admin with `php artisan app:create-super-admin`.
     */
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            CompanySeeder::class,
            CategorySeeder::class,
        ]);
    }
}
