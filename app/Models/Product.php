<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * MODEL layer: a product in a seller's catalog (Feature 13 & Feature 21).
 */
class Product extends Model
{
    public const CATEGORIES = [
        'Clothing & Apparel',
        'Saree & Ethnic Wear',
        'Footwear & Bags',
        'Beauty & Skincare',
        'Food & Bakery',
        'Home Decor',
        'Handicrafts',
        'Electronics & Gadgets',
        'Accessories & Jewelry',
        'Other',
    ];

    protected $fillable = [
        'created_by', 'name', 'sku', 'category', 'price', 'stock',
        'description', 'highlights', 'image_path', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
            'highlights' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('uploads/'.$this->image_path) : null;
    }

    /** Short details string auto-pulled into the Content Manager AI caption writer. */
    public function captionPromptDetails(): string
    {
        $parts = ['Price: BDT '.number_format($this->price)];
        if ($this->category) {
            $parts[] = $this->category;
        }
        $highlights = array_slice($this->highlights ?? [], 0, 2);
        if ($highlights) {
            $parts[] = implode(', ', $highlights);
        } elseif ($this->description) {
            $parts[] = Str::limit($this->description, 90);
        }

        return implode(' · ', $parts);
    }
}
