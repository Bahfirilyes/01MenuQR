<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    public function create(Request $request)
    {
        if ($full = $this->itemsFull()) {
            return $full;
        }
        $categories = $this->restaurant()->categories()->get();
        if ($categories->isEmpty()) {
            return redirect()->route('menu.index')->with('error', 'Créez d\'abord une catégorie.');
        }

        return view('dashboard.item-form', [
            'item' => new Item(['category_id' => $request->integer('category') ?: $categories->first()->id, 'is_available' => true]),
            'categories' => $categories,
        ]);
    }

    public function store(Request $request, ImageService $images)
    {
        if ($full = $this->itemsFull()) {
            return $full;
        }
        $data = $this->validated($request);
        $r = $this->restaurant();

        $item = new Item($this->attributes($request, $data));
        $item->restaurant()->associate($r);
        $item->position = (int) $r->items()->where('category_id', $data['category_id'])->max('position') + 1;
        if ($request->hasFile('image')) {
            $item->image_path = $images->store($request->file('image'), "restaurants/{$r->id}/items", 800, 600);
        }
        $item->save();

        return redirect()->route('menu.index')->withFragment('cat-'.$item->category_id)->with('status', 'Plat ajouté.');
    }

    public function edit(Item $item)
    {
        $this->own($item);

        return view('dashboard.item-form', ['item' => $item, 'categories' => $this->restaurant()->categories()->get()]);
    }

    public function update(Request $request, Item $item, ImageService $images)
    {
        $this->own($item);
        $data = $this->validated($request);

        $item->fill($this->attributes($request, $data));
        if ($request->hasFile('image')) {
            $item->image_path = $images->store($request->file('image'), "restaurants/{$item->restaurant_id}/items", 800, 600, $item->image_path);
        } elseif ($request->boolean('remove_image')) {
            $images->delete($item->image_path);
            $item->image_path = null;
        }
        $item->save();

        return redirect()->route('menu.index')->withFragment('cat-'.$item->category_id)->with('status', 'Plat mis à jour.');
    }

    public function destroy(Item $item, ImageService $images)
    {
        $this->own($item);
        $images->delete($item->image_path);
        $item->delete();

        return back()->with('status', 'Plat supprimé.');
    }

    /** Bascule rapide disponible / épuisé depuis la liste. */
    public function toggle(Item $item)
    {
        $this->own($item);
        $item->update(['is_available' => ! $item->is_available]);

        return back();
    }

    private function validated(Request $request): array
    {
        return $request->validate(
            $this->translatedRules('name', 120)
            + $this->translatedRules('description', 300, false)
            + [
                'category_id' => ['required', Rule::exists('categories', 'id')->where('restaurant_id', $this->restaurant()->id)],
                'price' => ['required', 'integer', 'min:0', 'max:10000000'],
                'image' => ['nullable', 'image', 'max:8192'],
                'is_available' => ['boolean'],
                'is_featured' => ['boolean'],
                'remove_image' => ['boolean'],
            ],
            [], ['price' => 'prix', 'category_id' => 'catégorie']
        );
    }

    private function attributes(Request $request, array $data): array
    {
        return [
            'category_id' => $data['category_id'],
            'name' => $this->cleanTranslations($data['name']),
            'description' => $this->cleanTranslations($data['description'] ?? []),
            'price' => $data['price'],
            'is_available' => $request->boolean('is_available'),
            'is_featured' => $request->boolean('is_featured'),
        ];
    }

    /** Redirection si la formule ne permet plus d'ajouter de plat. */
    private function itemsFull()
    {
        $r = $this->restaurant();
        if ($r->hasRoomFor('max_items', $r->items()->count())) {
            return null;
        }

        return redirect()->route('menu.index')->with('error',
            "Votre formule {$r->planName()} est limitée à {$r->limit('max_items')} plats. Passez à la formule Pro pour en ajouter davantage.");
    }
}
