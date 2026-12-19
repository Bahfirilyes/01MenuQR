@extends('layouts.app', ['title' => 'Tableau de bord'])
@section('content')
@php($max = max(1, $days->max('views')))
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl font-extrabold text-navy">{{ $restaurant->name }}</h1>
        <p class="mt-1 text-muted">{{ $fullStats ? 'Activité des 14 derniers jours' : 'Formule '.$restaurant->planName() }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <button type="button" class="btn btn-line" data-copy="{{ $restaurant->publicUrl() }}">Copier le lien du menu</button>
        <a class="btn" href="{{ $restaurant->publicUrl() }}" target="_blank" rel="noopener">Voir mon menu</a>
    </div>
</div>

@if ($counts['items'] === 0)
    <div class="card mt-8 p-6 sm:p-8">
        <h2 class="text-xl font-extrabold text-navy">Mettez votre menu en ligne en trois étapes</h2>
        <ol class="mt-5 grid gap-4 sm:grid-cols-3">
            @foreach ([
                [$counts['categories'] > 0, 'Créez vos catégories', 'Entrées, plats, desserts, boissons…', route('menu.index')],
                [$counts['items'] > 0, 'Ajoutez vos plats', 'Nom, prix, photo et description.', route('items.create')],
                [$counts['tables'] > 0, 'Imprimez vos QR codes', 'Un QR code par table, prêt à poser.', route('tables.index')],
            ] as [$done, $t, $d, $url])
                <li><a href="{{ $url }}" class="block h-full rounded-xl border p-4 {{ $done ? 'border-emerald-200 bg-emerald-50' : 'border-line hover:border-brand' }}">
                    <b class="text-navy">{{ $done ? '✓ ' : '' }}{{ $t }}</b><span class="mt-1 block text-sm text-muted">{{ $d }}</span>
                </a></li>
            @endforeach
        </ol>
    </div>
@endif

@unless ($fullStats)
<div class="mt-8 grid gap-4 sm:grid-cols-3">
    <div class="card p-5"><p class="text-sm text-muted">Visites aujourd'hui</p><p class="mt-1 text-3xl font-extrabold text-navy">{{ $viewsToday }}</p></div>
    <div class="card p-5"><p class="text-sm text-muted">Plats au menu</p><p class="mt-1 text-3xl font-extrabold text-navy">{{ $counts['items'] }}</p></div>
    <div class="card p-5"><p class="text-sm text-muted">Tables avec QR code</p><p class="mt-1 text-3xl font-extrabold text-navy">{{ $counts['tables'] }}</p></div>
</div>
<section class="card mt-6 grid gap-6 p-6 sm:p-8 lg:grid-cols-[1fr_auto] lg:items-center">
    <div>
        <span class="pro">Formule Pro</span>
        <h2 class="mt-3 text-xl font-extrabold text-navy">Recevez les commandes de vos clients sur WhatsApp</h2>
        <p class="mt-2 max-w-2xl text-muted">Avec la formule Pro, vos clients commandent depuis leur table : la commande arrive sur votre WhatsApp, numérotée, avec le numéro de table. Vous suivez aussi vos visites et vos plats les plus commandés sur 30 jours.</p>
        <ul class="mt-4 grid gap-1.5 text-sm sm:grid-cols-2">
            <li>✓ Commande WhatsApp avec numéro de table</li><li>✓ Plats et tables illimités</li>
            <li>✓ Menu en anglais + les 7 thèmes</li><li>✓ Statistiques détaillées</li>
        </ul>
    </div>
    <a class="btn" href="{{ route('settings.edit') }}#plan">Voir mon abonnement</a>
</section>
@else
<div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ([
        ['Visites aujourd\'hui', $viewsToday],
        ['Visites sur 7 jours', $views7],
        ['Commandes sur 7 jours', $orders7],
        ['Montant commandé sur 7 jours', \App\Support\Money::format($revenue7)],
    ] as [$l, $v])
        <div class="card p-5"><p class="text-sm text-muted">{{ $l }}</p><p class="mt-1 text-3xl font-extrabold text-navy">{{ $v }}</p></div>
    @endforeach
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <section class="card p-6 lg:col-span-2">
        <h2 class="font-extrabold text-navy">Visites du menu par jour</h2>
        <div class="mt-6 flex h-48 items-end gap-1.5 sm:gap-2" role="img" aria-label="Visites par jour sur 14 jours">
            @foreach ($days as $d)
                <div class="group relative flex h-full flex-1 flex-col justify-end">
                    <span class="mb-1 text-center text-[11px] font-bold text-navy {{ $d['views'] ? '' : 'invisible' }}">{{ $d['views'] }}</span>
                    <div class="rounded-t {{ $loop->last ? 'bg-brand' : 'bg-[#cfe4f6]' }}" style="height: {{ max(2, round($d['views'] / $max * 100)) }}%"></div>
                    <span class="mt-2 text-center text-[11px] text-muted">{{ $d['date']->format('d') }}</span>
                </div>
            @endforeach
        </div>
    </section>
    <section class="card p-6">
        <h2 class="font-extrabold text-navy">Plats les plus commandés</h2>
        <p class="text-sm text-muted">30 derniers jours</p>
        @forelse ($top as $t)
            @php($pct = round($t['qty'] / max(1, $top->first()['qty']) * 100))
            <div class="mt-4">
                <div class="flex justify-between gap-2 text-sm"><span class="truncate font-semibold">{{ $t['name'] }}</span><b class="text-navy">{{ $t['qty'] }}</b></div>
                <div class="mt-1 h-2 rounded bg-soft"><div class="h-2 rounded bg-brand" style="width: {{ $pct }}%"></div></div>
            </div>
        @empty
            <p class="mt-6 text-sm text-muted">Les commandes envoyées par WhatsApp apparaîtront ici.</p>
        @endforelse
    </section>
</div>

<section class="card mt-6 overflow-hidden">
    <h2 class="px-6 pt-6 font-extrabold text-navy">Dernières commandes</h2>
    @if ($lastOrders->isEmpty())
        <p class="px-6 pb-6 pt-2 text-sm text-muted">Aucune commande pour l'instant.</p>
    @else
        <div class="overflow-x-auto">
            <table class="mt-4 w-full text-sm">
                <thead class="bg-soft text-start text-muted"><tr><th class="px-6 py-2 text-start font-semibold">N°</th><th class="px-3 py-2 text-start font-semibold">Date</th><th class="px-3 py-2 text-start font-semibold">Table</th><th class="px-3 py-2 text-start font-semibold">Plats</th><th class="px-6 py-2 text-end font-semibold">Total</th></tr></thead>
                <tbody>
                @foreach ($lastOrders as $o)
                    <tr class="border-t border-line">
                        <td class="px-6 py-3 font-bold text-navy whitespace-nowrap">{{ $o->reference ?: $o->id }}</td>
                        <td class="px-3 py-3 whitespace-nowrap">{{ $o->created_at->format('d/m H:i') }}</td>
                        <td class="px-3 py-3">{{ $o->table?->label ?? '—' }}</td>
                        <td class="px-3 py-3 text-muted">{{ collect($o->lines)->map(fn ($l) => $l['qty'].'× '.$l['name'])->implode(', ') }}</td>
                        <td class="px-6 py-3 text-end font-bold whitespace-nowrap">{{ \App\Support\Money::format($o->total) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="px-6 py-3 text-xs text-muted border-t border-line">Commandes préparées par les clients et ouvertes dans WhatsApp. Leur envoi final se fait dans WhatsApp.</p>
    @endif
</section>
@endunless
@endsection
