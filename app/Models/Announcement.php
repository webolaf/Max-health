<?php

namespace App\Models;

use App\Notifications\AnnouncementNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Announcement extends Model
{
    /** Icon => label, shown in the form and on each retailer notification. */
    public const ICONS = [
        'bi-megaphone' => 'General announcement',
        'bi-gift' => 'Offer / scheme',
        'bi-stars' => 'New product',
        'bi-tag' => 'Prices',
        'bi-truck' => 'Delivery',
        'bi-calendar-event' => 'Holiday / schedule',
        'bi-clock' => 'Timings',
        'bi-tools' => 'Maintenance',
        'bi-shield-check' => 'Licence / compliance',
        'bi-receipt' => 'Tax / billing',
        'bi-lightning-charge' => 'New feature',
        'bi-shop' => 'Store / counter',
    ];

    public const AUDIENCES = [
        'all' => 'All active retailers',
        'city' => 'Retailers in selected towns',
        'selected' => 'Selected retailers',
    ];

    /** Internal pages an announcement may open. External links are never allowed. */
    public const LINKS = [
        'none' => 'No link',
        'offers' => 'Offers page',
        'quick_order' => 'Quick Order',
        'products' => 'All products',
        'product' => 'A product',
        'company' => 'A company\'s products',
        'category' => 'A category',
        'profile' => 'Retailer\'s profile',
    ];

    /** How far ahead an announcement may be scheduled. */
    public const MAX_SCHEDULE_DAYS = 90;

    protected $fillable = ['title', 'message', 'url', 'link', 'link_id', 'icon', 'audience', 'audience_detail', 'audience_targets'];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime', 'scheduled_for' => 'datetime', 'cancelled_at' => 'datetime',
            'recipients' => 'integer', 'link_id' => 'integer', 'audience_targets' => 'array',
        ];
    }

    /** Waiting to be sent (not sent, not cancelled). */
    public function scopeScheduled(Builder $query): Builder
    {
        return $query->whereNull('sent_at')->whereNull('cancelled_at')->whereNotNull('scheduled_for');
    }

    /** Scheduled announcements whose time has come. */
    public function scopeDue(Builder $query): Builder
    {
        return $query->scheduled()->where('scheduled_for', '<=', now());
    }

    public function isScheduled(): bool
    {
        return $this->sent_at === null && $this->cancelled_at === null && $this->scheduled_for !== null;
    }

    public function isCancelled(): bool
    {
        return $this->sent_at === null && $this->cancelled_at !== null;
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function audienceLabel(): string
    {
        return match ($this->audience) {
            'system' => 'All active retailers (automatic)',
            'city' => 'Towns: '.$this->audience_detail,
            'selected' => 'Selected retailers'.($this->audience_targets ? ' ('.count($this->audience_targets).')' : ''),
            default => self::AUDIENCES['all'],
        };
    }

    /** Query over the in-app notifications delivered for this announcement (one per recipient). */
    public function deliveries(): QueryBuilder
    {
        return DB::table('notifications')->where('type', AnnouncementNotification::class)
            ->where('data->announcement_id', $this->id);
    }
}
