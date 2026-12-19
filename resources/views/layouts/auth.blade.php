<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · MenuQR</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon.png').'?v=3' }}">
    <link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png').'?v=3' }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-navy">
<div class="min-h-screen grid lg:grid-cols-2">
    <section class="hidden lg:flex flex-col justify-between p-12 text-white bg-[radial-gradient(60%_60%_at_70%_40%,rgba(0,140,217,.35),transparent_70%)]">
        <div class="flex items-center gap-2"><img src="{{ asset('img/logo-qr-white.png').'?v=3' }}" alt="" width="66" height="40" class="h-10 w-auto"><b class="text-lg">MenuQR</b></div>
        <div>
            <h1 class="text-4xl font-extrabold leading-tight text-balance">Votre carte sur le téléphone de vos clients, modifiable à tout moment.</h1>
            <p class="mt-4 max-w-md text-lg text-[#b9c8de]">Plats, prix et photos en français, arabe et anglais. Commandes reçues sur WhatsApp.</p>
        </div>
        <p class="text-sm text-[#8ea3c4]">Une solution {{ config('menuqr.vendor_name') }}</p>
    </section>
    <section class="flex items-center justify-center bg-white p-6 sm:p-12">
        <div class="w-full max-w-md">
            <div class="lg:hidden mb-8 flex items-center gap-2"><img src="{{ asset('img/logo-qr.png').'?v=3' }}" alt="" width="66" height="40" class="h-10 w-auto"><b class="text-lg text-navy">MenuQR</b></div>
            @yield('content')
        </div>
    </section>
</div>
</body>
</html>
