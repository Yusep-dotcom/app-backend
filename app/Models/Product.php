<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'name',
        'category',
        'sku',
        'description',
        'image',
        'weight',
        'height',
        'width',
        'length',
        'tax_status',
        'tax_class',
    ];

    public function attributes(): HasMany
    {
        return $this->hasMany(ProductAttribute::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function upsells(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'product_relations',
            'product_id',
            'related_product_id',
        )
            ->withPivot('type')
            ->withTimestamps()
            ->wherePivot('type', 'upsell');
    }

    public function crossSells(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'product_relations',
            'product_id',
            'related_product_id',
        )
            ->withPivot('type')
            ->withTimestamps()
            ->wherePivot('type', 'cross_sell');
    }
}
