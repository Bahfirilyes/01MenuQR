<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Chevalets QR · {{ $restaurant->name }}</title>
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,800|cairo:700&display=swap" rel="stylesheet">
    <style>
        @page { size: A4; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Plus Jakarta Sans', sans-serif; color: #111; background: #eee; }
        .bar { padding: 16px; text-align: center; font-size: 14px; }
        .bar button { font: inherit; font-weight: 700; padding: 10px 18px; border: 0; border-radius: 8px; background: #008cd9; color: #fff; cursor: pointer; }
        .sheet { display: grid; grid-template-columns: repeat(2, 90mm); gap: 8mm; justify-content: center; padding: 8mm 0; }
        .card { height: 128mm; background: #fff; border: 1px dashed #bbb; border-radius: 4mm; padding: 9mm 8mm; display: flex; flex-direction: column; align-items: center; text-align: center; break-inside: avoid; border-top: 6mm solid {{ $restaurant->color }}; }
        .logo { height: 14mm; width: auto; margin-bottom: 3mm; }
        .name { font-weight: 800; font-size: 18pt; line-height: 1.1; }
        .qr { width: 52mm; margin: 6mm 0 4mm; }
        .qr svg { width: 100%; height: auto; display: block; }
        .scan { font-weight: 800; font-size: 13pt; }
        .scan-ar { font-family: 'Cairo', sans-serif; font-size: 13pt; }
        .table { margin-top: auto; font-weight: 800; font-size: 16pt; padding: 2mm 6mm; border-radius: 99px; background: {{ $restaurant->color }}; color: #fff; }
        @media print { body { background: #fff; } .bar { display: none; } .sheet { padding: 0; } }
    </style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Imprimer</button> &nbsp; Format A4, 4 chevalets par page. Découpez en suivant les pointillés.</div>
<div class="sheet">
@foreach ($cards as $c)
    <div class="card">
        @if ($restaurant->logoUrl())<img class="logo" src="{{ $restaurant->logoUrl() }}" alt="">@endif
        <div class="name">{{ $restaurant->name }}</div>
        <div class="qr">{!! $c['svg'] !!}</div>
        <div class="scan">Scannez pour voir le menu</div>
        @if (in_array('ar', $restaurant->locales))<div class="scan-ar" dir="rtl">امسح الرمز لعرض القائمة</div>@endif
        @if ($c['label'])<div class="table">{{ $c['label'] }}</div>@endif
    </div>
@endforeach
</div>
</body>
</html>
