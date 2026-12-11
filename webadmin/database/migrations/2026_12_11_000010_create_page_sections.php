<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('section_types', function (Blueprint $table) {
            $table->id(); $table->string('key',80)->unique(); $table->string('name',120); $table->timestamps();
        });
        Schema::create('page_sections', function (Blueprint $table) {
            $table->id(); $table->uuid('app_client_id')->index();
            $table->foreign('app_client_id')->references('app_client_id')->on('app_clients')->cascadeOnDelete();
            $table->foreignId('page_id')->constrained('contents')->cascadeOnDelete();
            $table->foreignId('section_type_id')->constrained('section_types');
            $table->string('name',190); $table->json('data'); $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true); $table->timestamps();
            $table->index(['app_client_id','page_id','sort_order']);
        });
        Schema::table('contents', function (Blueprint $table) {
            $table->string('seo_title',190)->nullable(); $table->text('seo_description')->nullable();
        });
        $types=['hero'=>'Hero slider','categories'=>'Category showcase','products'=>'Featured products','story'=>'Our story','team'=>'Team','reviews'=>'Client reviews','youtube'=>'YouTube video','shorts'=>'Short videos','cta'=>'Call to action'];
        foreach($types as $key=>$name) DB::table('section_types')->insert(['key'=>$key,'name'=>$name,'created_at'=>now(),'updated_at'=>now()]);
        $ids=DB::table('section_types')->pluck('id','key');
        foreach(DB::table('contents')->where('type','page')->where('slug','index')->get() as $page){
            $site=DB::table('contents')->where('app_client_id',$page->app_client_id)->where('type','site')->get()->keyBy('slug');
            $xpath=function($html){$dom=new DOMDocument();$old=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.($html?:'<div></div>'));libxml_clear_errors();libxml_use_internal_errors($old);return new DOMXPath($dom);};
            $text=fn($xp,$query)=>trim($xp->query($query)->item(0)?->textContent??'');
            $attr=fn($xp,$query,$name)=>$xp->query($query)->item(0)?->getAttribute($name)??'';
            $head=function($html)use($xpath,$text){$x=$xpath($html);return ['eyebrow'=>$text($x,'//*[contains(concat(" ",normalize-space(@class)," ")," subtitle ")]'),'title'=>$text($x,'//h2'),'description'=>$text($x,'//*[contains(concat(" ",normalize-space(@class)," ")," section-header ")]//p')];};
            $cat=$head($site['category-showcase']->body??'');$cx=$xpath($site['category-showcase']->body??'');$cat['button_label']=$text($cx,'//a[contains(@class,"btn-outline")]');$cat['button_url']=$attr($cx,'//a[contains(@class,"btn-outline")]','href');
            $products=$head($site['product-showcase']->body??'');$px=$xpath($site['product-showcase']->body??'');$products['button_label']=$text($px,'//a[contains(@class,"btn-primary")]');$products['button_url']=$attr($px,'//a[contains(@class,"btn-primary")]','href');
            $sx=$xpath($site['about-preview']->body??'');$story=['eyebrow'=>$text($sx,'//*[contains(@class,"subtitle")]'),'title'=>$text($sx,'//h2'),'image'=>$attr($sx,'//*[contains(@class,"about-img")]//img','src'),'image_alt'=>$attr($sx,'//*[contains(@class,"about-img")]//img','alt'),'badge_number'=>$text($sx,'//*[contains(@class,"about-badge")]//*[contains(@class,"num")]'),'badge_label'=>$text($sx,'//*[contains(@class,"about-badge")]/div[2]'),'paragraphs'=>[],'features'=>[]];
            foreach($sx->query('//*[contains(concat(" ",normalize-space(@class)," ")," about-grid ")]/div[2]/p') as $node)$story['paragraphs'][]=trim($node->textContent);
            foreach($sx->query('//*[contains(concat(" ",normalize-space(@class)," ")," feature-box ")]') as $node){$divs=$sx->query('./div[2]/div',$node);$icon=$sx->query('.//i',$node)->item(0);$story['features'][]=['title'=>trim($divs->item(0)?->textContent??''),'description'=>trim($divs->item(1)?->textContent??''),'icon'=>$icon?->getAttribute('class')??''];}
            $team=$head($site['testimonials']->body??'');$team['members']=[];$tx=$xpath($site['testimonials']->body??'');foreach($tx->query('//*[contains(concat(" ",normalize-space(@class)," ")," team-card ")]') as $node){$get=fn($q)=>trim($tx->query($q,$node)->item(0)?->textContent??'');$team['members'][]=['name'=>$get('.//h3'),'role'=>$get('.//*[contains(@class,"role")]'),'description'=>$get('.//p'),'image'=>$tx->query('.//img',$node)->item(0)?->getAttribute('src')??''];}
            $reviews=$head($site['wholesale-cta']->body??'');$youtube=$head($site['youtube']->body??'');$yx=$xpath($site['youtube']->body??'');$youtube['video_url']=$attr($yx,'//iframe','src');$youtube['video_title']=$attr($yx,'//iframe','title');
            $home=$xpath($page->body??'');$cta=['title'=>$text($home,'//section[contains(@style,"linear-gradient")]//h2'),'description'=>$text($home,'//section[contains(@style,"linear-gradient")]//p'),'button_label'=>$text($home,'//section[contains(@style,"linear-gradient")]//button'),'button_url'=>'/contact'];
            $shorts=['eyebrow'=>'Watch & discover','title'=>'Rajni in Motion','description'=>'Quick glimpses of our craft, collections and celebrations.'];
            $sections=['hero'=>[],'categories'=>$cat,'products'=>$products,'story'=>$story,'team'=>$team,'reviews'=>$reviews,'youtube'=>$youtube,'shorts'=>$shorts,'cta'=>$cta];$order=0;
            foreach($sections as $key=>$data) DB::table('page_sections')->insert(['app_client_id'=>$page->app_client_id,'page_id'=>$page->id,'section_type_id'=>$ids[$key],'name'=>$types[$key],'data'=>json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),'sort_order'=>$order++,'is_published'=>true,'created_at'=>now(),'updated_at'=>now()]);
        }
        $module=DB::table('modules')->where('slug','page-sections')->value('id');
        if(!$module)$module=DB::table('modules')->insertGetId(['parent_id'=>DB::table('modules')->where('slug','website-content')->value('id'),'name'=>'Page sections','slug'=>'page-sections','route_name'=>'admin.page-sections.index','icon'=>'fa-layer-group','sort_order'=>15,'created_at'=>now(),'updated_at'=>now()]);
        foreach(['view'=>'View records','create'=>'Create records','update'=>'Update records','delete'=>'Delete records'] as $action=>$name)DB::table('permissions')->updateOrInsert(['permission'=>'page-sections.'.$action],['module_id'=>$module,'name'=>$name]);
    }
    public function down(): void { throw new RuntimeException('Page sections contain managed content and cannot be removed automatically.'); }
};
