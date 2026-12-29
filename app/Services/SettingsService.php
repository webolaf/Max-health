<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Database-driven application settings with a cached key/value map.
 */
class SettingsService
{
    public const CACHE_KEY = 'app_settings_v1';

    /** Default values and the group each key belongs to. */
    public const DEFAULTS = [
        'company' => [
            'company_name' => 'M/s. MAX HEALTH CARE',
            'company_short_name' => 'MAX HEALTH CARE',
            'business_type' => 'Wholesale Medicine Distributors',
            'company_address' => 'Sushamapally, Nimpura, Kharagpur, Paschim Medinipur, West Bengal – 721304',
            'company_mobile_1' => '8918606948',
            'company_mobile_2' => '9474448375',
            'company_email' => 'maxhealthcare.kgp@gmail.com',
            'company_gstin' => '19AKLPM6906G3ZR',
            'company_pan' => 'AKLPM6906G',
            'company_state' => 'West Bengal',
            'company_state_code' => '19',
            'company_country' => 'India',
            'company_logo' => null,
            'company_favicon' => null,
        ],
        'license' => [
            'drug_license_1' => null,
            'drug_license_2' => null,
            'drug_license_expiry' => '2029-11-20',
            'license_reminder_days' => '60',
        ],
        'orders' => [
            'financial_year_start_month' => '4',
            'order_prefix' => 'MHC/ORD',
            'show_prices' => '0',
        ],
        'documents' => [
            'pdf_footer' => 'Thank you for your business.',
            'order_terms' => "Goods are supplied subject to stock availability. Quantities may be modified and are confirmed by Max Health Care before dispatch.\nLicence-only medicines are supplied only against a valid, verified drug licence.\nBatch number, expiry date, HSN and GST are stated on the GST tax invoice issued at dispatch.\nAny shortage, damage or mismatch must be reported within 48 hours of delivery.\nPayment terms: as mutually agreed.",
            'authorised_signature' => null,
            'company_stamp' => null,
        ],
        'support' => [
            'support_phone' => '8918606948',
            'support_whatsapp' => '9474448375',
            'support_email' => 'maxhealthcare.kgp@gmail.com',
            'support_hours' => 'Monday – Saturday, 10:00 AM – 7:00 PM',
        ],
        'system' => [
            'maintenance_mode' => '0',
            'maintenance_message' => 'The ordering portal is under scheduled maintenance. Please try again shortly.',
            'require_admin_2fa' => '1',
            'email_notifications' => '0',
            'admin_notification_email' => 'maxhealthcare.kgp@gmail.com',
        ],
    ];

    protected ?array $values = null;

    public static function defaults(): array
    {
        return array_merge(...array_values(self::DEFAULTS));
    }

    public static function groupOf(string $key): string
    {
        foreach (self::DEFAULTS as $group => $keys) {
            if (array_key_exists($key, $keys)) {
                return $group;
            }
        }

        return 'general';
    }

    public function all(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        $stored = [];
        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::pluck('value', 'key')->all());
        } catch (\Throwable) {
            // Database not migrated yet (e.g. during installation).
            if (Schema::hasTable('settings')) {
                $stored = Setting::pluck('value', 'key')->all();
            }
        }

        return $this->values = array_merge(self::defaults(), $stored);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    public function bool(string $key): bool
    {
        return filter_var($this->get($key, '0'), FILTER_VALIDATE_BOOLEAN);
    }

    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => self::groupOf($key)]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->values = null;
    }

    /** Absolute filesystem path of the company logo for PDFs. */
    public function logoPath(): string
    {
        $logo = $this->get('company_logo');
        if ($logo && Storage::disk('public')->exists($logo)) {
            return Storage::disk('public')->path($logo);
        }

        return public_path('images/logo.jpg');
    }

    public function logoUrl(): string
    {
        $logo = $this->get('company_logo');

        return $logo ? asset('storage/'.$logo) : asset('images/logo.jpg');
    }

    public function faviconUrl(): string
    {
        $icon = $this->get('company_favicon');

        return $icon ? asset('storage/'.$icon) : asset('images/favicon.png');
    }

    public function privateImagePath(string $key): ?string
    {
        $path = $this->get($key);

        return $path && is_file(storage_path('app/private/'.$path)) ? storage_path('app/private/'.$path) : null;
    }

    public function mobiles(): string
    {
        return collect([$this->get('company_mobile_1'), $this->get('company_mobile_2')])->filter()->implode(' / ');
    }
}
