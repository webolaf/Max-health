<?php

namespace App\Console\Commands;

use App\Services\AnnouncementService;
use Illuminate\Console\Command;

/** Every minute: deliver scheduled announcements whose time has come. */
class SendScheduledAnnouncements extends Command
{
    protected $signature = 'app:send-scheduled-announcements';

    protected $description = 'Send scheduled announcements to retailers when they are due';

    public function handle(AnnouncementService $announcements): int
    {
        $sent = $announcements->sendDue();
        if ($sent) {
            $this->info("Sent {$sent} scheduled announcement(s).");
        }

        return self::SUCCESS;
    }
}
