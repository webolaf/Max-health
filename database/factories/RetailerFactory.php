<?php

namespace Database\Factories;

use App\Models\Retailer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Retailer> */
class RetailerFactory extends Factory
{
    public function definition(): array
    {
        static $n = 0;
        $n++;

        return [
            'user_id' => User::factory(),
            'retailer_code' => sprintf('MHC-RET-%04d', $n + random_int(1000, 8999)),
            'store_name' => fake()->company().' Medical',
            'owner_name' => fake()->name(),
            'mobile' => '9'.fake()->numerify('#########'),
            'drug_license_1' => 'DL-'.fake()->numerify('#####'),
            'drug_license_expiry' => now()->addYear()->toDateString(),
            'license_verified' => true,
            'license_verified_at' => now(),
            'address' => fake()->streetAddress(),
            'city' => 'Kharagpur',
            'district' => 'Paschim Medinipur',
            'state' => 'West Bengal',
            'pincode' => '721301',
        ];
    }

    public function unlicensed(): static
    {
        return $this->state(fn () => ['license_verified' => false]);
    }

    public function expiredLicense(): static
    {
        return $this->state(fn () => ['drug_license_expiry' => now()->subDay()->toDateString()]);
    }
}
