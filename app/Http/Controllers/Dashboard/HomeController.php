<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Support\Carbon;

class HomeController extends Controller
{
    public function __invoke()
    {
        $r = $this->restaurant();
        $from = now()->subDays(13)->startOfDay();

        $views = $r->views()->where('day', '>=', $from->toDateString())->pluck('views', 'day')
            ->mapWithKeys(fn ($v, $d) => [Carbon::parse($d)->toDateString() => $v]);
        $orders = $r->orders()->where('created_at', '>=', $from)->get();

        $days = collect(range(13, 0))->map(function ($i) use ($views, $orders) {
            $d = now()->subDays($i)->toDateString();

            return [
                'date' => Carbon::parse($d),
                'views' => (int) ($views[$d] ?? 0),
                'orders' => $orders->filter(fn ($o) => $o->created_at->toDateString() === $d)->count(),
            ];
        });

        $top = $r->orders()->where('created_at', '>=', now()->subDays(30))->get()
            ->flatMap(fn ($o) => $o->lines)
            ->groupBy('name')
            ->map(fn ($lines, $name) => ['name' => $name, 'qty' => collect($lines)->sum('qty')])
            ->sortByDesc('qty')->take(5)->values();

        return view('dashboard.home', [
            'days' => $days,
            'viewsToday' => $days->last()['views'],
            'views7' => $days->slice(7)->sum('views'),
            'orders7' => $days->slice(7)->sum('orders'),
            'revenue7' => $orders->filter(fn ($o) => $o->created_at->gte(now()->subDays(6)->startOfDay()))->sum('total'),
            'top' => $top,
            'counts' => [
                'categories' => $r->categories()->count(),
                'items' => $r->items()->count(),
                'tables' => $r->tables()->count(),
            ],
            'fullStats' => $r->allows('stats'),
            'lastOrders' => $r->orders()->with('table')->latest('created_at')->limit(6)->get(),
        ]);
    }
}
