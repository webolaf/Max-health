<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public const CATEGORIES = [
        'Tablets' => 'bi-capsule-pill', 'Capsules' => 'bi-capsule', 'Dry Syrup' => 'bi-cup', 'Syrup' => 'bi-cup-straw',
        'Injectable' => 'bi-eyedropper', 'Lotion' => 'bi-droplet-half', 'Shampoo' => 'bi-droplet', 'Ointment' => 'bi-bandaid',
        'Gel' => 'bi-moisture', 'Cream' => 'bi-palette2', 'Soap' => 'bi-bucket', 'Oil' => 'bi-droplet-fill',
        'Sanitizer' => 'bi-hand-index-thumb', 'Body Spray' => 'bi-wind', 'Oral Solution' => 'bi-cup-hot', 'Toothpaste' => 'bi-brush',
        'Suspension' => 'bi-funnel', 'Nasal Spray' => 'bi-wind', 'Face Wash / Sunscreen' => 'bi-sun', 'Floor Cleaner' => 'bi-house',
        'Hand Wash' => 'bi-hand-thumbs-up', 'Toothbrush' => 'bi-brush-fill', 'ORS Powder' => 'bi-box2', 'ORS Liquid' => 'bi-cup-straw',
        'Vaccine' => 'bi-shield-plus', 'Powder' => 'bi-box', 'Lozenges' => 'bi-circle-square', 'Energy Drinks' => 'bi-lightning-charge',
        'Protein Powder' => 'bi-basket', 'Contraceptive Pill' => 'bi-heart-pulse',
    ];

    public function run(): void
    {
        $order = 1;
        foreach (self::CATEGORIES as $name => $icon) {
            $slug = Str::slug($name);
            $category = Category::withTrashed()->firstOrNew(['slug' => $slug]);
            if (! $category->exists) {
                $category->fill(['name' => $name, 'slug' => $slug, 'icon' => $icon, 'display_order' => $order]);
                $category->is_active = true;
                $category->save();
            }
            $order++;
        }
    }
}
