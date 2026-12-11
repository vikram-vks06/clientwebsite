<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Category extends Model {protected $fillable=['app_client_id','name','slug','description','image','image_link_type','is_active','is_published'];protected $casts=['image_link_type'=>'integer','is_active'=>'boolean','is_published'=>'boolean'];public function products(){return $this->hasMany(Product::class);}public function scopeForClient($q,$id){return $q->where('app_client_id',$id);}}
