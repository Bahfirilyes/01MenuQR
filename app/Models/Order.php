<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['dining_table_id', 'business_date', 'number', 'reference', 'lines', 'total', 'note', 'locale'];

    protected function casts(): array
    {
        return ['lines' => 'array', 'total' => 'integer', 'number' => 'integer', 'business_date' => 'date', 'created_at' => 'datetime'];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }
}
