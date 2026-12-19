<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\MenuView;
use App\Models\Restaurant;
use App\Support\Money;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Menu public consulté par les clients après le scan du QR code. */
class MenuController extends Controller
{
    public function show(Request $request, Restaurant $restaurant)
    {
        $locale = $this->locale($request, $restaurant);

        if (! $restaurant->isOnline()) {
            return response()->view('menu.offline', compact('restaurant'), 503);
        }

        // table scannée (?t=) puis mémorisée pour la suite de la visite
        $table = $this->table($request, $restaurant, $request->query('t'));

        // une vue comptée par visiteur et par jour
        $key = 'viewed.'.$restaurant->id.'.'.now()->toDateString();
        if (! $request->session()->has($key)) {
            MenuView::record($restaurant);
            $request->session()->put($key, true);
        }

        $categories = $restaurant->categories()
            ->where('is_active', true)
            ->with('items')
            ->get()
            ->filter(fn ($c) => $c->items->isNotEmpty());

        // thème : celui du restaurant, ou un aperçu (?theme=) pour son propriétaire / l'admin
        $themes = config('menuqr.themes');
        $active = $restaurant->activeTheme();
        $theme = $active;
        $user = $request->user();
        if ($request->filled('theme') && isset($themes[$request->query('theme')])
            && $user && ($user->isAdmin() || $user->id === $restaurant->user_id)) {
            $theme = $request->query('theme');
        }

        return view('menu.show', [
            'restaurant' => $restaurant,
            'theme' => $theme,
            'themeFonts' => $themes[$theme][$locale === 'ar' ? 'fonts_ar' : 'fonts'],
            'preview' => $theme !== $active,
            'previewLocked' => ! $restaurant->planAllowsTheme($theme),
            'categories' => $categories,
            'featured' => $categories->flatMap->items->where('is_featured', true)->where('is_available', true)->values(),
            'table' => $table,
            'tables' => $table ? collect() : $restaurant->tables()->get(['label', 'code']),
            'locale' => $locale,
            'locales' => $restaurant->activeLocales(),
            'canOrder' => $restaurant->canTakeOrders(),
            'branding' => $restaurant->allows('branding'),
        ]);
    }

    public function order(Request $request, Restaurant $restaurant)
    {
        abort_unless($restaurant->isOnline() && $restaurant->canTakeOrders(), 403);
        $locale = $this->locale($request, $restaurant);

        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.id' => ['required', 'integer'],
            'lines.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
            'note' => ['nullable', 'string', 'max:500'],
            't' => ['nullable', 'string', 'max:12'],
        ]);

        $items = $restaurant->items()->where('is_available', true)
            ->whereIn('id', collect($data['lines'])->pluck('id'))->get()->keyBy('id');

        $lines = collect($data['lines'])
            ->filter(fn ($l) => $items->has($l['id']))
            ->groupBy('id')
            ->map(function ($group, $id) use ($items, $locale, $restaurant) {
                $item = $items[$id];

                return [
                    'item_id' => $item->id,
                    'name' => $item->tr('name', $locale, $restaurant->default_locale),
                    'qty' => min(50, $group->sum('qty')),
                    'price' => $item->price,
                ];
            })->values();

        if ($lines->isEmpty()) {
            return response()->json(['message' => __('menu.cart_unavailable')], 422);
        }

        // la table est obligatoire dès que le restaurant en a créé
        $table = $this->table($request, $restaurant, $data['t'] ?? null);
        if (! $table && $restaurant->tables()->exists()) {
            return response()->json(['message' => __('menu.table_required'), 'need_table' => true], 422);
        }

        $total = $lines->sum(fn ($l) => $l['qty'] * $l['price']);

        // numéro de commande réservé sous verrou : pas de doublon si deux clients commandent en même temps
        $order = DB::transaction(function () use ($restaurant, $table, $lines, $total, $data, $locale) {
            $r = Restaurant::whereKey($restaurant->id)->lockForUpdate()->first();
            $number = $r->nextOrderNumber();

            return $r->orders()->create([
                'dining_table_id' => $table?->id,
                'business_date' => $r->businessDate(),
                'number' => $number,
                'reference' => $r->formatOrderNumber($number),
                'lines' => $lines->all(),
                'total' => $total,
                'note' => $data['note'] ?? null,
                'locale' => $locale,
            ]);
        });

        $text = collect([
            __('menu.wa_title', ['n' => $order->reference]),
            ...($table ? [__('menu.table').' : '.$table->label] : []),
            '',
            ...$lines->map(fn ($l) => $l['qty'].' × '.$l['name'].' — '.Money::format($l['qty'] * $l['price'])),
            '',
            __('menu.total').' : '.Money::format($total),
            ...(! empty($data['note']) ? ['', __('menu.note').' : '.$data['note']] : []),
        ])->implode("\n");

        return response()->json(['url' => WhatsApp::link($restaurant->whatsapp, $text)]);
    }

    /** Table demandée (code), sinon celle mémorisée en session pour ce restaurant. */
    private function table(Request $request, Restaurant $restaurant, ?string $code): ?DiningTable
    {
        $key = 'menu_table.'.$restaurant->id;

        if ($code && ($table = $restaurant->tables()->where('code', $code)->first())) {
            $request->session()->put($key, $table->code);

            return $table;
        }

        $saved = $request->session()->get($key);
        $table = $saved ? $restaurant->tables()->where('code', $saved)->first() : null;
        if ($saved && ! $table) {
            $request->session()->forget($key);
        }

        return $table;
    }

    /** Langue du menu : ?lang=, puis choix mémorisé, puis langue par défaut du restaurant. */
    private function locale(Request $request, Restaurant $restaurant): string
    {
        $allowed = $restaurant->activeLocales();
        $default = $restaurant->activeDefaultLocale();
        $key = 'menu_lang.'.$restaurant->id;
        $locale = $request->query('lang');

        if (in_array($locale, $allowed, true)) {
            $request->session()->put($key, $locale);
        } else {
            $locale = $request->session()->get($key);
            if (! in_array($locale, $allowed, true)) {
                $locale = $default;
            }
        }

        app()->setLocale($locale);

        return $locale;
    }
}
