<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Model;

class Modifier extends Model
{
    protected $fillable = [
        'product_id',
        'group_name',
        'name',
        'price_adjustment_usd',
    ];

    protected $casts = [
        'price_adjustment_usd' => 'decimal:2',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }
}
