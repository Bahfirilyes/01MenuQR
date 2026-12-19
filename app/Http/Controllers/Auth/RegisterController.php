<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\RestaurantFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function __construct()
    {
        abort_unless(config('menuqr.registration'), 404);
    }

    public function show()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'restaurant' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'whatsapp' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = app(RestaurantFactory::class)->create([
            'restaurant' => $data['restaurant'],
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'whatsapp' => $data['whatsapp'],
        ])->owner;

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Bienvenue ! Ajoutez vos catégories et vos plats pour publier votre menu.');
    }
}
