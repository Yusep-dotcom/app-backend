<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductAttribute extends Model
{
    protected $fillable = ['product_id', 'name', 'values', 'use_for_variations'];

    protected function casts(): array
    {
        return [
            'values' => 'array',
            'use_for_variations' => 'boolean',
        ];
    }
}
