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
