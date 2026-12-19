@if ($wa = config('menuqr.vendor_whatsapp'))
    <a class="ms-1 font-bold underline" target="_blank" rel="noopener" href="https://wa.me/{{ $wa }}?text={{ rawurlencode("Bonjour, je souhaite renouveler l'abonnement MenuQR de {$restaurant->name} (échéance {$restaurant->expires_at->format('d/m/Y')}).") }}">Renouveler sur WhatsApp</a>
@endif
