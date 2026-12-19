@extends('layouts.app', ['title' => 'Paramètres'])
@section('content')
@php($r = $restaurant)
<h1 class="text-3xl font-extrabold text-navy">Paramètres</h1>
<p class="mt-1 text-muted">Ces informations apparaissent sur votre menu public.</p>

<form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="mt-8 grid gap-6 lg:grid-cols-3">
    @csrf @method('put')

    <div class="grid content-start gap-6 lg:col-span-2">
        <section class="card grid gap-5 p-6">
            <h2 class="font-extrabold text-navy">Restaurant</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="name">Nom</label>
                    <input class="input" id="name" name="name" value="{{ old('name', $r->name) }}" required maxlength="120">
                    @error('name')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="slug">Adresse du menu</label>
                    <div class="flex items-center rounded-lg border border-[#cdd7e3] bg-soft focus-within:border-brand">
                        <span class="ps-3 text-sm text-muted whitespace-nowrap">/r/</span>
                        <input class="input border-0 bg-transparent focus:ring-0" id="slug" name="slug" value="{{ old('slug', $r->slug) }}" required maxlength="80" pattern="[A-Za-z0-9_\-]+">
                    </div>
                    <p class="hint">Attention : changer cette adresse rend vos QR codes déjà imprimés inutilisables.</p>
                    @error('slug')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>
            @include('partials.tr-fields', ['field' => 'tagline', 'label' => 'Phrase d\'accroche (facultatif)', 'values' => $r->tagline ?? [], 'max' => 160])
        </section>

        <section class="card grid gap-5 p-6" id="theme">
            <div>
                <h2 class="font-extrabold text-navy">Thème du menu</h2>
                <p class="mt-1 text-sm text-muted">La mise en page et les polices de votre menu public. Votre couleur principale est appliquée sur chaque thème.</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach (config('menuqr.themes') as $key => $th)
                    @php([$bg, $card, $ink] = $th['preview'])
                    @php($themeOk = $r->planAllowsTheme($key))
                    <label class="group relative rounded-xl border-2 p-3 transition has-[:checked]:border-brand has-[:checked]:bg-brand/5 border-line {{ $themeOk ? 'cursor-pointer hover:border-[#b8c6d8]' : 'cursor-not-allowed' }}">
                        <input type="radio" name="theme" value="{{ $key }}" class="sr-only" @checked(old('theme', $r->activeTheme()) === $key) @disabled(! $themeOk)>
                        <div class="h-36 overflow-hidden rounded-lg border border-black/5" style="background: {{ $key === 'pop' ? 'color-mix(in srgb, '.$r->color.' 14%, #fffdf7)' : $bg }}" aria-hidden="true">
                            <div class="h-8" style="background: {{ $r->color }}; {{ $key === 'zen' ? 'margin:6px 6px 0;border-radius:8px' : '' }}"></div>
                            <div class="px-2.5 pt-2 {{ $key === 'elegant' ? 'text-center' : '' }}">
                                <div class="h-2 w-16 rounded-full {{ $key === 'elegant' ? 'mx-auto' : '' }}" style="background: {{ $ink }}; opacity:.85"></div>
                                @if ($key === 'grille')
                                    <div class="mt-2 grid grid-cols-2 gap-1.5">
                                        @foreach (range(1, 2) as $_)<div class="rounded-md" style="background: {{ $card }}"><div class="h-9 rounded-t-md" style="background: {{ $r->color }}; opacity:.35"></div><div class="m-1 h-1.5 w-10 rounded-full" style="background: {{ $ink }}; opacity:.6"></div></div>@endforeach
                                    </div>
                                @else
                                    @foreach (range(1, 3) as $_)
                                        @if ($key === 'elegant')
                                            <div class="mx-auto mt-2.5 h-1.5 w-20 rounded-full" style="background: {{ $ink }}; opacity:.7"></div>
                                            <div class="mx-auto mt-1 h-1.5 w-8 rounded-full" style="background: {{ $r->color }}"></div>
                                        @else
                                            <div class="mt-2 flex items-center gap-1.5 {{ $key === 'pop' ? 'rounded-md border-2 border-black p-1' : '' }} {{ $key === 'zen' ? 'flex-row-reverse' : '' }}">
                                                <div class="flex-1">
                                                    <div class="flex items-center gap-1"><div class="h-1.5 w-14 rounded-full" style="background: {{ $ink }}; opacity:.75"></div>
                                                        @if ($key === 'ardoise')<div class="flex-1 border-b-2 border-dotted" style="border-color: {{ $ink }}; opacity:.4"></div><div class="h-1.5 w-5 rounded-full" style="background: {{ $ink }}"></div>@endif
                                                    </div>
                                                    @if ($key !== 'ardoise')<div class="mt-1 h-1.5 w-7 rounded-full" style="background: {{ in_array($key, ['nuit', 'zen', 'pop']) ? $r->color : $ink }}; opacity:.8"></div>@endif
                                                </div>
                                                @unless ($key === 'ardoise')<div class="size-6 shrink-0 {{ $key === 'zen' ? 'rounded-full' : 'rounded' }}" style="background: {{ $r->color }}; opacity:.35"></div>@endunless
                                            </div>
                                        @endif
                                    @endforeach
                                @endif
                            </div>
                        </div>
                        <div class="mt-3 flex items-center justify-between gap-2">
                            <b class="text-navy">{{ $th['name'] }}</b>
                            @unless ($themeOk)<span class="pro">Pro</span>@endunless
                            <span class="pill hidden bg-brand text-white group-has-[:checked]:inline-flex">Actif</span>
                        </div>
                        <p class="mt-1 text-[13px] leading-snug text-muted">{{ $th['desc'] }}</p>
                        <a href="{{ route('menu.show', ['restaurant' => $r->slug, 'theme' => $key]) }}" target="_blank" rel="noopener" class="relative z-10 mt-2 inline-block text-[13px] font-bold text-brand hover:underline">Aperçu ↗</a>
                    </label>
                @endforeach
            </div>
            @error('theme')<p class="error">{{ $message }}</p>@enderror
        </section>

        <section class="card grid gap-5 p-6">
            <h2 class="font-extrabold text-navy">Coordonnées</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="whatsapp">Numéro WhatsApp</label>
                    <input class="input" id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp', $r->whatsapp ? '+'.$r->whatsapp : '') }}" maxlength="20">
                    <p class="hint">Les commandes des clients arrivent sur ce numéro.</p>
                    @error('whatsapp')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="phone">Téléphone affiché</label>
                    <input class="input" id="phone" name="phone" type="tel" value="{{ old('phone', $r->phone) }}" maxlength="30">
                </div>
                <div>
                    <label class="label" for="address">Adresse</label>
                    <input class="input" id="address" name="address" value="{{ old('address', $r->address) }}" maxlength="190">
                </div>
                <div>
                    <label class="label" for="wilaya">Wilaya</label>
                    <input class="input" id="wilaya" name="wilaya" value="{{ old('wilaya', $r->wilaya) }}" maxlength="60">
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="opening_hours">Horaires</label>
                    <input class="input" id="opening_hours" name="opening_hours" value="{{ old('opening_hours', $r->opening_hours) }}" maxlength="190" placeholder="Tous les jours, 11 h – 23 h">
                </div>
            </div>
        </section>

        <section class="card grid gap-5 p-6">
            <h2 class="font-extrabold text-navy">Langues et commandes</h2>
            <fieldset>
                <legend class="label">Langues du menu</legend>
                <div class="flex flex-wrap gap-4">
                    @foreach (config('menuqr.locales') as $code => $label)
                        @php($langOk = $r->planAllowsLocale($code))
                        <label class="flex items-center gap-2 {{ $langOk ? '' : 'text-muted' }}"><input type="checkbox" name="locales[]" value="{{ $code }}" class="check" @checked($langOk && in_array($code, old('locales', $r->locales))) @disabled(! $langOk)> {{ $label }} @unless ($langOk)<span class="pro">Pro</span>@endunless</label>
                    @endforeach
                </div>
                @error('locales')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
            <div class="max-w-xs">
                <label class="label" for="default_locale">Langue par défaut</label>
                <select class="input" id="default_locale" name="default_locale">
                    @foreach (array_intersect_key(config('menuqr.locales'), array_flip($r->planLocales())) as $code => $label)
                        <option value="{{ $code }}" @selected(old('default_locale', $r->activeDefaultLocale()) === $code)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('default_locale')<p class="error">{{ $message }}</p>@enderror
            </div>
            @php($canOrder = $r->allows('ordering'))
            <label class="flex items-start gap-2 {{ $canOrder ? '' : 'cursor-not-allowed' }}"><input type="hidden" name="ordering_enabled" value="0"><input type="checkbox" name="ordering_enabled" value="1" class="check mt-0.5" @checked($canOrder && old('ordering_enabled', $r->ordering_enabled)) @disabled(! $canOrder)>
                <span><b class="text-navy">Commande par WhatsApp</b> @unless ($canOrder)<span class="pro">Pro</span>@endunless<span class="block text-sm text-muted">Les clients composent leur commande et l'envoient sur votre WhatsApp. Désactivez pour un menu en consultation seule.</span></span></label>
        </section>

        <section class="card p-6" id="numbering">
            <fieldset class="grid gap-5 disabled:opacity-60" @disabled(! $canOrder)>
            <div>
                <h2 class="flex items-center gap-2 font-extrabold text-navy">Numérotation des commandes @unless ($canOrder)<span class="pro">Pro</span>@endunless</h2>
                <p class="mt-1 text-sm text-muted">Numéro envoyé dans le message WhatsApp et affiché dans vos commandes.</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-3">
                <div>
                    <label class="label" for="order_prefix">Préfixe</label>
                    <input class="input uppercase" id="order_prefix" name="order_prefix" value="{{ old('order_prefix', $r->order_prefix) }}" maxlength="10" placeholder="CMD-">
                    @error('order_prefix')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="order_start">Premier numéro</label>
                    <input class="input" id="order_start" name="order_start" type="number" min="0" max="999999" value="{{ old('order_start', $r->order_start) }}" required>
                    @error('order_start')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="order_digits">Nombre de chiffres</label>
                    <select class="input" id="order_digits" name="order_digits">
                        @foreach (range(1, 6) as $d)<option value="{{ $d }}" @selected(old('order_digits', $r->order_digits) == $d)>{{ $d }} ({{ str_pad('1', $d, '0', STR_PAD_LEFT) }})</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <fieldset>
                    <legend class="label">Remise à zéro</legend>
                    <label class="flex items-center gap-2 text-sm"><input type="radio" name="order_reset" value="daily" class="check" @checked(old('order_reset', $r->order_reset) === 'daily')> Chaque jour</label>
                    <label class="mt-2 flex items-center gap-2 text-sm"><input type="radio" name="order_reset" value="never" class="check" @checked(old('order_reset', $r->order_reset) === 'never')> Jamais (numérotation continue)</label>
                </fieldset>
                <div>
                    <label class="label" for="day_starts_at">La journée commence à</label>
                    <select class="input" id="day_starts_at" name="day_starts_at">
                        @foreach (range(0, 12) as $h)<option value="{{ $h }}" @selected(old('day_starts_at', $r->day_starts_at) == $h)>{{ sprintf('%02d:00', $h) }}</option>@endforeach
                    </select>
                    <p class="hint">Si vous fermez après minuit, choisissez par ex. 05:00 : une commande à 1 h compte encore pour la veille.</p>
                </div>
            </div>
            <p class="rounded-lg bg-soft px-4 py-3 text-sm">Prochaine commande : <b class="text-navy">{{ $r->formatOrderNumber($r->nextOrderNumber()) }}</b>
                @if ($r->order_reset === 'daily') <span class="text-muted">· journée du {{ \Illuminate\Support\Carbon::parse($r->businessDate())->format('d/m/Y') }}</span>@endif</p>
            </fieldset>
        </section>
    </div>

    <div class="grid content-start gap-6">
        <section class="card grid gap-5 p-6">
            <h2 class="font-extrabold text-navy">Apparence</h2>
            <div>
                <label class="label" for="color">Couleur principale</label>
                <div class="flex items-center gap-3">
                    <input type="color" id="color" name="color" value="{{ old('color', $r->color) }}" class="h-11 w-16 cursor-pointer rounded-lg border border-line">
                    <span class="text-sm text-muted">Boutons, onglets et chevalets imprimés</span>
                </div>
                @error('color')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="logo">Logo</label>
                <img id="logo-preview" src="{{ $r->logoUrl() }}" alt="" class="mb-3 size-24 rounded-xl border border-line object-cover" @unless($r->logoUrl()) hidden @endunless>
                <input id="logo" name="logo" type="file" accept="image/*" data-preview="#logo-preview" class="block w-full text-sm file:me-3 file:rounded-lg file:border-0 file:bg-soft file:px-3 file:py-2 file:font-semibold">
                @error('logo')<p class="error">{{ $message }}</p>@enderror
                @if ($r->logoUrl())<label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_logo" value="1" class="check"> Supprimer le logo</label>@endif
            </div>
            <div>
                <label class="label" for="cover">Photo de couverture</label>
                <img id="cover-preview" src="{{ $r->coverUrl() }}" alt="" class="mb-3 aspect-[2/1] w-full rounded-xl object-cover" @unless($r->coverUrl()) hidden @endunless>
                <input id="cover" name="cover" type="file" accept="image/*" data-preview="#cover-preview" class="block w-full text-sm file:me-3 file:rounded-lg file:border-0 file:bg-soft file:px-3 file:py-2 file:font-semibold">
                <p class="hint">Format paysage, affichée en haut du menu.</p>
                @error('cover')<p class="error">{{ $message }}</p>@enderror
                @if ($r->coverUrl())<label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_cover" value="1" class="check"> Supprimer la couverture</label>@endif
            </div>
        </section>

        @include('partials.plan-card', ['r' => $r])

        <button class="btn">Enregistrer les paramètres</button>
    </div>
</form>
@endsection
