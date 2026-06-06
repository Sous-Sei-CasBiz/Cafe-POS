<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'base_price_usd',
        'description',
        'image_url',
        'is_active',
    ];

    protected $casts = [
        'base_price_usd' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: function (?string $value): string {
                if (blank($value)) {
                    return asset('images/default-placeholder.svg');
                }

                if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
                    return $value;
                }

                if (str_starts_with($value, '/')) {
                    return asset(ltrim($value, '/'));
                }

                if (! Storage::disk('public')->exists($value)) {
                    return asset('images/default-placeholder.svg');
                }

                return asset('storage/'.$value);
            },
        );
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function modifiers(): BelongsToMany
    {
        return $this->belongsToMany(Modifier::class, 'product_modifier');
    }
}
