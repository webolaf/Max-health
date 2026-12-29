<?php

namespace App\Notifications;

use App\Models\Announcement;

/**
 * To administrators: a scheduled announcement has gone out (sent by the scheduler, so nobody saw it
 * happen), or it was due but no active retailer matched its audience and nothing was delivered.
 */
class ScheduledAnnouncementSentNotification extends AppNotification
{
    public function __construct(public Announcement $announcement) {}

    protected function payload(object $notifiable): array
    {
        $a = $this->announcement;
        $delivered = $a->recipients > 0;

        return [
            'title' => $delivered ? 'Scheduled announcement sent' : 'Scheduled announcement not delivered',
            'message' => $delivered
                ? "\"{$a->title}\" was sent to {$a->recipients} retailer(s). Audience: {$a->audienceLabel()}."
                : "\"{$a->title}\" was due, but no active retailer matched its audience, so nothing was delivered. Audience: {$a->audienceLabel()}.",
            'url' => $this->path('admin.announcements.show', $a),
            'icon' => $delivered ? 'bi-megaphone' : 'bi-exclamation-triangle',
            'color' => $delivered ? 'success' : 'warning',
        ];
    }
}
