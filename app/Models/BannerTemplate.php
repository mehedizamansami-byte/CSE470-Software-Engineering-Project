<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * MODEL layer: preset or seller-created banner template (Feature 12).
 */
class BannerTemplate extends Model
{
    public const CATEGORIES = [
        'facebook_post' => ['label' => 'Facebook Post', 'width' => 1080, 'height' => 1080],
        'facebook_cover' => ['label' => 'Facebook Cover', 'width' => 1200, 'height' => 630],
        'instagram_post' => ['label' => 'Instagram Post', 'width' => 1080, 'height' => 1080],
        'story' => ['label' => 'Story / Reel Cover', 'width' => 1080, 'height' => 1920],
        'promo' => ['label' => 'Promo / Festival Banner', 'width' => 1200, 'height' => 630],
    ];

    public const LAYOUTS = [
        'centered' => 'Centered spotlight',
        'split' => 'Left aligned with accent bar',
        'bold' => 'Bold poster with frame',
        'minimal' => 'Minimal editorial',
    ];

    public const FONTS = [
        'Poppins', 'Montserrat', 'Playfair Display', 'Lora', 'Inter', 'Hind Siliguri',
    ];

    protected $fillable = [
        'seller_id', 'created_by', 'name', 'category', 'width', 'height', 'is_preset', 'config',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'is_preset' => 'boolean',
            'config' => 'array',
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

    public function cfg(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category]['label'] ?? ucfirst(str_replace('_', ' ', $this->category));
    }

    public function bgImageUrl(): ?string
    {
        $path = $this->cfg('bg_image_path');

        return $path ? asset('uploads/'.$path) : null;
    }
}
