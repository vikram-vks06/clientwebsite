<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientReview extends Model
{
    protected $fillable = ['app_client_id', 'name', 'role', 'review', 'rating', 'image', 'image_link_type', 'sort_order', 'is_active', 'is_published'];
    protected $casts = ['rating'=>'integer', 'image_link_type'=>'integer', 'is_active'=>'boolean', 'is_published'=>'boolean'];
    public function client() { return $this->belongsTo(Client::class, 'app_client_id', 'app_client_id'); }
    public function scopeForClient($query, string $clientId) { return $query->where('app_client_id', $clientId); }
}
