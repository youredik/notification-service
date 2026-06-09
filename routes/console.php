<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Outbox relay: catch any notification whose broker message never made it
// out, so nothing is silently lost.
Schedule::command('notifications:reconcile')
    ->everyMinute()
    ->withoutOverlapping();

// Housekeeping for the failed_jobs table.
Schedule::command('queue:prune-failed --hours=168')->daily();
