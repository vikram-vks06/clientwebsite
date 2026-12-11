<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  $type=fn($path)=>!$path?null:(str_starts_with($path,'images/')?2:1);
  $rows=DB::table('page_sections')->join('section_types','section_types.id','=','page_sections.section_type_id')->whereIn('section_types.key',['story','team'])->get(['page_sections.id','page_sections.data','section_types.key']);
  foreach($rows as $row){$data=json_decode($row->data,true)?:[];if($row->key==='story'&&!array_key_exists('image_link_type',$data))$data['image_link_type']=$type($data['image']??null);if($row->key==='team')foreach($data['members']??[] as $i=>$member)if(!array_key_exists('image_link_type',$member))$data['members'][$i]['image_link_type']=$type($member['image']??null);DB::table('page_sections')->where('id',$row->id)->update(['data'=>json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);}
  foreach(DB::table('site_settings')->get(['id','data']) as $row){$data=json_decode($row->data,true)?:[];if(!array_key_exists('logo_link_type',$data))$data['logo_link_type']=$type($data['logo']??null);DB::table('site_settings')->where('id',$row->id)->update(['data'=>json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);}
 }
 public function down():void {throw new RuntimeException('Image source types are managed content.');}
};
