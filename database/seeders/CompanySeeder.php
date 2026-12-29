<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CompanySeeder extends Seeder
{
    public const COMPANIES = [
        ['Mendine Life Care Products Pvt. Ltd.', 'MENDINE'],
        ['Steranco Health Care Pvt. Ltd.', 'STERANCO'],
        ['Torrent Pharmaceuticals Limited (OTC)', 'TORRENT'],
        ['ITC Limited', 'ITC'],
        ['Warren Remedies', 'WARREN'],
        ['Dr. Reddy (OTC)', 'DRREDDY'],
        ['Wings Pharma', 'WINGS'],
        ['Anakem Laboratories', 'ANAKEM'],
        ['P&G Health', 'PGHEALTH'],
        ['Ben Remedies Pvt. Ltd.', 'BEN'],
        ['Eskag Pharma Private Limited (OTC)', 'ESKAG'],
        ['Hetero Health Care', 'HETERO'],
    ];

    public function run(): void
    {
        foreach (self::COMPANIES as $i => [$name, $code]) {
            $company = Company::withTrashed()->firstOrNew(['code' => $code]);
            if (! $company->exists) {
                $company->fill(['name' => $name, 'code' => $code, 'slug' => Str::slug($name), 'display_order' => $i + 1]);
                $company->is_active = true;
                $company->save();
            }
        }
    }
}
