<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Client extends Model {protected $table='app_clients';protected $fillable=['app_client_id','name','client_code','client_key','is_active'];protected $hidden=['client_key'];public function users(){return $this->hasMany(User::class,'app_client_id','app_client_id');}public function branches(){return $this->hasMany(Branch::class,'app_client_id','app_client_id');}public function inquiries(){return $this->hasMany(Inquiry::class,'app_client_id','app_client_id');}public function roles(){return $this->hasMany(Role::class,'app_client_id','app_client_id');}}
