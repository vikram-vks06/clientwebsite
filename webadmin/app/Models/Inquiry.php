<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Inquiry extends Model {protected $fillable=['app_client_id','name','email','phone','subject','message','status'];public function client(){return $this->belongsTo(Client::class,'app_client_id','app_client_id');}public function scopeForClient($q,$id){return $q->where('app_client_id',$id);}}
