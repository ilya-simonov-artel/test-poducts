<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sku',
        'price',
        'stock_quantity',
        'category_id',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock_quantity' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(function (): void {
            Cache::tags('products')->flush();
        });

        static::deleted(function (): void {
            Cache::tags('products')->flush();
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeCategoryId(Builder $query, ?int $categoryId): Builder
    {
        if (!$categoryId) {
            return $query;
        }

        return $query->where('category_id', $categoryId);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (!$term) {
            return $query;
        }

        $normalized = mb_strtolower($term);

        return $query->where(function (Builder $builder) use ($normalized): void {
            $builder->whereRaw('LOWER(name) LIKE ?', ["%{$normalized}%"])
                ->orWhereRaw('LOWER(sku) LIKE ?', ["%{$normalized}%"]);
        });
    }
}
