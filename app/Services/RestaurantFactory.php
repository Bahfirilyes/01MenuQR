<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\User;
use App\Support\WhatsApp;
use Illuminate\Support\Facades\DB;

/** Crée un compte restaurateur + son restaurant (inscription libre ou création par l'admin). */
class RestaurantFactory
{
    /**
     * @param  array{restaurant:string,name:string,email:string,password:string,whatsapp:?string,plan?:string,expires_at?:?string}  $data
     */
    public function create(array $data): Restaurant
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $restaurant = new Restaurant([
                'name' => $data['restaurant'],
                'slug' => Restaurant::uniqueSlug($data['restaurant']),
                'whatsapp' => WhatsApp::normalize($data['whatsapp'] ?? null),
                'phone' => $data['whatsapp'] ?? null,
                'locales' => ['fr', 'ar'],
                'default_locale' => 'fr',
                'plan' => $data['plan'] ?? config('menuqr.trial_plan', 'essentiel'),
                'expires_at' => array_key_exists('expires_at', $data)
                    ? $data['expires_at']
                    : now()->addDays(config('menuqr.trial_days'))->toDateString(),
            ]);
            $restaurant->owner()->associate($user)->save();

            return $restaurant;
        });
    }
}
