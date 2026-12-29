<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SettingsService::DEFAULTS as $group => $values) {
            foreach ($values as $key => $value) {
                // Never overwrite values already edited by the Super Admin.
                Setting::firstOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
            }
        }
        app(SettingsService::class)->flush();
    }
}
