<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'sku',
        'short_description',
        'description',
        'image',
        'price',
        'discount_price',
        'cost_price',
        'calories',
        'spice_level',
        'salt_level',
        'serving_size',
        'preparation_time',
        'meat_type',
        'tags',
        'is_featured',
        'is_available',
        'is_active',
        'is_spicy',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'tags' => 'array',
            'is_featured' => 'boolean',
            'is_available' => 'boolean',
            'is_active' => 'boolean',
            'is_spicy' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function addons(): BelongsToMany
    {
        return $this->belongsToMany(Addon::class, 'product_addon')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('addons.sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('is_approved', true);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_available', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('short_description', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")
                ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', "%{$term}%"));
        });
    }

    public function scopePriceBetween(Builder $query, ?float $min, ?float $max): Builder
    {
        if ($min) {
            $query->where(function (Builder $q) use ($min) {
                $q->where('price', '>=', $min)->orWhere('discount_price', '>=', $min);
            });
        }

        if ($max) {
            $query->where(function (Builder $q) use ($max) {
                $q->where('price', '<=', $max)->orWhere('discount_price', '<=', $max);
            });
        }

        return $query;
    }

    public function scopeSorted(Builder $query): Builder
    {
        return $query->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getFinalPriceAttribute(): float
    {
        $discount = $this->discount_price;

        if ($discount !== null && (float) $discount > 0 && (float) $discount < (float) $this->price) {
            return (float) $discount;
        }

        return (float) $this->price;
    }

    public function hasDiscount(): bool
    {
        return $this->final_price < (float) $this->price;
    }

    public function discountPercent(): int
    {
        if (! $this->hasDiscount()) {
            return 0;
        }

        return (int) round((1 - $this->final_price / (float) $this->price) * 100);
    }

    public function imageUrl(): string
    {
        return $this->image ? asset('storage/' . ltrim($this->image, '/')) : asset('img/placeholder.svg');
    }

    public function galleryUrls(): array
    {
        $urls = $this->images->map(fn (ProductImage $img) => asset('storage/' . ltrim($img->image, '/')))->all();

        return array_values(array_unique(array_merge([$this->imageUrl()], $urls)));
    }

    public function averageRating(): float
    {
        return round((float) ($this->reviews()->avg('rating') ?? 0), 1);
    }

    public function ratingCount(): int
    {
        return $this->reviews()->count();
    }

    public function spiceLabel(): string
    {
        return match (true) {
            (int) $this->spice_level <= 1 => 'Mild',
            (int) $this->spice_level === 2 => 'Medium',
            (int) $this->spice_level === 3 => 'Hot',
            default => 'Extra Hot',
        };
    }

    public function meatLabel(): string
    {
        return $this->meat_type ? Str::headline($this->meat_type) : 'Mixed';
    }

    public function staticSlug(string $name): string
    {
        return Str::slug($name);
    }
}