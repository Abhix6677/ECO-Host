<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::command('nodes:monitor')->everyMinute();
// R7: QUEUED distributed tasks are never executed by anything else —
// this consumer is what actually runs them (see ClusterSchedulerService::consumeQueuedTasks).
\Illuminate\Support\Facades\Schedule::command('ecohost:consume-queued-tasks')->everyMinute();
\Illuminate\Support\Facades\Schedule::command('websites:verify-domains')->everyFiveMinutes();
\Illuminate\Support\Facades\Schedule::command('websites:probe-health')->everyFiveMinutes();
\Illuminate\Support\Facades\Schedule::command('ecohost:backup')->daily();

