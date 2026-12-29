<?php

namespace App\Notifications;

class LicenseExpiryNotification extends AppNotification
{
    /**
     * @param  string  $subject  e.g. "Retailer MHC-RET-0001 (ABC Medical)" or "Max Health Care"
     */
    public function __construct(public string $subject, public string $expiry, public int $daysLeft, public ?string $url = null) {}

    protected function payload(object $notifiable): array
    {
        $when = $this->daysLeft < 0 ? 'expired on '.$this->expiry : "expires on {$this->expiry} ({$this->daysLeft} day(s) left)";

        return [
            'title' => 'Drug licence expiry alert',
            'message' => "Drug licence of {$this->subject} {$when}.",
            'url' => $this->url,
            'icon' => 'bi-shield-exclamation',
            'color' => $this->daysLeft < 0 ? 'danger' : 'warning',
        ];
    }
}
