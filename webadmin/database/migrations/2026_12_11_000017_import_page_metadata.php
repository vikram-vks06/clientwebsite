<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  foreach(DB::table('contents')->where('type','page')->where('use_sections',true)->get() as $page){
   $sections=DB::table('page_sections')->join('section_types','section_types.id','=','page_sections.section_type_id')->where('page_sections.page_id',$page->id)->where('page_sections.app_client_id',$page->app_client_id)->orderBy('page_sections.sort_order')->get(['page_sections.id','page_sections.data','section_types.key']);
   foreach($sections as $section){$data=json_decode($section->data,true)?:[];$changed=false;if($section->key==='story'&&($data['title']??'')==='Crafting Beauty,Building Trust Since 1992'){$data['title']='Crafting Beauty, Building Trust Since 1992';$changed=true;}if($section->key==='product-list'&&empty($data['description'])){$dom=new DOMDocument();$old=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.($page->body?:'<div></div>'));libxml_clear_errors();libxml_use_internal_errors($old);$xp=new DOMXPath($dom);$paragraph=$xp->query('(//section)[1]//h2/../p')->item(0);if($paragraph){$data['description']=trim($paragraph->textContent);$changed=true;}}if($changed)DB::table('page_sections')->where('id',$section->id)->update(['data'=>json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);}
   if(!$page->seo_description){$description='';foreach($sections as $section){$data=json_decode($section->data,true)?:[];$candidate=$data['description']??($data['paragraphs'][0]??'');if(is_string($candidate)&&trim($candidate)!==''){$description=trim($candidate);break;}}if(!$description){$settings=DB::table('site_settings')->where('app_client_id',$page->app_client_id)->value('data');$description=(json_decode($settings?:'{}',true)['footer_description']??'');}if($description)DB::table('contents')->where('id',$page->id)->update(['seo_description'=>mb_substr($description,0,500)]);}
  }
 }
 public function down():void {throw new RuntimeException('Imported metadata may have been edited and cannot be removed automatically.');}
};
