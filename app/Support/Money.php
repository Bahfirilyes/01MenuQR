<?php

namespace App\Support;

class Money
{
    public static function format(int $amount, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $currency = config('menuqr.currency.'.$locale, 'DA');

        return number_format($amount, 0, ',', "\u{00A0}").' '.$currency;
    }
}
