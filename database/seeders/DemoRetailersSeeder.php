<?php

namespace Database\Seeders;

use App\Models\Retailer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * OPTIONAL extra demo retailers (local evaluation only):
 *   php artisan db:seed --class=DemoRetailersSeeder
 * Each account gets a random temporary password, printed once, which must be changed at first login.
 * Phone numbers, GSTINs and licence numbers are deliberately fake ("DEMO"). Safe to re-run:
 * existing usernames are skipped.
 */
class DemoRetailersSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoRetailersSeeder cannot run in production.');

            return;
        }

        $adminId = User::admins()->value('id');

        // [username, store, owner, city, district, pincode, address, licence state, account active]
        // licence state: valid | expiring | expired | unverified
        $retailers = [
            ['sharma.medical', 'Sharma Medical Hall', 'Rajesh Sharma', 'Midnapore', 'Paschim Medinipur', '721101', 'Collectorate More', 'valid', true],
            ['maa.tara.pharmacy', 'Maa Tara Pharmacy', 'Subrata Das', 'Kharagpur', 'Paschim Medinipur', '721305', 'Inda Bazar', 'valid', true],
            ['new.life.medicos', 'New Life Medicos', 'Ananya Ghosh', 'Tamluk', 'Purba Medinipur', '721636', 'Hospital Road', 'valid', true],
            ['sen.drug.house', 'Sen Drug House', 'Partha Sen', 'Haldia', 'Purba Medinipur', '721602', 'Durgachak Market', 'valid', true],
            ['janata.medical', 'Janata Medical Store', 'Mohammed Rafiq', 'Bankura', 'Bankura', '722101', 'Machantala', 'valid', true],
            ['lifeline.pharma', 'Lifeline Pharma', 'Priya Mahato', 'Jhargram', 'Jhargram', '721507', 'Raghunathpur', 'valid', true],
            ['annapurna.medical', 'Annapurna Medical', 'Gopal Mondal', 'Contai', 'Purba Medinipur', '721401', 'Station Road', 'expiring', true],
            ['bose.pharmacy', 'Bose Pharmacy', 'Debashis Bose', 'Purulia', 'Purulia', '723101', 'Ranchi Road', 'expired', true],
            ['sri.krishna.medicals', 'Sri Krishna Medicals', 'Kavita Agarwal', 'Ghatal', 'Paschim Medinipur', '721212', 'Kushpata', 'unverified', true],
            ['city.corner', 'City Corner Chemist', 'Sanjay Roy', 'Digha', 'Purba Medinipur', '721428', 'New Digha Main Road', 'valid', false],
        ];

        $credentials = [];
        foreach ($retailers as $i => [$username, $store, $owner, $city, $district, $pin, $address, $licence, $active]) {
            if (User::withTrashed()->where('username', $username)->exists()) {
                continue;
            }
            $n = $i + 2; // DEMO-DL-001 / 9800000000 belong to the original demo retailer
            $expiry = match ($licence) {
                'expiring' => now()->addDays(14),
                'expired' => now()->subDays(20),
                default => now()->addMonths(6 + $i * 2),
            };
            $password = 'Demo@'.Str::password(10, symbols: false);

            DB::transaction(function () use ($username, $store, $owner, $city, $district, $pin, $address, $licence, $active, $n, $expiry, $password, $adminId) {
                $user = new User(['name' => $owner, 'username' => $username]);
                $user->forceFill([
                    'password' => Hash::make($password), 'role' => User::ROLE_RETAILER,
                    'is_active' => $active, 'must_change_password' => true,
                ])->save();

                $retailer = new Retailer([
                    'store_name' => $store, 'owner_name' => $owner,
                    'mobile' => sprintf('98000000%02d', $n),
                    'gst_number' => sprintf('19DEMOA%04dA1Z%d', $n, $n % 10),
                    'drug_license_1' => sprintf('DEMO-DL-%03d', $n),
                    'drug_license_expiry' => $expiry->toDateString(),
                    'address' => $address, 'city' => $city, 'district' => $district, 'state' => 'West Bengal', 'pincode' => $pin,
                    'admin_remarks' => match (true) {
                        ! $active => 'Account paused at the retailer\'s request (demo).',
                        $licence === 'unverified' => 'Awaiting licence document for verification (demo).',
                        $licence === 'expired' => 'Licence renewal pending (demo).',
                        default => null,
                    },
                ]);
                $retailer->user_id = $user->id;
                $last = Retailer::withTrashed()->lockForUpdate()->orderByDesc('id')->value('retailer_code');
                $retailer->retailer_code = sprintf('MHC-RET-%04d', ($last ? (int) substr($last, strrpos($last, '-') + 1) : 0) + 1);
                if ($licence !== 'unverified') {
                    $retailer->forceFill(['license_verified' => true, 'license_verified_at' => now()->subDays(30), 'license_verified_by' => $adminId]);
                }
                $retailer->save();
            });

            $credentials[] = [$username, $password, $store, $active ? ucfirst($licence).' licence' : 'Account inactive'];
        }

        if ($credentials && $this->command) {
            $this->command->warn('Demo retailers created. Temporary passwords are shown only now (change required at first login):');
            $this->command->table(['Username', 'Temporary password', 'Store', 'Status'], $credentials);
        } else {
            $this->command?->info('Demo retailers: none created (already present).');
        }
    }
}
