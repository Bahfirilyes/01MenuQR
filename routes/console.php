<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Rappels d'échéance MenuQR, chaque jour à 9 h (nécessite la tâche cron « schedule:run » sur le serveur)
Illuminate\Support\Facades\Schedule::command('menuqr:remind-expiring')->dailyAt('09:00');
