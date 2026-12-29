<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base in-app notification. Stored in the database; optionally e-mailed
 * when e-mail notifications are enabled in Settings and the user has an address.
 */
abstract class AppNotification extends Notification
{
    abstract protected function payload(object $notifiable): array;

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if (app(\App\Services\SettingsService::class)->bool('email_notifications') && filled($notifiable->email ?? null)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return $this->payload($notifiable);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->payload($notifiable);
        $mail = (new MailMessage)->subject($data['title'].' — '.setting('company_short_name'))->line($data['message']);
        if (! empty($data['url'])) {
            $mail->action('Open', url($data['url']));
        }

        return $mail;
    }

    /** Store relative paths so links survive a change of domain. */
    protected function path(string $route, mixed $params = []): string
    {
        return route($route, $params, false);
    }
}
