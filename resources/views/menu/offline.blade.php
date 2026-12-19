<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $restaurant->name }}</title>
    @vite(['resources/css/menu.css'])
</head>
<body style="--brand: {{ $restaurant->color }}">
    <main class="offline">
        <h1>{{ $restaurant->name }}</h1>
        <h2>{{ __('menu.offline_title') }}</h2>
        <p>{{ __('menu.offline_text') }}</p>
    </main>
</body>
</html>
