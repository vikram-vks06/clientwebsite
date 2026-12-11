<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SiteSetting extends Model {protected $fillable=['app_client_id','data'];protected $casts=['data'=>'array'];}
