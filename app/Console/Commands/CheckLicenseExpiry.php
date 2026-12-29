<?php

namespace App\Console\Commands;

use App\Models\Retailer;
use App\Models\User;
use App\Notifications\LicenseExpiryNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/**
 * Daily: alert administrators about retailer and company drug licences that are
 * expired or within the reminder window. Each licence is alerted at most once per day.
 */
class CheckLicenseExpiry extends Command
{
    protected $signature = 'app:check-license-expiry';

    protected $description = 'Send drug licence expiry alerts to administrators';

    public function handle(): int
    {
        $days = (int) setting('license_reminder_days', 60);
        $admins = User::admins()->get();
        if ($admins->isEmpty()) {
            return self::SUCCESS;
        }
        $sent = 0;

        $retailers = Retailer::whereHas('user', fn ($q) => $q->where('is_active', true))
            ->whereNotNull('drug_license_expiry')
            ->where('drug_license_expiry', '<=', now()->addDays($days)->toDateString())
            ->where('drug_license_expiry', '>=', now()->subDays(30)->toDateString())
            ->get();

        foreach ($retailers as $r) {
            $left = (int) now()->startOfDay()->diffInDays($r->drug_license_expiry, false);
            if ($this->alreadySentToday("Retailer {$r->retailer_code}")) {
                continue;
            }
            Notification::send($admins, new LicenseExpiryNotification(
                "Retailer {$r->retailer_code} ({$r->store_name})", fmt_date($r->drug_license_expiry), $left,
                route('admin.retailers.show', $r, false)
            ));
            $sent++;
        }

        $companyExpiry = setting('drug_license_expiry');
        if ($companyExpiry) {
            $date = Carbon::parse($companyExpiry);
            $left = (int) now()->startOfDay()->diffInDays($date, false);
            if ($left <= $days && ! $this->alreadySentToday(setting('company_short_name'))) {
                Notification::send($admins, new LicenseExpiryNotification(setting('company_short_name'), fmt_date($date), $left, route('admin.settings.edit', ['tab' => 'license'], false)));
                $sent++;
            }
        }

        $this->info("Licence alerts sent: {$sent}");

        return self::SUCCESS;
    }

    /** Atomically claim today's alert slot for a licence (Cache::add is a no-op if the key exists). */
    protected function alreadySentToday(string $subject): bool
    {
        return ! \Illuminate\Support\Facades\Cache::add('license_alert:'.md5($subject).':'.now()->toDateString(), true, now()->endOfDay());
    }
}
