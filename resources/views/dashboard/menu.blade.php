@extends('layouts.app', ['title' => 'Menu'])
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl font-extrabold text-navy">Menu</h1>
        @php($nItems = $categories->sum(fn ($c) => $c->items->count()))
        @php($maxItems = $restaurant->limit('max_items'))
        <p class="mt-1 text-muted">{{ $categories->count() }} catégories · {{ $nItems }}{{ $maxItems ? ' / '.$maxItems : '' }} plats</p>
    </div>
    @if ($categories->isNotEmpty() && $restaurant->hasRoomFor('max_items', $nItems))
        <a class="btn" href="{{ route('items.create') }}">Ajouter un plat</a>
    @endif
</div>
@unless ($restaurant->hasRoomFor('max_items', $nItems))
    <div class="locked mt-6 flex flex-wrap items-center gap-x-2"><span class="pro">Pro</span> Vous avez atteint les {{ $maxItems }} plats de la formule {{ $restaurant->planName() }}. Passez à la formule Pro pour un menu sans limite. <a href="{{ route('settings.edit') }}#plan" class="font-bold underline">Voir mon abonnement</a></div>
@endunless

<details class="card mt-8 p-6" {{ $categories->isEmpty() || $errors->has('name.*') ? 'open' : '' }}>
    <summary class="cursor-pointer font-extrabold text-navy">Nouvelle catégorie</summary>
    <form method="post" action="{{ route('categories.store') }}" class="mt-5 grid gap-4">
        @csrf
        @include('partials.tr-fields', ['field' => 'name', 'label' => 'Nom de la catégorie', 'values' => [], 'required' => true, 'max' => 80])
        <div><button class="btn">Ajouter la catégorie</button></div>
    </form>
</details>

@foreach ($categories as $cat)
    <section id="cat-{{ $cat->id }}" class="card mt-6 overflow-hidden scroll-mt-6">
        <header class="flex flex-wrap items-center gap-3 border-b border-line px-6 py-4">
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-extrabold text-navy">{{ $cat->tr('name', $restaurant->default_locale) }}
                    @unless ($cat->is_active)<span class="pill ms-2 bg-soft text-muted">Masquée</span>@endunless
                </h2>
                <p class="text-sm text-muted">{{ collect($cat->name)->except($restaurant->default_locale)->implode(' · ') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @foreach (['up' => '↑', 'down' => '↓'] as $dir => $sym)
                    <form method="post" action="{{ route('categories.move', $cat) }}">@csrf<input type="hidden" name="dir" value="{{ $dir }}">
                        <button class="btn btn-line btn-sm" aria-label="{{ $dir === 'up' ? 'Monter' : 'Descendre' }}" @disabled(($dir === 'up' && $loop->parent->first) || ($dir === 'down' && $loop->parent->last))>{{ $sym }}</button>
                    </form>
                @endforeach
                @if ($restaurant->hasRoomFor('max_items', $nItems))<a class="btn btn-sm" href="{{ route('items.create', ['category' => $cat->id]) }}">Ajouter un plat</a>@endif
            </div>
        </header>

        <details class="border-b border-line px-6 py-3 text-sm">
            <summary class="cursor-pointer font-semibold text-brand">Modifier la catégorie</summary>
            <form method="post" action="{{ route('categories.update', $cat) }}" class="mt-4 grid gap-4">
                @csrf @method('put')
                @include('partials.tr-fields', ['field' => 'name', 'label' => 'Nom', 'values' => $cat->name, 'required' => true, 'max' => 80])
                <label class="flex items-center gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="check" @checked($cat->is_active)> Visible sur le menu</label>
                <div class="flex flex-wrap gap-2"><button class="btn btn-sm">Enregistrer</button></div>
            </form>
            <form method="post" action="{{ route('categories.destroy', $cat) }}" class="mt-3" data-confirm="Supprimer cette catégorie et ses {{ $cat->items->count() }} plats ?">
                @csrf @method('delete')<button class="btn btn-danger btn-sm">Supprimer la catégorie</button>
            </form>
        </details>

        @forelse ($cat->items as $item)
            <div class="flex items-center gap-4 px-6 py-3 {{ $loop->first ? '' : 'border-t border-line' }}">
                @if ($item->imageUrl())
                    <img src="{{ $item->imageUrl() }}" alt="" class="size-14 shrink-0 rounded-lg object-cover">
                @else
                    <div class="size-14 shrink-0 rounded-lg bg-soft"></div>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-ink">{{ $item->tr('name', $restaurant->default_locale) }}
                        @if ($item->is_featured)<span class="pill ms-1 bg-amber-100 text-amber-800">Recommandé</span>@endif
                        @unless ($item->is_available)<span class="pill ms-1 bg-red-50 text-red-700">Épuisé</span>@endunless
                    </p>
                    <p class="truncate text-sm text-muted">{{ $item->tr('description', $restaurant->default_locale) }}</p>
                </div>
                <b class="whitespace-nowrap text-navy">{{ \App\Support\Money::format($item->price, 'fr') }}</b>
                <div class="flex shrink-0 gap-2">
                    <form method="post" action="{{ route('items.toggle', $item) }}">@csrf
                        <button class="btn btn-line btn-sm" title="Basculer disponible / épuisé">{{ $item->is_available ? 'Épuisé' : 'Disponible' }}</button>
                    </form>
                    <a class="btn btn-line btn-sm" href="{{ route('items.edit', $item) }}">Modifier</a>
                </div>
            </div>
        @empty
            <p class="px-6 py-5 text-sm text-muted">Aucun plat dans cette catégorie.</p>
        @endforelse
    </section>
@endforeach
@endsection
