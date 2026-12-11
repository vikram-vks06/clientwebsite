<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
class Video extends Model {
 protected $fillable=['app_client_id','name','title','description','video_link','video_path','sort_order','is_active'];
 protected $casts=['is_active'=>'boolean'];
 protected $appends=['video_url'];
 public function getVideoUrlAttribute():?string {return $this->video_path?Storage::disk('public')->url($this->video_path):$this->video_link;}
 public function scopeForClient($q,$id){return $q->where('app_client_id',$id);}
}
