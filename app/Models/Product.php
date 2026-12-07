<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['category_id', 'brand_id', 'name', 'slug', 'sku', 'barcode', 'summary', 'description', 'specifications', 'price', 'sale_price', 'cost_price', 'stock', 'low_stock', 'weight_grams', 'dimensions', 'active', 'featured', 'seo_title', 'seo_description'];

    protected function casts(): array
    {
        return ['specifications' => 'array', 'active' => 'boolean', 'featured' => 'boolean'];
    }

    protected $hidden = ['cost_price'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->whereNotNull('price')->where(fn (Builder $query) => $query
            ->where(fn (Builder $simple) => $simple->doesntHave('variants')->where('stock', '>', 0))
            ->orWhereHas('variants', fn (Builder $variants) => $variants->where('active', true)->where('stock', '>', 0)));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getCurrentPriceAttribute(): ?int
    {
        return $this->sale_price ?? $this->price;
    }

    public function getAvailableAttribute(): bool
    {
        return $this->price !== null && ($this->variants->isEmpty()
            ? $this->stock > 0
            : $this->variants->contains(fn (ProductVariant $variant) => $variant->active && $variant->stock > 0));
    }

    public function getStorefrontPictureAttribute(): string
    {
        if ($this->picture) {
            return $this->picture;
        }

        $photo = config('storefront.category_photos')[$this->category?->slug] ?? null;

        return $photo ? 'images/'.$photo.'.webp' : 'images/technology-hero.webp';
    }

    public function getPictureAttribute(): ?string
    {
        return $this->images->first()?->path;
    }
}
