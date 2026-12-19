<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Filet de sécurité si la tâche cron n'est pas installée : après 9 h, la première visite
 * du jour lance les rappels d'échéance (après l'envoi de la réponse, sans ralentir la page).
 */
class RunDailyTasks
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (now()->hour < 9) {
            return;
        }
        $last = Cache::get('menuqr.reminders.last_run');
        if (($last['date'] ?? null) === now()->toDateString()) {
            return;
        }

        try {
            Cache::lock('menuqr.reminders', 300)->get(fn () => Artisan::call('menuqr:remind-expiring', ['--via' => 'visite']));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
