<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up():void {
  Schema::table('contents',fn(Blueprint $table)=>$table->boolean('use_sections')->default(false));
  DB::table('contents')->whereIn('id',DB::table('page_sections')->select('page_id'))->update(['use_sections'=>true]);
  Schema::create('site_settings',function(Blueprint $table){$table->id();$table->uuid('app_client_id')->unique();$table->foreign('app_client_id')->references('app_client_id')->on('app_clients')->cascadeOnDelete();$table->json('data');$table->timestamps();});
  foreach(DB::table('app_clients')->get(['app_client_id']) as $client){
   $site=DB::table('contents')->where('app_client_id',$client->app_client_id)->where('type','site')->get()->keyBy('slug');
   $parse=function($html){$dom=new DOMDocument();$old=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.($html?:'<div></div>'));libxml_clear_errors();libxml_use_internal_errors($old);return new DOMXPath($dom);};
   $top=$parse($site['topnav']->body??'');$nav=$parse($site['navbar']->body??'');$footer=$parse($site['footer']->body??'');
   $text=fn($xp,$q)=>trim($xp->query($q)->item(0)?->textContent??'');$attr=fn($xp,$q,$a)=>$xp->query($q)->item(0)?->getAttribute($a)??'';
   $data=['location_label'=>$text($top,'//a[contains(@href,"branches")]'),'location_url'=>$attr($top,'//a[contains(@href,"branches")]','href'),'phone'=>$text($top,'//a[starts-with(@href,"tel:")]'),'phone_url'=>$attr($top,'//a[starts-with(@href,"tel:")]','href'),'email'=>$text($top,'//a[starts-with(@href,"mailto:")]'),'email_url'=>$attr($top,'//a[starts-with(@href,"mailto:")]','href'),'top_button'=>$text($top,'//button'),'nav_button'=>$text($nav,'//button[contains(@class,"nav-cta")]'),'mobile_button'=>$text($nav,'//div[@id="mobileMenu"]//button'),'logo'=>$attr($nav,'//a[contains(@class,"logo")]//img','src'),'logo_alt'=>$attr($nav,'//a[contains(@class,"logo")]//img','alt'),'footer_description'=>$text($footer,'//*[contains(@class,"footer-grid")]/div[1]/p'),'footer_links_title'=>$text($footer,'//*[contains(@class,"footer-grid")]/div[2]/h4'),'footer_categories_title'=>$text($footer,'//*[contains(@class,"footer-grid")]/div[3]/h4'),'footer_contact_title'=>$text($footer,'//*[contains(@class,"footer-grid")]/div[4]/h4'),'footer_address'=>$text($footer,'//*[contains(@class,"footer-grid")]/div[4]//li[1]'),'copyright'=>$text($footer,'//*[contains(@class,"footer-bottom")]/p[1]')];
   foreach(['facebook','instagram','whatsapp','youtube'] as $social)$data[$social.'_url']=$attr($top,'//a[.//i[contains(@class,"fa-'.$social.'")]]','href');
   DB::table('site_settings')->insert(['app_client_id'=>$client->app_client_id,'data'=>json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
   $productSection=DB::table('page_sections')->join('section_types','section_types.id','=','page_sections.section_type_id')->where('page_sections.app_client_id',$client->app_client_id)->where('section_types.key','products')->select('page_sections.id','page_sections.data')->get();
   $productHtml=$parse($site['product-showcase']->body??'');$detailLabel=$text($productHtml,'//a[contains(@class,"btn-view")]');
   foreach($productSection as $section){$content=json_decode($section->data,true)?:[];$content['detail_label']=$detailLabel;DB::table('page_sections')->where('id',$section->id)->update(['data'=>json_encode($content,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);}
  }
 }
 public function down():void {throw new RuntimeException('Site settings contain managed content and cannot be removed automatically.');}
};
