<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  $sections=DB::table('page_sections')->join('section_types','section_types.id','=','page_sections.section_type_id')->whereIn('section_types.key',['products','product-list'])->get(['page_sections.id','page_sections.page_id','page_sections.app_client_id','page_sections.data','section_types.key']);
  foreach($sections as $section){$body=$section->key==='products'?DB::table('contents')->where('app_client_id',$section->app_client_id)->where('type','site')->where('slug','product-showcase')->value('body'):DB::table('contents')->where('id',$section->page_id)->value('body');$dom=new DOMDocument();$old=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.($body?:'<div></div>'));libxml_clear_errors();libxml_use_internal_errors($old);$xp=new DOMXPath($dom);$label=trim($xp->query('//*[contains(concat(" ",normalize-space(@class)," ")," btn-inquiry ")]')->item(0)?->textContent??'');$data=json_decode($section->data,true)?:[];$data['inquiry_label']=$label;$data['inquiry_url']='/contact';DB::table('page_sections')->where('id',$section->id)->update(['data'=>json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);}
 }
 public function down():void {throw new RuntimeException('Product button content may have been edited.');}
};
