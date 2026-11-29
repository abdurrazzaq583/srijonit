<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Banner extends Model
{
    protected $fillable = [
        'title',
        'subtitle',
        'description',
        'image',
        'mobile_image',
        'button_text',
        'button_link',
        'badge_text',
        'theme',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset('storage/' . ltrim($this->image, '/')) : null;
    }

    public function mobileImageUrl(): ?string
    {
        if ($this->mobile_image) {
            return asset('storage/' . ltrim($this->mobile_image, '/'));
        }

        return $this->imageUrl();
    }

    public function themeClass(): string
    {
        return match ($this->theme) {
            'dark' => 'from-charcoal/95 to-brand-900/90 text-white',
            'haldi' => 'from-haldi-400/95 to-brand-500/90 text-charcoal',
            default => 'from-brand-700/90 to-brand-500/85 text-white',
        };
    }
}