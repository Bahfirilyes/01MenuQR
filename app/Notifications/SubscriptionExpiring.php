<?php

namespace App\Notifications;

use App\Models\Restaurant;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Rappel au restaurateur : son abonnement MenuQR arrive à échéance. */
class SubscriptionExpiring extends Notification
{
    public function __construct(public Restaurant $restaurant, public int $daysLeft) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->restaurant;
        $date = $r->expires_at->format('d/m/Y');
        $when = match (true) {
            $this->daysLeft === 0 => "se termine aujourd'hui ({$date})",
            $this->daysLeft === 1 => "se termine demain ({$date})",
            default => "se termine dans {$this->daysLeft} jours, le {$date}",
        };
        $vendor = config('menuqr.vendor_name');

        $mail = (new MailMessage)
            ->subject("MenuQR : votre abonnement {$when}")
            ->greeting("Bonjour {$notifiable->name},")
            ->line("L'abonnement MenuQR de **{$r->name}** (formule {$r->planName()}) {$when}.")
            ->line("Après cette date, votre menu ne sera plus visible par vos clients et les QR codes de vos tables afficheront « Menu indisponible ». Vos plats, photos et réglages sont conservés.")
            ->line("Pour renouveler, contactez {$vendor} :");

        if ($wa = config('menuqr.vendor_whatsapp')) {
            $text = "Bonjour, je souhaite renouveler l'abonnement MenuQR de {$r->name} (échéance {$date}).";
            $mail->action('Renouveler sur WhatsApp', 'https://wa.me/'.$wa.'?text='.rawurlencode($text));
        } else {
            $mail->action("Contacter {$vendor}", config('menuqr.vendor_url'));
        }

        return $mail->salutation("L'équipe {$vendor}");
    }
}
