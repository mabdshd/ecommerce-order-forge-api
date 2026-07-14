<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('outbox:publish')->everyMinute()->withoutOverlapping();
Schedule::command('orders:expire-reservations')->everyMinute()->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('model:prune --model=App\\Models\\IdempotencyRecord')->daily();
