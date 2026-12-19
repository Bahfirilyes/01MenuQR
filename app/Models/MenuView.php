<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MenuView extends Model
{
    public $timestamps = false;

    protected $fillable = ['restaurant_id', 'day', 'views'];

    protected function casts(): array
    {
        return ['day' => 'date'];
    }

    public static function record(Restaurant $restaurant): void
    {
        DB::statement(
            'INSERT INTO menu_views (restaurant_id, day, views) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE views = views + 1',
            [$restaurant->id, now()->toDateString()]
        );
    }
}
