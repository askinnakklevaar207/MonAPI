<?php

use Illuminate\Support\Facades\Schedule;
use App\Jobs\RunChecksJob;
use App\Jobs\RunSslChecksJob;

// Проверка API — каждую минуту
Schedule::job(new RunChecksJob())
    ->everyMinute()
    ->name('checks')
    ->withoutOverlapping(5)
    ->onOneServer();

// Проверка SSL — раз в час
Schedule::job(new RunSslChecksJob())
    ->hourly()
    ->name('ssl-checks')
    ->withoutOverlapping(10)
    ->onOneServer();