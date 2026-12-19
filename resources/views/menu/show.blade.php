@php
    use App\Support\Money;
    $rtl = $locale === 'ar';
    $fb = $restaurant->activeDefaultLocale();
    $name = fn ($m, $f = 'name') => $m->tr($f, $locale, $fb);
    $cartItems = $categories->flatMap->items->where('is_available', true)
        ->mapWithKeys(fn ($i) => [$i->id => ['name' => $name($i), 'price' => $i->price]]);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ $restaurant->color }}">
    <title>{{ $restaurant->name }} · Menu</title>
    <meta name="description" content="{{ $restaurant->tr('tagline', $locale, $fb) ?: $restaurant->name }}">
    <meta property="og:title" content="{{ $restaurant->name }}">
    @if ($restaurant->coverUrl())<meta property="og:image" content="{{ $restaurant->coverUrl() }}">@endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family={{ $themeFonts }}&display=swap" rel="stylesheet">
    @vite(['resources/css/menu.css', 'resources/js/menu.js'])
</head>
<body class="t-{{ $theme }}" style="--brand: {{ $restaurant->color }}">
@if ($preview)
    <div class="preview-bar">Aperçu : thème {{ config('menuqr.themes.'.$theme.'.name') }}{{ $previewLocked ? ' · inclus dans la formule Pro' : '' }}</div>
@endif

<header class="hero">
    @if ($restaurant->coverUrl())
        <img class="cover" src="{{ $restaurant->coverUrl() }}" alt="" fetchpriority="high">
    @endif
    @if (count($locales) > 1)
        <nav class="langs" aria-label="Langue">
            @foreach ($locales as $l)
                <a href="?{{ http_build_query(array_filter(['lang' => $l, 't' => $table?->code, 'theme' => $preview ? $theme : null])) }}" @class(['on' => $l === $locale]) hreflang="{{ $l }}" lang="{{ $l }}">{{ ['fr' => 'FR', 'ar' => 'ع', 'en' => 'EN'][$l] ?? strtoupper($l) }}</a>
            @endforeach
        </nav>
    @endif
</header>

<section class="ident">
    @if ($restaurant->logoUrl())
        <img class="logo" src="{{ $restaurant->logoUrl() }}" alt="">
    @else
        <span class="logo logo-txt" aria-hidden="true">{{ mb_substr($restaurant->name, 0, 1) }}</span>
    @endif
    <div>
        <h1>{{ $restaurant->name }}</h1>
        @if ($t = $restaurant->tr('tagline', $locale, $fb))<p class="tagline">{{ $t }}</p>@endif
    </div>
    @if ($table)<span class="table-chip">{{ $table->label }}</span>@endif
</section>

@if ($categories->isEmpty())
    <p class="empty">{{ __('menu.empty') }}</p>
@else
    <div class="tools">
        <label class="search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            <span class="sr">{{ __('menu.search') }}</span>
            <input type="search" id="q" placeholder="{{ __('menu.search') }}" autocomplete="off">
        </label>
        <nav class="cats" id="cats">
            @foreach ($categories as $c)
                <a href="#c{{ $c->id }}" data-cat="c{{ $c->id }}">{{ $name($c) }}</a>
            @endforeach
        </nav>
    </div>

    <main id="menu">
        @if ($featured->isNotEmpty())
            <section class="featured" data-section>
                <h2>{{ __('menu.featured') }}</h2>
                <div class="rail">
                    @foreach ($featured as $i)
                        <article class="fcard" data-item="{{ $i->id }}" data-search="{{ mb_strtolower($name($i).' '.$name($i, 'description')) }}">
                            @if ($i->imageUrl())<img src="{{ $i->imageUrl() }}" alt="" loading="lazy">@endif
                            <div class="fbody">
                                <h3>{{ $name($i) }}</h3>
                                <div class="row"><b class="price">{{ Money::format($i->price, $locale) }}</b>
                                    @if ($canOrder)<button type="button" class="add" data-add="{{ $i->id }}" aria-label="{{ __('menu.add') }} {{ $name($i) }}">+</button>@endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @foreach ($categories as $c)
            <section class="cat" id="c{{ $c->id }}" data-section>
                <h2>{{ $name($c) }}</h2>
                @foreach ($c->items as $i)
                    <article @class(['item', 'off' => ! $i->is_available]) data-search="{{ mb_strtolower($name($i).' '.$name($i, 'description')) }}">
                        <div class="txt">
                            <h3>{{ $name($i) }}</h3>
                            @if ($d = $name($i, 'description'))<p>{{ $d }}</p>@endif
                            <div class="meta">
                                <b class="price">{{ Money::format($i->price, $locale) }}</b>
                                @unless ($i->is_available)<span class="out">{{ __('menu.sold_out') }}</span>@endunless
                            </div>
                        </div>
                        @if ($i->imageUrl() || ($canOrder && $i->is_available))
                            <div class="pic">
                                @if ($i->imageUrl())<img src="{{ $i->imageUrl() }}" alt="" loading="lazy">@endif
                                @if ($canOrder && $i->is_available)
                                    <button type="button" class="add" data-add="{{ $i->id }}" aria-label="{{ __('menu.add') }} {{ $name($i) }}">+</button>
                                @endif
                            </div>
                        @endif
                    </article>
                @endforeach
            </section>
        @endforeach
        <p class="empty" id="noresults" hidden>{{ __('menu.no_results') }}</p>
    </main>
@endif

<footer class="info">
    <h2>{{ __('menu.info') }}</h2>
    <dl>
        @if ($restaurant->address || $restaurant->wilaya)<dt>{{ __('menu.address') }}</dt><dd>{{ collect([$restaurant->address, $restaurant->wilaya])->filter()->implode(', ') }}</dd>@endif
        @if ($restaurant->opening_hours)<dt>{{ __('menu.hours') }}</dt><dd>{{ $restaurant->opening_hours }}</dd>@endif
        @if ($restaurant->phone)<dt>{{ __('menu.phone') }}</dt><dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $restaurant->phone) }}" dir="ltr">{{ $restaurant->phone }}</a></dd>@endif
    </dl>
    @if ($branding)
        <p class="powered">{{ __('menu.powered') }} · <a href="{{ config('menuqr.vendor_url') }}" target="_blank" rel="noopener">MenuQR par {{ config('menuqr.vendor_name') }}</a></p>
    @endif
</footer>

@if ($canOrder)
    <button type="button" class="cartbar" id="cartbar" hidden>
        <span class="count" id="cartcount">0</span>
        <span>{{ __('menu.view_cart') }}</span>
        <b id="carttotal"></b>
    </button>

    <dialog class="sheet" id="sheet" aria-labelledby="sheet-title">
        <div class="sheet-in">
            <header>
                <h2 id="sheet-title">{{ __('menu.cart') }}@if ($table) · {{ $table->label }}@endif</h2>
                <button type="button" class="x" data-close aria-label="{{ __('menu.close') }}">×</button>
            </header>
            <ul class="lines" id="lines"></ul>
            @if (! $table && $tables->isNotEmpty())
                <label class="tablepick"><span>{{ __('menu.choose_table') }}</span>
                    <select id="tablepick" required>
                        <option value="">{{ __('menu.choose_table_ph') }}</option>
                        @foreach ($tables as $tb)<option value="{{ $tb->code }}">{{ $tb->label }}</option>@endforeach
                    </select>
                </label>
            @endif
            <label class="note"><span>{{ __('menu.note') }}</span>
                <textarea id="note" rows="2" maxlength="500" placeholder="{{ __('menu.note_placeholder') }}"></textarea>
            </label>
            <div class="sum"><span>{{ __('menu.total') }}</span><b id="sheettotal"></b></div>
            <p class="err" id="err" hidden></p>
            <button type="button" class="send" id="send">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm4.5 12.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.8-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg>
                <span>{{ __('menu.send') }}</span>
            </button>
            <p class="hint">{{ __('menu.order_hint') }}</p>
        </div>
    </dialog>

    <script type="application/json" id="menu-data">{!! json_encode([
        'items' => $cartItems,
        'orderUrl' => route('menu.order', $restaurant->slug),
        'table' => $table?->code,
        'lang' => $locale,
        'key' => 'cart.'.$restaurant->id,
        'tableKey' => 'table.'.$restaurant->id,
        'currency' => config('menuqr.currency.'.$locale),
        'csrf' => csrf_token(),
        'i18n' => ['sending' => __('menu.sending'), 'send' => __('menu.send'), 'error' => __('menu.error'), 'tableRequired' => __('menu.table_required'), 'dec' => __('menu.decrease'), 'inc' => __('menu.increase')],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endif
</body>
</html>
