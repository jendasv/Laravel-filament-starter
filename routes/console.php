<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled tasks (run by the `scheduler` container: php artisan schedule:work)
|--------------------------------------------------------------------------
*/

// Delete old records of models using the Prunable trait (e.g. authentication logs).
Schedule::command('model:prune')->daily()->at('02:00');

// Delete activity log entries older than activitylog.clean_after_days.
Schedule::command('activitylog:clean --force')->daily()->at('02:10');

// Health checks (results shown in the admin: System → Health).
Schedule::command('health:check')->everyMinute()->withoutOverlapping();
Schedule::command('health:schedule-check-heartbeat')->everyMinute();

// Queue metrics for the Horizon dashboard.
Schedule::command('horizon:snapshot')->everyFiveMinutes();

// Backups (config/backup.php).
Schedule::command('backup:clean')->daily()->at('01:00');
Schedule::command('backup:run')->daily()->at('01:30')->withoutOverlapping();
Schedule::command('backup:monitor')->daily()->at('03:00');
