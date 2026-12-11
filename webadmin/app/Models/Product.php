<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Product extends Model {protected $fillable=['app_client_id','category_id','name','slug','description','price','unit','image','image_link_type','is_active','is_published','is_featured'];protected $casts=['image_link_type'=>'integer','price'=>'decimal:2','is_active'=>'boolean','is_published'=>'boolean','is_featured'=>'boolean'];public function category(){return $this->belongsTo(Category::class);}public function scopeForClient($q,$id){return $q->where('app_client_id',$id);}}
