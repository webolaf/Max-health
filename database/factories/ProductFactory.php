<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word()).' '.fake()->randomElement(['250', '500', '650']).' Tablet';

        return [
            'sku' => strtoupper(Str::random(10)),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'company_id' => Company::factory(),
            'category_id' => Category::factory(),
            'generic_name' => 'Generic '.fake()->word(),
            'strength' => '500 mg',
            'pack_size' => '10 x 10',
            'order_unit' => 'box',
            'min_order_qty' => 1,
            'max_order_qty' => 100,
            'availability' => 'in_stock',
            'is_active' => true,
            'requires_drug_license' => true,
        ];
    }
}
