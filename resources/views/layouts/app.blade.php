<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Espace restaurant' }} · MenuQR</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon.png').'?v=3' }}">
    <link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png').'?v=3' }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|cairo:400,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
@php($user = auth()->user())
<div class="lg:flex">
    <aside id="side" class="max-lg:hidden bg-navy text-white lg:fixed lg:inset-y-0 lg:w-64 flex flex-col">
        <div class="hidden lg:flex items-center gap-2 px-6 h-18 border-b border-white/10">
            <img src="{{ asset('img/logo-qr-white.png').'?v=3' }}" alt="" width="66" height="40" class="h-10 w-auto">
            <div class="leading-tight"><b class="block">MenuQR</b><span class="text-xs text-[#8ea3c4]">par {{ config('menuqr.vendor_name') }}</span></div>
        </div>
        <nav class="flex flex-col gap-1 p-4">
            @isset($restaurant)
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'on' : '' }}">Tableau de bord</a>
                <a href="{{ route('menu.index') }}" class="nav-link {{ request()->routeIs('menu.index', 'items.*') ? 'on' : '' }}">Menu</a>
                <a href="{{ route('tables.index') }}" class="nav-link {{ request()->routeIs('tables.*') ? 'on' : '' }}">Tables et QR codes</a>
                <a href="{{ route('settings.edit') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'on' : '' }}">Paramètres</a>
                <a href="{{ $restaurant->publicUrl() }}" target="_blank" rel="noopener" class="nav-link">Voir mon menu ↗</a>
            @endisset
        </nav>
        <div class="mt-auto p-4 border-t border-white/10">
            <div class="px-3 text-sm"><b class="block truncate">{{ $user->name }}</b><span class="block truncate text-xs text-[#8ea3c4]">{{ $user->email }}</span></div>
            <form method="post" action="{{ route('logout') }}" class="mt-2">@csrf<button class="nav-link w-full">Déconnexion</button></form>
        </div>
    </aside>

    <div class="flex-1 lg:ms-64 min-w-0">
        <header class="lg:hidden sticky top-0 z-30 flex items-center justify-between h-16 px-4 bg-navy text-white">
            <span class="flex items-center gap-2"><img src="{{ asset('img/logo-qr-white.png').'?v=3' }}" alt="" width="58" height="35" class="h-9 w-auto"><b>MenuQR</b></span>
            <button type="button" data-toggle-nav class="btn btn-sm bg-white/10 hover:bg-white/20" aria-controls="side">Menu</button>
        </header>

        @if (session('portal'))
            <div class="sticky top-0 z-40 flex items-center gap-3 bg-navy px-4 py-2 text-sm font-semibold text-white max-lg:top-16">
                <a href="{{ rtrim(config('services.admin_api.admin_url'), '/') }}/espace" class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1 hover:bg-white/20">← Mon espace 01Solutions</a>
                <span class="text-[#b9c8de] max-sm:hidden">Tous vos produits avec un seul compte</span>
            </div>
        @endif
        @if (session('impersonated'))
            <div class="sticky top-0 z-40 flex flex-wrap items-center justify-center gap-3 bg-amber-400 px-4 py-2 text-sm font-semibold text-navy max-lg:top-16">
                Vous êtes dans l'espace de « {{ $restaurant->name ?? $user->name }} » (mode administrateur).
                <form method="post" action="{{ route('sso.leave') }}">@csrf<button class="rounded-lg bg-navy px-3 py-1 text-white hover:bg-navy/90">Revenir à l'admin</button></form>
            </div>
        @endif
        <main class="mx-auto max-w-6xl px-4 sm:px-8 py-8">
            @isset($restaurant)
                @if (! $restaurant->is_active)
                    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><b>Compte suspendu.</b> Votre menu n'est plus visible par les clients. Contactez {{ config('menuqr.vendor_name') }}.</div>
                @elseif ($restaurant->isExpired())
                    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"><b>Abonnement expiré le {{ $restaurant->expires_at->format('d/m/Y') }}.</b> Votre menu n'est plus visible. Contactez {{ config('menuqr.vendor_name') }} pour le renouveler. @include('partials.renew-link')</div>
                @elseif ($restaurant->expiresSoon())
                    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Votre abonnement se termine le <b>{{ $restaurant->expires_at->format('d/m/Y') }}</b>. @include('partials.renew-link')</div>
                @endif
            @endisset

            @if (session('status'))
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ session('error') }}</div>
            @endif

            {{ $slot ?? '' }}
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
