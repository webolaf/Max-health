<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word()).' '.Str::random(4);

        return ['name' => $name, 'slug' => Str::slug($name), 'icon' => 'bi-capsule', 'display_order' => 0, 'is_active' => true];
    }
}
