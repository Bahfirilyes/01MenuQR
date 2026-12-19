<?php

namespace App\Console\Commands;

use App\Models\Restaurant;
use App\Notifications\SubscriptionExpiring;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Envoie les rappels d'échéance (J-7, J-3, J-1, jour J par défaut).
 * Planifiée chaque jour à 9 h ; sans doublon grâce à restaurants.last_reminder.
 */
#[Signature('menuqr:remind-expiring {--dry-run : Afficher sans envoyer} {--via=cron : Origine du lancement (cron, visite, admin)}')]
#[Description("Envoie les rappels d'échéance d'abonnement aux restaurateurs")]
class RemindExpiring extends Command
{
    public function handle(): int
    {
        $stages = config('menuqr.reminder_days', [7, 3, 1, 0]);
        $sent = 0;

        Restaurant::with('owner')
            ->where('is_active', true)
            ->whereBetween('expires_at', [now()->toDateString(), now()->addDays(max($stages))->toDateString()])
            ->each(function (Restaurant $r) use ($stages, &$sent) {
                $days = $r->daysLeft();
                $key = $r->expires_at->toDateString().'|'.$days;
                if (! in_array($days, $stages, true) || $r->last_reminder === $key || ! $r->owner?->email) {
                    return;
                }

                $this->line(sprintf('%s → %s (J-%d, échéance %s)', $r->name, $r->owner->email, $days, $r->expires_at->format('d/m/Y')));
                if (! $this->option('dry-run')) {
                    try {
                        $r->owner->notify(new SubscriptionExpiring($r, $days));
                    } catch (\Throwable $e) {
                        report($e);
                        $this->error('  échec : '.$e->getMessage());

                        return;
                    }
                    $r->forceFill(['last_reminder' => $key])->saveQuietly();
                }
                $sent++;
            });

        if (! $this->option('dry-run')) {
            \Illuminate\Support\Facades\Cache::forever('menuqr.reminders.last_run', [
                'date' => now()->toDateString(), 'at' => now()->toDateTimeString(), 'sent' => $sent, 'via' => $this->option('via'),
            ]);
        }

        $this->info($sent ? "{$sent} rappel(s) ".($this->option('dry-run') ? 'à envoyer' : 'envoyé(s)').'.' : 'Aucun rappel à envoyer.');

        return self::SUCCESS;
    }
}
