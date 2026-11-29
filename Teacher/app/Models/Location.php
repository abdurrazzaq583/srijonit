<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $fillable = [
        'city', 'thana', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Group active locations into a city => [thana, thana] map.
     */
    public static function grouped(): array
    {
        $map = [];
        foreach (static::query()->where('is_active', true)->orderBy('sort_order')->orderBy('city')->get() as $loc) {
            $map[$loc->city][] = $loc->thana;
        }

        return $map;
    }
}
