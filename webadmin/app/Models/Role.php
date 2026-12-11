<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Role extends Model {protected $fillable=['app_client_id','name','slug'];public function client(){return $this->belongsTo(Client::class,'app_client_id','app_client_id');}public function users(){return $this->belongsToMany(User::class,'user_roles')->withPivot('app_client_id');}}

