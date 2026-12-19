<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\ImageService;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('dashboard.settings');
    }

    public function update(Request $request, ImageService $images)
    {
        $r = $this->restaurant();
        $locales = $r->planLocales();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:80', 'alpha_dash:ascii', Rule::unique('restaurants', 'slug')->ignore($r->id)],
            'tagline' => ['array'],
            'tagline.*' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:190'],
            'wilaya' => ['nullable', 'string', 'max:60'],
            'opening_hours' => ['nullable', 'string', 'max:190'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme' => ['required', Rule::in(array_filter(array_keys(config('menuqr.themes')), fn ($t) => $r->planAllowsTheme($t)))],
            'locales' => ['required', 'array', 'min:1'],
            'locales.*' => [Rule::in($locales)],
            'default_locale' => ['required', Rule::in($request->input('locales', []))],
            'ordering_enabled' => ['boolean'],
            'order_prefix' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-_#\/]*$/'],
            'order_start' => [$r->allows('ordering') ? 'required' : 'nullable', 'integer', 'min:0', 'max:999999'],
            'order_digits' => [$r->allows('ordering') ? 'required' : 'nullable', 'integer', 'min:1', 'max:6'],
            'order_reset' => [$r->allows('ordering') ? 'required' : 'nullable', Rule::in(['daily', 'never'])],
            'day_starts_at' => [$r->allows('ordering') ? 'required' : 'nullable', 'integer', 'min:0', 'max:12'],
            'logo' => ['nullable', 'image', 'max:5120'],
            'cover' => ['nullable', 'image', 'max:8192'],
            'remove_logo' => ['boolean'],
            'remove_cover' => ['boolean'],
        ], [
            'default_locale.in' => 'La langue par défaut doit faire partie des langues activées.',
            'theme.in' => 'Ce thème est inclus dans la formule Pro.',
            'locales.*.in' => 'Cette langue est incluse dans la formule Pro.',
            'order_prefix.regex' => 'Le préfixe ne peut contenir que des lettres, chiffres et les signes - _ # /.',
        ], [
            'order_prefix' => 'préfixe', 'order_start' => 'numéro de départ', 'order_digits' => 'nombre de chiffres',
            'day_starts_at' => 'heure de début de journée',
        ]);

        $r->fill([
            'name' => $data['name'],
            'slug' => strtolower($data['slug']),
            'tagline' => $this->cleanTranslations($data['tagline'] ?? []),
            'phone' => $data['phone'] ?? null,
            'whatsapp' => WhatsApp::normalize($data['whatsapp'] ?? null),
            'address' => $data['address'] ?? null,
            'wilaya' => $data['wilaya'] ?? null,
            'opening_hours' => $data['opening_hours'] ?? null,
            'color' => strtolower($data['color']),
            'theme' => $data['theme'],
            'locales' => array_values(array_intersect($locales, $data['locales'])),
            'default_locale' => $data['default_locale'],
        ]);

        // commande WhatsApp et numérotation : formule Pro uniquement (sinon on garde les réglages existants)
        if ($r->allows('ordering')) {
            $r->fill([
                'ordering_enabled' => $request->boolean('ordering_enabled'),
                'order_prefix' => strtoupper(trim($data['order_prefix'] ?? '')),
                'order_start' => $data['order_start'],
                'order_digits' => $data['order_digits'],
                'order_reset' => $data['order_reset'],
                'day_starts_at' => $data['day_starts_at'],
            ]);
        }

        if ($request->hasFile('logo')) {
            $r->logo_path = $images->store($request->file('logo'), "restaurants/{$r->id}", 400, 400, $r->logo_path);
        } elseif ($request->boolean('remove_logo')) {
            $images->delete($r->logo_path);
            $r->logo_path = null;
        }
        if ($request->hasFile('cover')) {
            $r->cover_path = $images->store($request->file('cover'), "restaurants/{$r->id}", 1400, 700, $r->cover_path);
        } elseif ($request->boolean('remove_cover')) {
            $images->delete($r->cover_path);
            $r->cover_path = null;
        }

        $r->save();

        return back()->with('status', 'Paramètres enregistrés.');
    }
}
