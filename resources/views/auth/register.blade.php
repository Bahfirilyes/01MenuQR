@extends('layouts.auth')
@section('title', 'Créer un compte')
@section('content')
    <h2 class="text-3xl font-extrabold text-navy">Créer votre menu</h2>
    <p class="mt-2 text-muted">{{ config('menuqr.trial_days') }} jours d'essai gratuit, sans engagement.</p>

    <form method="post" action="{{ route('register') }}" class="mt-8 grid gap-5">
        @csrf
        @foreach ([
            ['restaurant', 'Nom du restaurant', 'text', 'organization'],
            ['name', 'Votre nom', 'text', 'name'],
            ['whatsapp', 'Numéro WhatsApp (réception des commandes)', 'tel', 'tel'],
            ['email', 'E-mail', 'email', 'email'],
        ] as [$f, $label, $type, $ac])
            <div>
                <label class="label" for="{{ $f }}">{{ $label }}</label>
                <input class="input" id="{{ $f }}" name="{{ $f }}" type="{{ $type }}" value="{{ old($f) }}" required autocomplete="{{ $ac }}">
                @error($f)<p class="error">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label" for="password">Mot de passe</label>
                <input class="input" id="password" name="password" type="password" required autocomplete="new-password">
            </div>
            <div>
                <label class="label" for="password_confirmation">Confirmation</label>
                <input class="input" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
            @error('password')<p class="error sm:col-span-2">{{ $message }}</p>@enderror
        </div>
        <button class="btn w-full">Créer mon compte</button>
    </form>
    <p class="mt-8 text-sm text-muted">Déjà inscrit ? <a class="font-bold text-brand" href="{{ route('login') }}">Se connecter</a></p>
@endsection
