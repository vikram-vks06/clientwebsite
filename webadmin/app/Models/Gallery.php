<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Gallery extends Model {protected $fillable=['app_client_id','title','image','image_link_type','alt_text','sort_order','is_active'];protected $casts=['image_link_type'=>'integer'];public function client(){return $this->belongsTo(Client::class,'app_client_id','app_client_id');}public function scopeForClient($q,$id){return $q->where('app_client_id',$id);}}
