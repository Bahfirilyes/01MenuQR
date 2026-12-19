<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Model;

abstract class Controller
{
    /** Restaurant du compte connecté (posé par le middleware "restaurant"). */
    protected function restaurant(): Restaurant
    {
        return request()->attributes->get('restaurant');
    }

    /** Refuse l'accès aux données d'un autre restaurant. */
    protected function own(Model $model): void
    {
        abort_unless((int) $model->restaurant_id === $this->restaurant()->id, 404);
    }

    /** Règles pour un champ traduit : la langue par défaut est obligatoire. */
    protected function translatedRules(string $field, int $max, bool $required = true): array
    {
        $r = $this->restaurant();
        $rules = [$field => ['array']];
        foreach (array_keys(config('menuqr.locales')) as $l) {
            $rules["$field.$l"] = ['nullable', 'string', 'max:'.$max];
        }
        if ($required) {
            $rules["$field.{$r->default_locale}"] = ['required', 'string', 'max:'.$max];
        }

        return $rules;
    }

    protected function cleanTranslations(?array $values): array
    {
        return array_filter(array_map(fn ($v) => is_string($v) ? trim($v) : null, $values ?? []), fn ($v) => $v !== null && $v !== '');
    }
}
