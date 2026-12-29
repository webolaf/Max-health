<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AnnouncementNotification;
use App\Notifications\ScheduledAnnouncementSentNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class AnnouncementService
{
    /** Cache key the scheduled-send command touches on every run, so the admin can see it is working. */
    public const HEARTBEAT = 'announcements.scheduler_last_run';

    public function __construct(protected AuditLogger $audit) {}

    /**
     * Automatic announcement (new product / new scheme) to every active retailer.
     * Recorded on the Announcements page like any other.
     */
    public function toRetailers(string $title, string $message, ?string $url = null, string $icon = 'bi-megaphone'): int
    {
        $announcement = new Announcement(['title' => $title, 'message' => $message, 'url' => $url, 'icon' => $icon, 'audience' => 'system']);

        return $this->send($announcement, Auth::user());
    }

    /** Active retailer accounts, optionally narrowed (by town or by retailer id). */
    public function activeRetailers(?array $cities = null, ?array $retailerIds = null): Builder
    {
        return User::where('role', User::ROLE_RETAILER)->where('is_active', true)
            ->whereHas('retailer', function ($q) use ($cities, $retailerIds) {
                if ($cities !== null) {
                    $q->whereIn('city', $cities);
                }
                if ($retailerIds !== null) {
                    $q->whereIn('id', $retailerIds);
                }
            });
    }

    /** Who would receive this announcement right now. */
    public function recipientsFor(Announcement $announcement): Builder
    {
        $targets = array_values((array) $announcement->audience_targets);

        return match ($announcement->audience) {
            'city' => $this->activeRetailers(array_map('strval', $targets)),
            'selected' => $this->activeRetailers(null, array_map('intval', $targets)),
            default => $this->activeRetailers(),
        };
    }

    /** Saves the announcement and delivers it straight away. Returns the number of recipients. */
    public function send(Announcement $announcement, ?User $sender = null): int
    {
        $announcement->user_id = $sender?->id;
        $announcement->scheduled_for = null;
        $announcement->save();

        return $this->deliver($announcement) ?? 0;
    }

    /** Saves the announcement to be delivered by the scheduler at the given time. */
    public function schedule(Announcement $announcement, Carbon $at, ?User $by = null): void
    {
        $announcement->user_id = $by?->id;
        $announcement->scheduled_for = $at;
        $announcement->save();
    }

    /**
     * Delivers a saved, unsent announcement. The row is claimed with a conditional update first,
     * so it is never sent twice (scheduler and "Send now" at the same moment) and a cancelled one
     * is never sent. Returns the number of recipients, or null if it was not claimed.
     */
    public function deliver(Announcement $announcement): ?int
    {
        $claimed = Announcement::whereKey($announcement->id)->whereNull('sent_at')->whereNull('cancelled_at')
            ->update(['sent_at' => now(), 'recipients' => 0]);
        if ($claimed !== 1) {
            return null;
        }
        $announcement->refresh();   // pick up any edit saved just before the claim

        $count = 0;
        $notification = new AnnouncementNotification(
            $announcement->title, $announcement->message, $announcement->url, $announcement->icon, $announcement->id
        );
        $this->recipientsFor($announcement)->chunkById(200, function ($users) use ($notification, &$count) {
            Notification::send($users, $notification);
            $count += $users->count();
        });

        $announcement->forceFill(['recipients' => $count])->save();

        return $count;
    }

    /** Sends every scheduled announcement that is due. Returns how many were sent. */
    public function sendDue(): int
    {
        Cache::forever(self::HEARTBEAT, now()->toIso8601String());
        $sent = 0;
        foreach (Announcement::due()->orderBy('scheduled_for')->get() as $announcement) {
            if ($this->deliver($announcement) !== null) {
                $sent++;
                $announcement->refresh();
                $this->audit->log('announcement_sent', 'announcements', $announcement->id, null, [
                    'title' => $announcement->title, 'audience' => $announcement->audienceLabel(),
                    'recipients' => $announcement->recipients, 'trigger' => 'scheduled',
                ], system: true);
                // Sent unattended: tell the administrators it went out (or that nobody matched).
                Notification::send(User::admins()->get(), new ScheduledAnnouncementSentNotification($announcement));
            }
        }

        return $sent;
    }

    /** True when the scheduler has run in the last few minutes (scheduled announcements will go out on time). */
    public function schedulerRunning(): bool
    {
        $last = Cache::get(self::HEARTBEAT);

        return $last && Carbon::parse($last)->gt(now()->subMinutes(5));
    }
}
