<?php

namespace App\Http\Controllers\AdminApi;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Services\RestaurantFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * API d'administration (contrat commun aux produits 01Solutions) : restaurants.
 * Appelée uniquement par l'admin central, avec le jeton ADMIN_API_TOKEN.
 */
class AccountController extends Controller
{
    private const FILTERS = ['all', 'expiring', 'expired', 'suspended', 'unlimited'];

    /** Description du produit : libellés, formules, durées, champs de formulaire. */
    public function meta()
    {
        return [
            'product' => ['key' => 'menuqr', 'name' => 'MenuQR', 'account' => 'restaurant', 'accounts' => 'restaurants'],
            'delete_warning' => 'Le restaurant, son menu, ses photos et ses commandes seront effacés. Les QR codes imprimés ne fonctionneront plus.',
            'plans' => collect(config('menuqr.plans'))->map(fn ($p) => ['name' => $p['name'], 'tagline' => $p['tagline'] ?? ''])->all(),
            'trial_days' => (int) config('menuqr.trial_days'),
            'trial_plan' => config('menuqr.trial_plan'),
            'login_url' => route('login'),
            'create_fields' => [],
            'plan_fields' => [
                ['key' => 'name', 'label' => 'Nom affiché', 'type' => 'text', 'required' => true],
                ['key' => 'tagline', 'label' => 'Accroche', 'type' => 'text'],
                ['key' => 'max_items', 'label' => 'Plats max', 'type' => 'number', 'nullable' => true, 'placeholder' => 'illimité'],
                ['key' => 'max_tables', 'label' => 'Tables max', 'type' => 'number', 'nullable' => true, 'placeholder' => 'illimité'],
                ['key' => 'locales', 'label' => 'Langues', 'type' => 'multi', 'options' => config('menuqr.locales')],
                ['key' => 'themes', 'label' => 'Thèmes', 'type' => 'multi', 'options' => collect(config('menuqr.themes'))->map->name->all(), 'null_means_all' => true],
                ['key' => 'ordering', 'label' => 'Commande WhatsApp + numérotation', 'type' => 'bool'],
                ['key' => 'stats', 'label' => 'Statistiques détaillées', 'type' => 'bool'],
                ['key' => 'branding', 'label' => 'Mention « MenuQR par … » sur le menu', 'type' => 'bool'],
            ],
            'setting_fields' => [],
        ];
    }

    public function index(Request $request)
    {
        $filter = in_array($request->query('f'), self::FILTERS, true) ? $request->query('f') : 'all';
        $today = now()->toDateString();
        $soon = now()->addDays(config('menuqr.expiring_days', 7))->toDateString();

        $scopes = [
            'all' => fn ($q) => $q,
            'expiring' => fn ($q) => $q->where('is_active', true)->whereBetween('expires_at', [$today, $soon]),
            'expired' => fn ($q) => $q->where('is_active', true)->where('expires_at', '<', $today),
            'suspended' => fn ($q) => $q->where('is_active', false),
            'unlimited' => fn ($q) => $q->whereNull('expires_at'),
        ];
        $counts = collect($scopes)->map(fn ($scope) => $scope(Restaurant::query())->count());

        $page = Restaurant::with('owner')
            ->withCount(['items', 'tables', 'orders as orders_30' => fn ($q) => $q->where('created_at', '>=', now()->subDays(30))])
            ->withSum(['views as views_30' => fn ($q) => $q->where('day', '>=', now()->subDays(30)->toDateString())], 'views')
            ->tap($scopes[$filter])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('slug', 'like', '%'.$request->q.'%')
                ->orWhere('wilaya', 'like', '%'.$request->q.'%')
                ->orWhereHas('owner', fn ($o) => $o->where('email', 'like', '%'.$request->q.'%'))))
            ->when(in_array($filter, ['expiring', 'expired'], true), fn ($q) => $q->orderBy('expires_at'), fn ($q) => $q->latest())
            ->paginate(30);

        return [
            'data' => $page->getCollection()->map(fn (Restaurant $s) => $this->present($s))->values(),
            'counts' => $counts,
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ];
    }

    public function store(Request $request, RestaurantFactory $factory)
    {
        $data = $request->validate([
            'account_name' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'plan' => ['required', Rule::in(array_keys(config('menuqr.plans')))],
            'duration' => ['required', Rule::in(['trial', '1', '3', '6', '12', 'unlimited'])],
        ], [], ['account_name' => 'nom du restaurant', 'name' => 'nom du gérant', 'duration' => 'durée']);

        $password = $this->newPassword();
        $shop = $factory->create([
            'restaurant' => $data['account_name'],
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $password,
            'whatsapp' => $data['whatsapp'] ?? null,
            'plan' => $data['plan'],
            'expires_at' => $this->expiry($data['duration']),
        ]);

        return response()->json(['account' => $this->present($shop->fresh('owner')), 'credentials' => $this->credentials($shop, $password)], 201);
    }

    public function update(Request $request, Restaurant $shop)
    {
        $data = $request->validate([
            'plan' => ['required', Rule::in(array_keys(config('menuqr.plans')))],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['required', 'boolean'],
        ]);
        $shop->update([
            'plan' => $data['plan'],
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => (bool) $data['is_active'],
        ]);

        return ['account' => $this->present($shop->fresh('owner')), 'message' => "« {$shop->name} » mis à jour."];
    }

    /** Prolonge de N mois à partir de l'échéance actuelle (ou d'aujourd'hui si déjà expiré). */
    public function extend(Request $request, Restaurant $shop)
    {
        $months = (int) $request->validate(['months' => ['required', Rule::in(['1', '3', '6', '12', 1, 3, 6, 12])]])['months'];
        $from = $shop->expires_at && $shop->expires_at->isFuture() ? $shop->expires_at->copy() : now();
        $shop->update(['expires_at' => $from->addMonths($months)->toDateString(), 'last_reminder' => null]);

        return ['account' => $this->present($shop->fresh('owner')), 'message' => "« {$shop->name} » prolongé jusqu'au {$shop->expires_at->format('d/m/Y')}."];
    }

    public function resetPassword(Restaurant $shop)
    {
        abort_unless($shop->owner, 404);
        $password = $this->newPassword();
        $shop->owner->update(['password' => $password]);

        return ['credentials' => $this->credentials($shop, $password), 'message' => "Nouveau mot de passe créé pour « {$shop->name} »."];
    }

    /** Lien de connexion à usage unique (2 minutes) vers l'espace du restaurateur. */
    /** Un seul compte (espace client 01Solutions : cartes « Mes produits »). */
    public function show(Restaurant $shop)
    {
        return ['account' => $this->present($shop)];
    }

    /**
     * Lien de connexion signé (2 min, usage unique) au tableau de bord du client.
     * portal=1 : ouvert par le client lui-même depuis son espace 01Solutions (pas de bandeau « mode administrateur »).
     */
    public function impersonate(Request $request, Restaurant $shop)
    {
        abort_unless($shop->owner, 404);
        $params = ['user' => $shop->owner->id, 'n' => Str::random(24)];
        if ($request->boolean('portal')) {
            $params['portal'] = 1;
        }

        return ['url' => URL::temporarySignedRoute('sso', now()->addMinutes(2), $params)];
    }

    public function destroy(Request $request, Restaurant $shop)
    {
        $request->validate(['confirm' => ['required', Rule::in([$shop->slug])]], [
            'confirm.in' => 'Saisissez exactement l\'adresse du menu pour confirmer.',
            'confirm.required' => 'Saisissez l\'adresse du menu pour confirmer.',
        ]);

        $name = $shop->name;
        Storage::disk('public')->deleteDirectory("restaurants/{$shop->id}");
        // le propriétaire est supprimé : restaurant, plats, tables, commandes et statistiques suivent (cascade)
        $shop->owner ? $shop->owner->delete() : $shop->delete();

        return ['message' => "« {$name} » et toutes ses données ont été supprimés."];
    }

    /** Fiche commune à tous les produits. */
    private function present(Restaurant $s): array
    {
        $status = match (true) {
            ! $s->is_active => 'suspended',
            $s->isExpired() => 'expired',
            $s->expiresSoon() => 'expiring',
            default => 'active',
        };

        return [
            'id' => $s->id,
            'name' => $s->name,
            'slug' => $s->slug,
            'owner' => ['name' => $s->owner?->name, 'email' => $s->owner?->email],
            'whatsapp' => $s->whatsapp,
            'location' => $s->wilaya,
            'plan' => $s->plan,
            'plan_name' => $s->planName(),
            'active_plan_name' => $s->planName(),
            'expires_at' => $s->expires_at?->toDateString(),
            'days_left' => $s->daysLeft(),
            'is_active' => $s->is_active,
            'status' => $status,
            'expired_note' => $status === 'expired' ? 'menu hors ligne' : null,
            'public_url' => $s->publicUrl(),
            'metrics' => [
                ['label' => 'Plats', 'value' => $s->items_count ?? $s->items()->count()],
                ['label' => 'Tables', 'value' => $s->tables_count ?? $s->tables()->count()],
                ['label' => 'Visites 30 j', 'value' => (int) ($s->views_30 ?? 0)],
                ['label' => 'Commandes 30 j', 'value' => $s->orders_30 ?? 0],
            ],
            'created_at' => $s->created_at?->toDateString(),
        ];
    }

    private function expiry(string $duration): ?string
    {
        return match ($duration) {
            'unlimited' => null,
            'trial' => now()->addDays(config('menuqr.trial_days'))->toDateString(),
            default => now()->addMonths((int) $duration)->toDateString(),
        };
    }

    private function newPassword(): string
    {
        // lisible au téléphone : sans 0/O, 1/l/I
        return collect(range(1, 10))->map(fn () => Str::of('abcdefghjkmnpqrstuvwxyz23456789')->substr(random_int(0, 30), 1))->implode('');
    }

    private function credentials(Restaurant $shop, string $password): array
    {
        return [
            'account' => $shop->name,
            'whatsapp' => $shop->whatsapp,
            'login' => route('login'),
            'email' => $shop->owner->email,
            'password' => $password,
        ];
    }
}
