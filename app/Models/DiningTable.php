<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DiningTable extends Model
{
    protected $fillable = ['label', 'code'];

    protected static function booted(): void
    {
        static::creating(function (DiningTable $table) {
            if (! $table->code) {
                do {
                    $code = Str::lower(Str::random(8));
                } while (static::where('code', $code)->exists());
                $table->code = $code;
            }
        });
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }
}
