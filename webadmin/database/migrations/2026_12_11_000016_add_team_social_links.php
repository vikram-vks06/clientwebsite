<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  $rows=DB::table('page_sections')->join('section_types','section_types.id','=','page_sections.section_type_id')->where('section_types.key','team')->get(['page_sections.id','page_sections.app_client_id','page_sections.data']);
  foreach($rows as $row){$data=json_decode($row->data,true)?:[];$body=DB::table('contents')->where('app_client_id',$row->app_client_id)->where('type','site')->where('slug','testimonials')->value('body');$dom=new DOMDocument();$old=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.($body?:'<div></div>'));libxml_clear_errors();libxml_use_internal_errors($old);$xp=new DOMXPath($dom);$cards=$xp->query('//*[contains(concat(" ",normalize-space(@class)," ")," team-card ")]');foreach($data['members']??[] as $i=>$member){$card=$cards->item($i);if(!$card)continue;foreach(['linkedin','instagram','whatsapp'] as $social){$link=$xp->query('.//a[.//i[contains(@class,"fa-'.$social.'")]]',$card)->item(0);$data['members'][$i][$social.'_url']=$link?->getAttribute('href')??'';}}DB::table('page_sections')->where('id',$row->id)->update(['data'=>json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);}
 }
 public function down():void {throw new RuntimeException('Team links contain managed content.');}
};
