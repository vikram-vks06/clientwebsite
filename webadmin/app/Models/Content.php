<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Content extends Model {protected $fillable=['app_client_id','type','slug','title','body','image','image_link_type','is_published','sort_order'];protected $casts=['image_link_type'=>'integer','is_published'=>'boolean'];public function scopeForClient($q,$id){return $q->where('app_client_id',$id);}}
