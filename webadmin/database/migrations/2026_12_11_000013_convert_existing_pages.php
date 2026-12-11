<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
 public function up():void {
  $types=['page-banner'=>'Page banner','category-list'=>'Category list','product-list'=>'Product list','branch-list'=>'Branch list','gallery-list'=>'Gallery','contact-form'=>'Contact form','product-detail'=>'Product detail'];
  foreach($types as $key=>$name)DB::table('section_types')->updateOrInsert(['key'=>$key],['name'=>$name,'created_at'=>now(),'updated_at'=>now()]);
  $ids=DB::table('section_types')->pluck('id','key');
  foreach(DB::table('contents')->where('type','page')->whereIn('slug',['about','branches','categories','contact','gallery','products','product-detail'])->get() as $page){
   if(DB::table('page_sections')->where('page_id',$page->id)->exists())continue;
   $dom=new DOMDocument();$old=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.($page->body?:'<div></div>'));libxml_clear_errors();libxml_use_internal_errors($old);$xp=new DOMXPath($dom);
   $text=fn($q)=>trim($xp->query($q)->item(0)?->textContent??'');
   $head=fn($section)=>['eyebrow'=>$text('(//section)['.$section.']//*[contains(concat(" ",normalize-space(@class)," ")," subtitle ")]'),'title'=>$text('(//section)['.$section.']//h2'),'description'=>$text('(//section)['.$section.']//*[contains(concat(" ",normalize-space(@class)," ")," section-header ")]//p')];
   $sections=[['page-banner',['title'=>$text('//*[contains(concat(" ",normalize-space(@class)," ")," page-hero ")]//h1')?:$page->title]]];
   $home=DB::table('contents')->where('app_client_id',$page->app_client_id)->where('type','page')->where('slug','index')->value('id');
   $homeData=function($type)use($home){$json=DB::table('page_sections')->join('section_types','section_types.id','=','page_sections.section_type_id')->where('page_sections.page_id',$home)->where('section_types.key',$type)->value('page_sections.data');return json_decode($json?:'[]',true)?:[];};
   switch($page->slug){
    case 'about':$sections[]=['story',$homeData('story')];$sections[]=['cta',['title'=>$text('(//section)[2]//h2'),'description'=>$text('(//section)[2]//p'),'button_label'=>$text('(//section)[2]//a| (//section)[2]//button'),'button_url'=>'/contact']];$sections[]=['team',$homeData('team')];break;
    case 'categories':$d=$head(1);$d['detail_label']=$text('(//section)[1]//*[contains(@class,"cat-large")]//*[contains(@class,"link")]');$sections[]=['category-list',$d];$sections[]=['cta',['title'=>$text('(//section)[2]//h2'),'description'=>$text('(//section)[2]//p'),'button_label'=>$text('(//section)[2]//a | (//section)[2]//button'),'button_url'=>'/contact']];break;
    case 'products':$d=$head(1);if(!$d['description'])$d['description']=$text('(//section)[1]//*[contains(@class,"section-header")]//p');$d['detail_label']=$text('(//section)[1]//*[contains(@class,"btn-view")]');$d['button_label']=$text('(//section)[1]//button[contains(@class,"btn-primary")]');$d['button_url']='/contact';$sections[]=['product-list',$d];break;
    case 'branches':$d=$head(1);$d['detail_label']=$text('(//section)[1]//*[contains(@class,"branch-card")]//a');$sections[]=['branch-list',$d];break;
    case 'gallery':$d=$head(1);$d['button_label']=$text('(//section)[1]//a[contains(@class,"btn")] | (//section)[1]//button[contains(@class,"btn")]');$d['button_url']='/contact';$sections[]=['gallery-list',$d];break;
    case 'contact':$d=['eyebrow'=>$text('(//section)[1]//*[contains(@class,"subtitle")]'),'title'=>$text('(//section)[1]//h2'),'description'=>$text('(//section)[1]//p'),'form_title'=>$text('(//section)[1]//form/preceding-sibling::h3'),'name_label'=>$text('((//section)[1]//form//label)[1]'),'phone_label'=>$text('((//section)[1]//form//label)[2]'),'email_label'=>$text('((//section)[1]//form//label)[3]'),'subject_label'=>$text('((//section)[1]//form//label)[4]'),'message_label'=>$text('((//section)[1]//form//label)[5]'),'button_label'=>$text('(//section)[1]//form//button'),'success_message'=>'Thank you! Your message has been sent.'];$d['subject_options']=[];foreach($xp->query('(//section)[1]//form//select/option') as $n)$d['subject_options'][]=trim($n->textContent);$sections[]=['contact-form',$d];break;
    case 'product-detail':$d=['button_label'=>$text('(//section)[1]//*[contains(@class,"detail-actions")]//button[1]'),'back_label'=>$text('(//section)[1]//*[contains(@class,"detail-actions")]//a[last()]'),'related_title'=>$text('(//section)[1]//h2'),'detail_label'=>$text('(//section)[1]//*[contains(@class,"btn-view")]'),'empty_message'=>'Product not found.'];$sections[]=['product-detail',$d];break;
   }
   foreach($sections as $i=>[$type,$data])DB::table('page_sections')->insert(['app_client_id'=>$page->app_client_id,'page_id'=>$page->id,'section_type_id'=>$ids[$type],'name'=>$types[$type]??ucfirst($type),'data'=>json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),'sort_order'=>$i,'is_published'=>true,'created_at'=>now(),'updated_at'=>now()]);
   $seoTitle=$text('//title');$seoDescription=$xp->query('//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="description"]')->item(0)?->getAttribute('content');
   DB::table('contents')->where('id',$page->id)->update(['use_sections'=>true,'seo_title'=>$page->seo_title?:($seoTitle?:null),'seo_description'=>$page->seo_description?:($seoDescription?:null)]);
  }
 }
 public function down():void {throw new RuntimeException('Converted pages contain managed content and cannot be removed automatically.');}
};
