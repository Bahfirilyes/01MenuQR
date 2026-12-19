@extends('layouts.app', ['title' => 'Tables et QR codes'])
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl font-extrabold text-navy">Tables et QR codes</h1>
        <p class="mt-1 max-w-2xl text-muted">Chaque table a son propre QR code : la commande WhatsApp indique automatiquement le numéro de la table.</p>
    </div>
    <a class="btn" href="{{ route('tables.print') }}" target="_blank" rel="noopener">Imprimer les chevalets</a>
</div>

<div class="mt-8 grid gap-6 lg:grid-cols-3">
    <section class="card p-6">
        @php($maxTables = $restaurant->limit('max_tables'))
        @php($left = $maxTables === null ? 100 : max(0, $maxTables - $tables->count()))
        <h2 class="flex items-center justify-between gap-2 font-extrabold text-navy">Ajouter des tables
            @if ($maxTables)<span class="text-sm font-semibold text-muted">{{ $tables->count() }} / {{ $maxTables }}</span>@endif</h2>
        @if ($left === 0)
            <div class="locked mt-4"><span class="pro">Pro</span> Vous avez atteint les {{ $maxTables }} tables de la formule {{ $restaurant->planName() }}. Passez à la formule Pro pour des tables illimitées. <a href="{{ route('settings.edit') }}#plan" class="font-bold underline">Voir mon abonnement</a></div>
        @else
        <form method="post" action="{{ route('tables.store') }}" class="mt-4 grid gap-3">
            @csrf
            <label class="label" for="count">Nombre de tables à créer</label>
            <div class="flex gap-2">
                <input class="input" id="count" name="count" type="number" min="1" max="{{ min(100, $left) }}" value="{{ $tables->isEmpty() ? min(10, $left) : 1 }}">
                <button class="btn">Créer</button>
            </div>
            <p class="hint">Numérotées à la suite : Table {{ $tables->count() + 1 }}, Table {{ $tables->count() + 2 }}…</p>
        </form>
        <form method="post" action="{{ route('tables.store') }}" class="mt-6 grid gap-3 border-t border-line pt-6">
            @csrf
            <label class="label" for="label">Ou une table nommée</label>
            <div class="flex gap-2">
                <input class="input" id="label" name="label" maxlength="40" placeholder="Terrasse 1, Comptoir…">
                <button class="btn btn-line">Ajouter</button>
            </div>
        </form>
        @if ($maxTables)<p class="hint mt-3">Formule {{ $restaurant->planName() }} : {{ $maxTables }} tables maximum.</p>@endif
        @endif

        <div class="mt-6 border-t border-line pt-6">
            <h3 class="font-bold text-navy">QR code général</h3>
            <p class="hint">Pour la vitrine, les réseaux sociaux ou la vente à emporter (sans numéro de table).</p>
            <div class="mt-3 w-32 rounded-lg border border-line p-2 [&_svg]:h-auto [&_svg]:w-full">{!! \App\Services\QrCode::svg($restaurant->publicUrl(), 200) !!}</div>
            <a class="btn btn-line btn-sm mt-3" href="{{ route('tables.qr') }}">Télécharger (SVG)</a>
        </div>
    </section>

    <section class="card overflow-hidden lg:col-span-2">
        @if ($tables->isEmpty())
            <p class="p-6 text-muted">Aucune table pour l'instant. Créez-en pour obtenir un QR code par table.</p>
        @else
            <ul>
            @foreach ($tables as $t)
                <li class="flex flex-wrap items-center gap-4 px-6 py-3 {{ $loop->first ? '' : 'border-t border-line' }}">
                    <div class="w-14 shrink-0 [&_svg]:h-auto [&_svg]:w-full">{!! \App\Services\QrCode::svg($restaurant->publicUrl($t), 120) !!}</div>
                    <form method="post" action="{{ route('tables.update', $t) }}" class="flex min-w-48 flex-1 gap-2">
                        @csrf @method('put')
                        <label class="sr-only" for="t-{{ $t->id }}">Nom de la table</label>
                        <input class="input" id="t-{{ $t->id }}" name="label" value="{{ $t->label }}" maxlength="40" required>
                        <button class="btn btn-line btn-sm">Renommer</button>
                    </form>
                    <div class="flex gap-2">
                        <a class="btn btn-line btn-sm" href="{{ route('tables.qr', $t) }}">SVG</a>
                        <a class="btn btn-line btn-sm" href="{{ $restaurant->publicUrl($t) }}" target="_blank" rel="noopener">Tester</a>
                        <form method="post" action="{{ route('tables.destroy', $t) }}" data-confirm="Supprimer {{ $t->label }} ? Son QR code ne sera plus associé à une table.">
                            @csrf @method('delete')<button class="btn btn-danger btn-sm">Supprimer</button>
                        </form>
                    </div>
                </li>
            @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
