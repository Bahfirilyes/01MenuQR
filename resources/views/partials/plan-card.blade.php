{{-- Carte « Abonnement » : formule, échéance, utilisation et options incluses --}}
@php
    $plan = $r->planConfig();
    $usage = [
        ['Plats', $r->items()->count(), $r->limit('max_items')],
        ['Tables', $r->tables()->count(), $r->limit('max_tables')],
    ];
    $features = [
        ['Commande WhatsApp et numérotation', $r->allows('ordering')],
        ['Menu en anglais', $r->planAllowsLocale('en')],
        ['Les 7 thèmes', ($plan['themes'] ?? null) === null],
        ['Statistiques détaillées', $r->allows('stats')],
        ['Sans mention « MenuQR »', ! $r->allows('branding')],
    ];
@endphp
<section class="card p-6 text-sm" id="plan">
    <div class="flex items-center justify-between gap-2">
        <h2 class="font-extrabold text-navy">Abonnement</h2>
        <span class="pill {{ $r->plan === 'pro' ? 'bg-navy text-white' : 'bg-soft text-navy' }}">{{ $plan['name'] }}</span>
    </div>
    <p class="mt-1 text-muted">{{ $plan['tagline'] }}</p>
    <p class="mt-3">Échéance : <b>{{ $r->expires_at?->format('d/m/Y') ?? 'sans limite' }}</b></p>

    <div class="mt-4 grid gap-3">
        @foreach ($usage as [$label, $used, $max])
            <div>
                <div class="flex justify-between"><span>{{ $label }}</span><b class="text-navy">{{ $used }}{{ $max ? ' / '.$max : '' }}</b></div>
                @if ($max)
                    <div class="mt-1 h-1.5 rounded bg-soft"><div class="h-1.5 rounded {{ $used >= $max ? 'bg-amber-500' : 'bg-brand' }}" style="width: {{ min(100, round($used / $max * 100)) }}%"></div></div>
                @else
                    <p class="text-xs text-muted">illimité</p>
                @endif
            </div>
        @endforeach
    </div>

    <ul class="mt-4 grid gap-1.5">
        @foreach ($features as [$label, $ok])
            <li class="flex items-center gap-2 {{ $ok ? '' : 'text-muted' }}"><span class="{{ $ok ? 'text-emerald-600' : 'text-[#b8c0cc]' }}" aria-hidden="true">{{ $ok ? '✓' : '✕' }}</span>{{ $label }}<span class="sr-only">{{ $ok ? ' : inclus' : ' : non inclus' }}</span></li>
        @endforeach
    </ul>

    @if ($r->plan !== 'pro')
        <div class="locked mt-4">
            <b>Passez à la formule Pro</b> pour recevoir les commandes sur WhatsApp, sans limite de plats ni de tables.
            <a href="{{ config('menuqr.vendor_url') }}" target="_blank" rel="noopener" class="mt-1 block font-bold underline">Contacter {{ config('menuqr.vendor_name') }}</a>
        </div>
    @endif
</section>
