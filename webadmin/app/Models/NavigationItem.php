<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NavigationItem extends Model
{
    protected $fillable=['app_client_id','parent_id','label','url','sort_order','is_active'];
    protected $casts=['is_active'=>'boolean'];
    public function parent(){return $this->belongsTo(self::class,'parent_id');}
    public function children(){return $this->hasMany(self::class,'parent_id')->orderBy('sort_order');}
    public function scopeForClient($query,$id){return $query->where('app_client_id',$id);}
}
