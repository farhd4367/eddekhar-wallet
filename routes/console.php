<?php

use App\Jobs\PruneExpiredIdempotencyKeys;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Prune expired idempotency keys daily
Schedule::job(PruneExpiredIdempotencyKeys::class)->daily();
