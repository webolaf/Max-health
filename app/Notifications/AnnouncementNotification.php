<?php

namespace App\Notifications;

/** Announcements to retailers: written by the admin, or sent automatically for new products / schemes. */
class AnnouncementNotification extends AppNotification
{
    public function __construct(
        public string $title,
        public string $message,
        public ?string $url = null,
        public string $icon = 'bi-megaphone',
        public ?int $announcementId = null,
    ) {}

    protected function payload(object $notifiable): array
    {
        return array_filter([
            'title' => $this->title, 'message' => $this->message, 'url' => $this->url, 'icon' => $this->icon, 'color' => 'success',
            'announcement_id' => $this->announcementId,
        ], fn ($v, $k) => $k !== 'announcement_id' || $v !== null, ARRAY_FILTER_USE_BOTH);
    }
}
