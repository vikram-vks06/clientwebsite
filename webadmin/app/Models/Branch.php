<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Branch extends Model {protected $fillable=['app_client_id','name','address','hours','phone','email','map_url','is_active'];protected $casts=['is_active'=>'boolean'];public function client(){return $this->belongsTo(Client::class,'app_client_id','app_client_id');}public function scopeForClient($q,$id){return $q->where('app_client_id',$id);}}
