<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduled tasks. Run `php artisan schedule:work` locally, or add this cron
| entry in production:  * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
*/

Schedule::command('app:backup-database --prune')->dailyAt('02:00')->withoutOverlapping()->onOneServer();
Schedule::command('app:check-license-expiry')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('app:send-scheduled-announcements')->everyMinute()->withoutOverlapping(10)->onOneServer();
Schedule::command('queue:prune-failed --hours=168')->weekly();
Schedule::command('model:prune')->daily();
