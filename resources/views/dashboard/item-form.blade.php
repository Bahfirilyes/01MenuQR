@extends('layouts.app', ['title' => $item->exists ? 'Modifier un plat' : 'Nouveau plat'])
@section('content')
<a href="{{ route('menu.index') }}" class="text-sm font-semibold text-muted hover:text-navy">← Menu</a>
<h1 class="mt-2 text-3xl font-extrabold text-navy">{{ $item->exists ? $item->tr('name', $restaurant->default_locale) : 'Nouveau plat' }}</h1>

<form method="post" enctype="multipart/form-data" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" class="mt-8 grid gap-6 lg:grid-cols-3">
    @csrf
    @if ($item->exists) @method('put') @endif

    <div class="card grid gap-6 p-6 lg:col-span-2">
        @include('partials.tr-fields', ['field' => 'name', 'label' => 'Nom du plat', 'values' => $item->name ?? [], 'required' => true, 'max' => 120])
        @include('partials.tr-fields', ['field' => 'description', 'label' => 'Description (facultatif)', 'values' => $item->description ?? [], 'textarea' => true, 'max' => 300])
    </div>

    <div class="grid content-start gap-6">
        <div class="card grid gap-5 p-6">
            <div>
                <label class="label" for="category_id">Catégorie</label>
                <select class="input" id="category_id" name="category_id">
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $item->category_id) == $c->id)>{{ $c->tr('name', $restaurant->default_locale) }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="price">Prix (DA)</label>
                <input class="input" id="price" name="price" type="number" min="0" step="1" inputmode="numeric" value="{{ old('price', $item->price) }}" required>
                @error('price')<p class="error">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="hidden" name="is_available" value="0"><input type="checkbox" name="is_available" value="1" class="check" @checked(old('is_available', $item->is_available))> Disponible</label>
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="hidden" name="is_featured" value="0"><input type="checkbox" name="is_featured" value="1" class="check" @checked(old('is_featured', $item->is_featured))> Mettre en avant (recommandé)</label>
        </div>

        <div class="card p-6">
            <label class="label" for="image">Photo</label>
            <img id="img-preview" src="{{ $item->imageUrl() }}" alt="" class="mb-3 aspect-[4/3] w-full rounded-lg object-cover" @unless($item->imageUrl()) hidden @endunless>
            <input class="block w-full text-sm file:me-3 file:rounded-lg file:border-0 file:bg-soft file:px-3 file:py-2 file:font-semibold" id="image" name="image" type="file" accept="image/*" data-preview="#img-preview">
            <p class="hint">JPG, PNG ou WebP, 8 Mo max. L'image est recadrée en 4:3 et allégée automatiquement.</p>
            @error('image')<p class="error">{{ $message }}</p>@enderror
            @if ($item->imageUrl())
                <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1" class="check"> Supprimer la photo</label>
            @endif
        </div>

        <div class="flex flex-wrap gap-2">
            <button class="btn flex-1">{{ $item->exists ? 'Enregistrer' : 'Ajouter le plat' }}</button>
            <a class="btn btn-line" href="{{ route('menu.index') }}">Annuler</a>
        </div>
    </div>
</form>

@if ($item->exists)
    <form method="post" action="{{ route('items.destroy', $item) }}" class="mt-8" data-confirm="Supprimer ce plat ?">
        @csrf @method('delete')<button class="btn btn-danger">Supprimer ce plat</button>
    </form>
@endif
@endsection
