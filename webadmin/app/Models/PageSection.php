<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PageSection extends Model {
    protected $fillable=['app_client_id','page_id','section_type_id','name','data','sort_order','is_published'];
    protected $casts=['data'=>'array','is_published'=>'boolean'];
    public function type(){return $this->belongsTo(SectionType::class,'section_type_id');}
    public function page(){return $this->belongsTo(Content::class,'page_id');}
    public function source(){return $this->belongsTo(self::class,'shared_section_id');}
}
