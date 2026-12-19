<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /** Page « Menu » : catégories et leurs plats. */
    public function index()
    {
        $categories = $this->restaurant()->categories()->with('items')->get();

        return view('dashboard.menu', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->translatedRules('name', 80));
        $r = $this->restaurant();

        $r->categories()->create([
            'name' => $this->cleanTranslations($data['name']),
            'position' => (int) $r->categories()->max('position') + 1,
        ]);

        return back()->with('status', 'Catégorie ajoutée.');
    }

    public function update(Request $request, Category $category)
    {
        $this->own($category);
        $data = $request->validate($this->translatedRules('name', 80) + ['is_active' => ['boolean']]);

        $category->update([
            'name' => $this->cleanTranslations($data['name']),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Catégorie mise à jour.');
    }

    public function destroy(Category $category)
    {
        $this->own($category);
        $category->items->each(fn ($item) => app(\App\Services\ImageService::class)->delete($item->image_path));
        $category->delete();

        return back()->with('status', 'Catégorie supprimée avec ses plats.');
    }

    /** Monte ou descend une catégorie d'un cran. */
    public function move(Request $request, Category $category)
    {
        $this->own($category);
        $list = $this->restaurant()->categories()->get()->values();
        $i = $list->search(fn ($c) => $c->id === $category->id);
        $j = $request->input('dir') === 'up' ? $i - 1 : $i + 1;

        if ($j >= 0 && $j < $list->count()) {
            $tmp = $list[$i];
            $list[$i] = $list[$j];
            $list[$j] = $tmp;
            $list->each(fn ($c, $pos) => $c->update(['position' => $pos]));
        }

        return back();
    }
}
