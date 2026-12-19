<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/** Réserve l'espace restaurant aux comptes qui possèdent un restaurant. */
class EnsureRestaurant
{
    public function handle(Request $request, Closure $next): Response
    {
        $restaurant = $request->user()?->restaurant;

        abort_unless($restaurant, 403, 'Aucun restaurant associé à ce compte.');

        $request->attributes->set('restaurant', $restaurant);
        View::share('restaurant', $restaurant);

        return $next($request);
    }
}
