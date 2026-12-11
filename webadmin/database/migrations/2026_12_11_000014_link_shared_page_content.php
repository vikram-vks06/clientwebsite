<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('page_sections',function(Blueprint $table){$table->foreignId('shared_section_id')->nullable()->constrained('page_sections')->nullOnDelete();});
  foreach(DB::table('contents')->where('type','page')->where('slug','about')->get(['id','app_client_id']) as $page){$home=DB::table('contents')->where('type','page')->where('slug','index')->where('app_client_id',$page->app_client_id)->value('id');if(!$home)continue;foreach(['story','team'] as $key){$type=DB::table('section_types')->where('key',$key)->value('id');$source=DB::table('page_sections')->where('page_id',$home)->where('app_client_id',$page->app_client_id)->where('section_type_id',$type)->value('id');if($source)DB::table('page_sections')->where('page_id',$page->id)->where('app_client_id',$page->app_client_id)->where('section_type_id',$type)->update(['shared_section_id'=>$source]);}}
  $type=DB::table('section_types')->where('key','product-list')->value('id');foreach(DB::table('page_sections')->where('section_type_id',$type)->get(['id','page_id','data']) as $section){$data=json_decode($section->data,true)?:[];$page=DB::table('contents')->where('id',$section->page_id)->first(['body']);$dom=new DOMDocument();$previous=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.($page->body??'<div></div>'));libxml_clear_errors();libxml_use_internal_errors($previous);$xp=new DOMXPath($dom);$data['all_label']=trim($xp->query('//*[contains(@class,"filter-bar")]//*[contains(@class,"filter-btn")]')->item(0)?->textContent??'');DB::table('page_sections')->where('id',$section->id)->update(['data'=>json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);}
 }
 public function down():void {throw new RuntimeException('Shared sections contain managed content and cannot be removed automatically.');}
};
