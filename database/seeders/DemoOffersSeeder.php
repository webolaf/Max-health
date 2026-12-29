<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductScheme;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * OPTIONAL demo schemes (offers) and dashboard banners (local evaluation only):
 *   php artisan db:seed --class=DemoOffersSeeder
 * Run DemoDataSeeder first (it also calls this). Safe to re-run: records are matched by title
 * and created only once. Dates are relative to the day the seeder runs.
 */
class DemoOffersSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoOffersSeeder cannot run in production.');

            return;
        }

        $today = now()->startOfDay();

        // [title, product SKU or null, company code or null, order qty, free qty, description, starts in days, ends in days (null = open-ended)]
        $schemes = [
            ['Winter Fever Care', 'DEMO-001', null, 10, 1, 'Order 10 boxes of Paracetamol 500, get 1 box free.', -10, 40],
            ['Cough & Cold Season', 'DEMO-002', null, 12, 2, 'Seasonal scheme on Cough Relief Syrup.', -5, 45],
            ['Allergy Season Offer', 'DEMO-003', null, 20, 2, null, -7, 30],
            ['ORS Bonanza', 'DEMO-005', null, 50, 10, 'Stock up on ORS sachets for the season.', -20, null],
            ['Acidity Care', 'DEMO-006', null, 10, 1, null, -3, 60],
            ['Pain Relief Week', 'DEMO-017', null, 20, 3, 'Short-term offer: ends soon.', -4, 6],
            ['Multivitamin Winter Pack', 'DEMO-023', null, 6, 1, null, -2, 15],
            ['Sanitizer Saver', 'DEMO-032', null, 12, 1, 'Applies to Hand Sanitizer 500 ml.', 0, 25],
            ['ITC Personal Care Scheme', null, 'ITC', 24, 2, 'On every ITC product (product-specific schemes take priority).', -15, 31],
            ['Wings Skin Care Scheme', null, 'WINGS', 10, 1, 'On every Wings Pharma product.', -1, 20],
            // Expired: hidden from retailers automatically, still visible to the admin.
            ['Antibiotic Festive Offer', 'DEMO-016', null, 10, 1, 'Expired demo scheme.', -40, -5],
            // Upcoming: becomes visible to retailers on its start date.
            ['Protein Powder Launch Offer', 'DEMO-038', null, 6, 1, 'Starts next week.', 7, 37],
        ];

        $created = 0;
        foreach ($schemes as [$title, $sku, $code, $min, $free, $desc, $start, $end]) {
            if (ProductScheme::where('title', $title)->exists()) {
                continue;
            }
            $product = $sku ? Product::where('sku', $sku)->first() : null;
            $company = $code ? Company::where('code', $code)->first() : $product?->company;
            if (($sku && ! $product) || ! $company) {
                continue;
            }
            ProductScheme::create([
                'title' => $title,
                'product_id' => $product?->id,
                'company_id' => $company->id,
                'min_order_qty' => $min,
                'free_qty' => $free,
                'description' => $desc,
                'starts_at' => $today->copy()->addDays($start),
                'ends_at' => $end === null ? null : $today->copy()->addDays($end),
                'is_active' => true,
            ]);
            $created++;
        }

        // [title, image base name, description, link type, link target (SKU / company code), display order, ends in days, scheme]
        // A banner tied to a scheme takes that scheme's start and end dates, so it is shown only while the offer runs.
        $banners = [
            ['Winter Care Offers', 'banner-winter', 'Free strips on fever, cough & allergy medicines', 'offers', null, 1, 40, null],
            ['ORS: Order 50, Get 10 Free', 'banner-ors', 'Stock up for the season', 'product', 'DEMO-005', 2, null, 'ORS Bonanza'],
            ['ITC Personal Care Scheme', 'banner-itc', '24 + 2 free on the full ITC range', 'company', 'ITC', 3, 31, 'ITC Personal Care Scheme'],
            ['Pain Relief Week: 20 + 3', 'banner-pain', 'Ibuprofen 400 tablets. Offer ends soon', 'product', 'DEMO-017', 4, null, 'Pain Relief Week'],
            ['Allergy Season: 20 + 2', 'banner-allergy', 'Extra strips free on Cetirizine 10', 'product', 'DEMO-003', 5, null, 'Allergy Season Offer'],
            ['Cough & Cold Season', 'banner-cough', '12 + 2 free on Cough Relief Syrup', 'product', 'DEMO-002', 6, null, 'Cough & Cold Season'],
            ['Acidity Care: 10 + 1', 'banner-acidity', 'Free strip on Pantoprazole 40 tablets', 'product', 'DEMO-006', 7, null, 'Acidity Care'],
            ['Wings Skin Care Scheme', 'banner-wings', '10 + 1 free on every Wings Pharma product', 'company', 'WINGS', 8, null, 'Wings Skin Care Scheme'],
            ['Sanitizer Saver: 12 + 1', 'banner-sanitizer', 'Hand Sanitizer 500 ml, one free with every 12', 'product', 'DEMO-032', 9, null, 'Sanitizer Saver'],
            // Scheduled: appears on the dashboard from the launch offer's start date.
            ['Protein Powder Launch', 'banner-protein', '6 + 1 introductory offer on Chocolate 500 g', 'product', 'DEMO-038', 10, null, 'Protein Powder Launch Offer'],
        ];

        $bannerCount = 0;
        foreach ($banners as [$title, $image, $desc, $type, $target, $order, $end, $schemeTitle]) {
            if (Banner::where('title', $title)->exists()) {
                continue;
            }
            $linkId = match ($type) {
                'product' => Product::where('sku', $target)->value('id'),
                'company' => Company::where('code', $target)->value('id'),
                default => null,
            };
            $desktop = $this->copyImage("$image.webp");
            if (! $desktop || ($type !== 'offers' && ! $linkId)) {
                continue;
            }
            $scheme = $schemeTitle ? ProductScheme::where('title', $schemeTitle)->first() : null;
            $banner = new Banner([
                'title' => $title, 'description' => $desc, 'link_type' => $type, 'link_id' => $linkId, 'display_order' => $order,
                'starts_at' => $scheme?->starts_at && $scheme->starts_at->isFuture() ? $scheme->starts_at : $today,
                'ends_at' => $scheme ? $scheme->ends_at : ($end === null ? null : $today->copy()->addDays($end)),
            ]);
            $banner->forceFill(['desktop_image' => $desktop, 'mobile_image' => $this->copyImage("$image-mobile.webp"), 'is_active' => true])->save();
            $bannerCount++;
        }

        $this->command?->info("Demo offers: {$created} schemes and {$bannerCount} banners created.");
    }

    /** Copies a bundled image from database/seeders/demo-images to the public disk; returns its path. */
    protected function copyImage(string $file): ?string
    {
        $source = __DIR__.'/demo-images/'.$file;
        if (! is_file($source)) {
            return null;
        }
        $path = 'banners/'.Str::random(40).'.webp';

        return Storage::disk('public')->put($path, file_get_contents($source)) ? $path : null;
    }
}
