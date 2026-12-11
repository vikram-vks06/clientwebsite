<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    protected $fillable = [
        'app_client_id', 'eyebrow', 'title', 'highlight', 'description', 'image', 'image_link_type', 'image_alt',
        'primary_label', 'primary_url', 'secondary_label', 'secondary_url', 'sort_order', 'is_active', 'is_published',
    ];

    protected $casts = ['image_link_type' => 'integer', 'is_active' => 'boolean', 'is_published' => 'boolean'];

    public function scopeForClient($query, string $clientId)
    {
        return $query->where('app_client_id', $clientId);
    }
}
