<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\Retailer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * OPTIONAL sample catalogue for local evaluation only:
 *   php artisan db:seed --class=DemoDataSeeder
 * Refuses to run in production. The demo retailer password is random and printed once.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoDataSeeder cannot run in production.');

            return;
        }

        $products = [
            ['MENDINE', 'Tablets', 'Paracetamol 500 Tablet', 'Paracetamol IP', '500 mg', '10 x 10', 'box', true, '200.00', '160.00', '5', '30049063'],
            ['MENDINE', 'Syrup', 'Cough Relief Syrup', 'Dextromethorphan + Chlorpheniramine', '100 ml', '1 bottle', 'bottle', true, '110.00', '88.00', '5', '30049099'],
            ['STERANCO', 'Tablets', 'Cetirizine 10 Tablet', 'Cetirizine Hydrochloride IP', '10 mg', '10 x 10', 'strip', true, '20.00', '16.00', '5', '30049099'],
            ['STERANCO', 'Capsules', 'Omeprazole 20 Capsule', 'Omeprazole IP', '20 mg', '10 x 10', 'strip', true, '60.00', '48.00', '5', '30049099'],
            ['TORRENT', 'ORS Powder', 'Electral-type ORS Powder', 'Oral Rehydration Salts IP', '21.8 g', '1 sachet', 'sachet', false, '22.00', '18.00', '5', '30049099'],
            ['TORRENT', 'Tablets', 'Pantoprazole 40 Tablet', 'Pantoprazole IP', '40 mg', '10 x 15', 'strip', true, '150.00', '120.00', '5', '30049099'],
            ['ITC', 'Hand Wash', 'Antiseptic Hand Wash', null, null, '200 ml', 'bottle', false, '99.00', '80.00', '18', '34013090'],
            ['ITC', 'Soap', 'Germ Protection Soap', null, null, '4 x 75 g', 'packet', false, '160.00', '130.00', '5', '34011190'],
            ['WARREN', 'Ointment', 'Antifungal Ointment', 'Clotrimazole IP', '1% w/w', '15 g', 'tube', true, '75.00', '60.00', '5', '30049099'],
            ['DRREDDY', 'Gel', 'Pain Relief Gel', 'Diclofenac Diethylamine', '1.16% w/w', '30 g', 'tube', false, '140.00', '112.00', '5', '30049099'],
            ['WINGS', 'Cream', 'Moisturising Cream', null, null, '50 g', 'tube', false, '120.00', '96.00', '18', '33049990'],
            ['ANAKEM', 'Injectable', 'Ondansetron Injection', 'Ondansetron IP', '2 mg/ml', '2 ml', 'vial', true, '25.00', '18.00', '5', '30049099'],
            ['PGHEALTH', 'Lozenges', 'Throat Lozenges', 'Amylmetacresol + Dichlorobenzyl alcohol', null, '8 lozenges', 'packet', false, '40.00', '32.00', '5', '30049099'],
            ['BEN', 'Suspension', 'Antacid Suspension', 'Magaldrate + Simethicone', null, '170 ml', 'bottle', true, '300.00', '250.00', '5', '30049099'],
            ['ESKAG', 'Toothpaste', 'Herbal Toothpaste', null, null, '100 g', 'tube', false, '95.00', '78.00', '5', '33061020'],
            ['HETERO', 'Tablets', 'Azithromycin 500 Tablet', 'Azithromycin IP', '500 mg', '10 x 3', 'strip', true, '120.00', '96.00', '5', '30042019'],
            ['MENDINE', 'Tablets', 'Ibuprofen 400 Tablet', 'Ibuprofen IP', '400 mg', '10 x 10', 'strip', true, '35.00', '28.00', '5', '30049099'],
            ['STERANCO', 'Tablets', 'Metformin 500 Tablet', 'Metformin Hydrochloride IP', '500 mg', '10 x 10', 'strip', true, '30.00', '24.00', '5', '30049099'],
            ['TORRENT', 'Tablets', 'Amlodipine 5 Tablet', 'Amlodipine Besylate IP', '5 mg', '10 x 15', 'strip', true, '45.00', '36.00', '5', '30049099'],
            ['HETERO', 'Capsules', 'Amoxicillin 500 Capsule', 'Amoxicillin IP', '500 mg', '10 x 10', 'strip', true, '90.00', '72.00', '5', '30041090'],
            ['WARREN', 'Capsules', 'Vitamin B-Complex Capsule', 'Vitamin B-Complex with Zinc', null, '10 x 10', 'strip', false, '40.00', '32.00', '5', '30045090'],
            ['BEN', 'Dry Syrup', 'Cefixime Dry Syrup', 'Cefixime IP', '50 mg/5 ml', '30 ml', 'bottle', true, '95.00', '76.00', '5', '30042019'],
            ['MENDINE', 'Syrup', 'Multivitamin Syrup', 'Multivitamin + Multimineral', null, '200 ml', 'bottle', false, '150.00', '120.00', '5', '30045090'],
            ['WINGS', 'Suspension', 'Paracetamol Paediatric Suspension', 'Paracetamol IP', '250 mg/5 ml', '60 ml', 'bottle', true, '55.00', '44.00', '5', '30049063'],
            ['TORRENT', 'Oral Solution', 'Lactulose Oral Solution', 'Lactulose USP', '10 g/15 ml', '200 ml', 'bottle', true, '260.00', '208.00', '5', '30049099'],
            ['TORRENT', 'ORS Liquid', 'ORS Ready-to-Drink Apple', 'Oral Rehydration Salts', null, '200 ml', 'bottle', false, '40.00', '32.00', '5', '30049099'],
            ['DRREDDY', 'Nasal Spray', 'Saline Nasal Spray', 'Sodium Chloride', '0.65% w/v', '20 ml', 'bottle', false, '110.00', '88.00', '5', '30049099'],
            ['ANAKEM', 'Injectable', 'Pantoprazole 40 Injection', 'Pantoprazole Sodium', '40 mg', '1 vial', 'vial', true, '60.00', '45.00', '5', '30049099'],
            ['WARREN', 'Cream', 'Antiseptic Cream', 'Cetrimide IP', '0.5% w/w', '30 g', 'tube', false, '70.00', '56.00', '5', '30049099'],
            ['WINGS', 'Lotion', 'Calamine Lotion', 'Calamine IP', null, '100 ml', 'bottle', false, '95.00', '76.00', '5', '30049099'],
            ['ESKAG', 'Gel', 'Mouth Ulcer Gel', 'Choline Salicylate + Benzalkonium Chloride', null, '10 g', 'tube', false, '85.00', '68.00', '5', '30049099'],
            ['ITC', 'Sanitizer', 'Hand Sanitizer', 'Ethyl Alcohol', '70% v/v', '500 ml', 'bottle', false, '250.00', '200.00', '18', '38089400'],
            ['ITC', 'Shampoo', 'Anti-Dandruff Shampoo', null, null, '180 ml', 'bottle', false, '199.00', '160.00', '5', '33051090'],
            ['ITC', 'Face Wash / Sunscreen', 'Sunscreen SPF 50', null, 'SPF 50', '50 g', 'tube', false, '399.00', '320.00', '18', '33049990'],
            ['PGHEALTH', 'Body Spray', 'Deodorant Body Spray', null, null, '150 ml', 'bottle', false, '225.00', '180.00', '18', '33073000'],
            ['MENDINE', 'Oil', 'Pain Relief Oil', 'Wintergreen + Eucalyptus Oil', null, '60 ml', 'bottle', false, '120.00', '96.00', '5', '30049099'],
            ['WINGS', 'Powder', 'Prickly Heat Powder', null, null, '150 g', 'piece', false, '140.00', '112.00', '5', '33049110'],
            ['HETERO', 'Protein Powder', 'Protein Powder Chocolate', 'Whey Protein Blend', null, '500 g', 'piece', false, '899.00', '720.00', '18', '21061000'],
            ['ESKAG', 'Toothbrush', 'Soft Toothbrush', null, null, '1 piece', 'piece', false, '40.00', '32.00', '5', '96032100'],
            ['BEN', 'Energy Drinks', 'Glucose Energy Drink Powder', 'Dextrose + Vitamin C', null, '500 g', 'box', false, '180.00', '144.00', '18', '17023010'],
            ['ITC', 'Floor Cleaner', 'Floor Cleaner Disinfectant', null, null, '1 litre', 'bottle', false, '210.00', '170.00', '18', '38089400'],
        ];

        // Columns: company code, category, name, generic, strength, pack, unit, licence required, MRP, wholesale rate, GST %, HSN code
        foreach ($products as $i => [$code, $cat, $name, $generic, $strength, $pack, $unit, $licence, $mrp, $rate, $gst, $hsn]) {
            $company = Company::where('code', $code)->first();
            $category = Category::where('name', $cat)->first();
            if (! $company || ! $category) {
                continue;
            }
            $sku = 'DEMO-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
            if ($existing = Product::withTrashed()->where('sku', $sku)->first()) {
                // Back-fill prices/GST/HSN/image on demo products seeded before they existed; never overwrite admin-entered values.
                $existing->fill([
                    'mrp' => $existing->mrp ?? $mrp,
                    'wholesale_rate' => $existing->wholesale_rate ?? $rate,
                    'gst_rate' => $existing->gst_rate ?? $gst,
                    'hsn_code' => $existing->hsn_code ?: $hsn,
                ]);
                if (! $existing->image) {
                    $this->attachDemoImage($existing);
                }
                if ($existing->isDirty()) {
                    $existing->save();
                }

                continue;
            }
            $p = new Product([
                'sku' => $sku, 'name' => $name, 'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
                'company_id' => $company->id, 'category_id' => $category->id, 'generic_name' => $generic, 'strength' => $strength,
                'pack_size' => $pack, 'order_unit' => $unit, 'min_order_qty' => 1, 'max_order_qty' => 100,
                'is_featured' => $i % 4 === 0, 'is_new_arrival' => $i % 5 === 0, 'requires_drug_license' => $licence, 'display_order' => $i,
                'mrp' => $mrp, 'wholesale_rate' => $rate, 'gst_rate' => $gst, 'hsn_code' => $hsn,
            ]);
            $p->is_active = true;
            $p->availability = $i === 7 ? 'out_of_stock' : ($i === 12 ? 'coming_soon' : 'in_stock');
            $this->attachDemoImage($p);
            $p->save();
        }

        if (! User::where('username', 'demo.retailer')->exists()) {
            $password = 'Demo@'.Str::password(10, symbols: false);
            $user = new User(['name' => 'Demo Owner', 'username' => 'demo.retailer']);
            $user->forceFill(['password' => Hash::make($password), 'role' => User::ROLE_RETAILER, 'is_active' => true, 'must_change_password' => true])->save();
            $r = new Retailer([
                'store_name' => 'Demo Medical Store', 'owner_name' => 'Demo Owner', 'mobile' => '9800000000',
                'drug_license_1' => 'DEMO-DL-001', 'drug_license_expiry' => now()->addYear()->toDateString(),
                'address' => 'Station Road', 'city' => 'Kharagpur', 'district' => 'Paschim Medinipur', 'state' => 'West Bengal', 'pincode' => '721301',
            ]);
            $r->user_id = $user->id;
            $r->retailer_code = sprintf('MHC-RET-%04d', (Retailer::withTrashed()->count() + 1));
            $r->forceFill(['license_verified' => true, 'license_verified_at' => now()]);
            $r->save();
            $this->command?->warn("Demo retailer created → username: demo.retailer  temporary password: {$password}");
        }

        $this->command?->info('Demo catalogue seeded.');

        $this->call([DemoRetailersSeeder::class, DemoOffersSeeder::class, DemoOrdersSeeder::class, DemoStockHistorySeeder::class, DemoNotificationsSeeder::class]);
    }

    /** Copies the bundled illustration (database/seeders/demo-images/<sku>.webp) to the public disk. Does not save. */
    protected function attachDemoImage(Product $product): void
    {
        $source = __DIR__.'/demo-images/'.strtolower($product->sku).'.webp';
        if (! is_file($source)) {
            return;
        }
        $path = 'products/'.Str::random(40).'.webp';
        if (Storage::disk('public')->put($path, file_get_contents($source))) {
            $product->image = $path;
        }
    }
}
