<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Company> */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company().' Pharma';

        return ['name' => $name, 'code' => strtoupper(Str::random(8)), 'slug' => Str::slug($name).'-'.Str::random(4), 'display_order' => 0, 'is_active' => true];
    }
}
