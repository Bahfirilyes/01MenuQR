<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Restaurant extends Model
{
    use HasTranslations;

    protected $fillable = [
        'name', 'slug', 'tagline', 'phone', 'whatsapp', 'address', 'wilaya', 'opening_hours',
        'logo_path', 'cover_path', 'color', 'theme', 'locales', 'default_locale', 'ordering_enabled',
        'order_prefix', 'order_start', 'order_digits', 'order_reset', 'day_starts_at',
        'is_active', 'plan', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'tagline' => 'array',
            'locales' => 'array',
            'ordering_enabled' => 'boolean',
            'is_active' => 'boolean',
            'expires_at' => 'date',
            'order_start' => 'integer',
            'order_digits' => 'integer',
            'day_starts_at' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->orderBy('position')->orderBy('id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function tables(): HasMany
    {
        return $this->hasMany(DiningTable::class)->orderBy('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(MenuView::class);
    }

    /** Le menu public est-il accessible ? */
    public function isOnline(): bool
    {
        return $this->is_active && ($this->expires_at === null || $this->expires_at->endOfDay()->isFuture());
    }

    /** Jours restants avant l'échéance (0 = dernier jour, négatif = expiré, null = sans limite). */
    public function daysLeft(): ?int
    {
        return $this->expires_at === null ? null : (int) now()->startOfDay()->diffInDays($this->expires_at->copy()->startOfDay(), false);
    }

    public function expiresSoon(): bool
    {
        $d = $this->daysLeft();

        return $d !== null && $d >= 0 && $d <= config('menuqr.expiring_days', 7);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->endOfDay()->isPast();
    }

    /* ---------- Formule ---------- */

    public function planConfig(): array
    {
        $plans = config('menuqr.plans');

        return $plans[$this->plan] ?? $plans['essentiel'];
    }

    public function planName(): string
    {
        return $this->planConfig()['name'];
    }

    /** Option incluse dans la formule (ordering, stats). */
    public function allows(string $feature): bool
    {
        return (bool) ($this->planConfig()[$feature] ?? false);
    }

    /** Limite de la formule (max_items, max_tables) ; null = illimité. */
    public function limit(string $key): ?int
    {
        return $this->planConfig()[$key] ?? null;
    }

    /** Reste-t-il de la place sous la limite ? */
    public function hasRoomFor(string $key, int $current, int $adding = 1): bool
    {
        $max = $this->limit($key);

        return $max === null || $current + $adding <= $max;
    }

    public function planLocales(): array
    {
        return $this->planConfig()['locales'] ?? array_keys(config('menuqr.locales'));
    }

    public function planAllowsLocale(string $locale): bool
    {
        return in_array($locale, $this->planLocales(), true);
    }

    public function planAllowsTheme(string $theme): bool
    {
        $themes = $this->planConfig()['themes'] ?? null;

        return $themes === null || in_array($theme, $themes, true);
    }

    /** Langues réellement proposées sur le menu (choix du restaurant ∩ formule). */
    public function activeLocales(): array
    {
        $active = array_values(array_intersect($this->locales ?: [], $this->planLocales()));

        return $active ?: [in_array($this->default_locale, $this->planLocales(), true) ? $this->default_locale : $this->planLocales()[0]];
    }

    public function activeDefaultLocale(): string
    {
        $active = $this->activeLocales();

        return in_array($this->default_locale, $active, true) ? $this->default_locale : $active[0];
    }

    /** Thème réellement appliqué (repli sur Classique si non inclus). */
    public function activeTheme(): string
    {
        return isset(config('menuqr.themes')[$this->theme]) && $this->planAllowsTheme($this->theme) ? $this->theme : 'classique';
    }

    /** Les clients peuvent-ils commander ? */
    public function canTakeOrders(): bool
    {
        return $this->ordering_enabled && $this->whatsapp && $this->allows('ordering');
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    public function publicUrl(?DiningTable $table = null): string
    {
        return route('menu.show', array_filter(['restaurant' => $this->slug, 't' => $table?->code]));
    }

    /**
     * Journée de service en cours : avant l'heure de début (ex. 5 h),
     * on est encore sur la journée de la veille.
     */
    public function businessDate(?\DateTimeInterface $at = null): string
    {
        return \Illuminate\Support\Carbon::instance($at ?? now())->subHours($this->day_starts_at)->toDateString();
    }

    public function formatOrderNumber(int $number): string
    {
        return $this->order_prefix.str_pad((string) $number, max(1, $this->order_digits), '0', STR_PAD_LEFT);
    }

    /** Prochain numéro (aperçu, sans réservation). */
    public function nextOrderNumber(): int
    {
        $last = $this->orders()
            ->when($this->order_reset === 'daily', fn ($q) => $q->where('business_date', $this->businessDate()))
            ->max('number');

        return $last ? max($last + 1, $this->order_start) : $this->order_start;
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'restaurant';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
