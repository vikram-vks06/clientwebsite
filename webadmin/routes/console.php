<?php
use Illuminate\Support\Facades\Artisan;
Artisan::command('inspire',function(){ $this->comment('Content for every client, kept in its own lane.'); })->purpose('Display an inspiring quote');
Artisan::command('cms:import-legacy-pages {client : Client app_client_id} {--directory= : Directory containing legacy HTML pages}', function () {
    $client=\App\Models\Client::where('app_client_id',$this->argument('client'))->where('is_active',true)->first();
    if(!$client){$this->error('Active client not found.');return self::FAILURE;}
    $directory=$this->option('directory')?:base_path('../rajaniwebsite/public/legacy-html');
    $pages=['index'=>'Home','about'=>'About Rajni Bangles','branches'=>'Our Delhi Branches','categories'=>'Bangle Collections','contact'=>'Contact Rajni Bangles','gallery'=>'Bangle Gallery','products'=>'Shop Bangles','product-detail'=>'Bangle Details'];
    foreach($pages as $slug=>$title){
        $file=rtrim($directory,'/\\').DIRECTORY_SEPARATOR.$slug.'.html';
        if(!is_file($file)){$this->warn("Skipped missing page: {$file}");continue;}
        $html=file_get_contents($file);
        preg_match('/<body[^>]*>([\\s\\S]*?)<\\/body>/i',$html,$bodyMatch);
        preg_match_all('/<style[^>]*>([\\s\\S]*?)<\\/style>/i',$html,$styleMatches);
        $body=$bodyMatch[1]??'';
        $styles=implode("\n",$styleMatches[1]??[]);
        $body=preg_replace('/<script\\b[^>]*>[\\s\\S]*?<\\/script>/i','',$body);
        $body=preg_replace_callback('/href="(index|about|branches|categories|contact|gallery|products|product-detail)\\.html"/i',static fn($m)=>'href="'.($m[1]==='index'?'/':'/'.$m[1]).'"',$body);
        $body=str_replace('class="product-grid"','class="product-grid" data-cms-products',$body);
        $body=str_replace('class="grid-6"','class="grid-6" data-cms-categories',$body);
        if($slug==='branches')$body=str_replace('class="grid-3"','class="grid-3" data-cms-branches',$body);
        if($slug==='gallery')$body=str_replace('class="gallery-grid"','class="gallery-grid" data-cms-gallery',$body);
        if($slug==='product-detail')$body=str_replace('class="detail-grid"','class="detail-grid" data-cms-product-detail',$body);
        if($slug==='index'){
            $siteBlocks=[];
            foreach(['topnav'=>['<div class="top-bar">','</div>'],'navbar'=>['<nav class="navbar"','</nav>'],'hero'=>['<section class="hero-slider">','</section>'],'about-preview'=>['class="about-preview"','</div>'],'youtube'=>['<section class="video-section" id="videoSection">','</section>'],'footer'=>['<footer class="footer">','</footer>']] as $key=>$markers){
                $start=strpos($body,$markers[0]);if($start===false)continue;if($key==='about-preview')$start=strrpos(substr($body,0,$start),'<div');if($start===false)continue;$tag=match($key){'topnav','about-preview'=>'div','navbar'=>'nav','hero','youtube'=>'section','footer'=>'footer',default=>'div'};$tagPattern='~</?'.$tag.'\\b[^>]*>~i';preg_match_all($tagPattern,$body,$tagMatches,PREG_OFFSET_CAPTURE,$start);$depth=0;$end=null;foreach($tagMatches[0] as [$matchedTag,$offset]){if(str_starts_with($matchedTag,'</'))$depth--;else $depth++;if($depth===0){$end=$offset+strlen($matchedTag);break;}}if($end===null)continue;$block=substr($body,$start,$end-$start);$siteBlocks[$key]=$block;$body=substr_replace($body,'<!--cms-section:'.$key.'-->',$start,$end-$start);
            }
            $aboutFile=rtrim($directory,'/\\').DIRECTORY_SEPARATOR.'about.html';if(is_file($aboutFile)){$aboutHtml=file_get_contents($aboutFile);if(preg_match('/<div\\b(?=[^>]*\\bclass=["\'][^"\']*\\babout-grid\\b[^"\']*["\'])[^>]*>/i',$aboutHtml,$aboutOpen,PREG_OFFSET_CAPTURE)){$aboutStart=$aboutOpen[0][1];preg_match_all('/<\\/?div\\b[^>]*>/i',$aboutHtml,$aboutTags,PREG_OFFSET_CAPTURE,$aboutStart);$aboutDepth=0;foreach($aboutTags[0] as [$aboutTag,$aboutOffset]){if(str_starts_with($aboutTag,'</'))$aboutDepth--;else $aboutDepth++;if($aboutDepth===0){$siteBlocks['about-preview']=substr($aboutHtml,$aboutStart,$aboutOffset+strlen($aboutTag)-$aboutStart);break;}}}}
            preg_match_all('/<section\\b[^>]*>[\\s\\S]*?<\\/section>/i',$body,$sections);
            $sectionKeys=['category-showcase','product-showcase','testimonials','wholesale-cta'];
            foreach($sections[0]??[] as $index=>$block){$key=$sectionKeys[$index]??null;if(!$key)continue;$siteBlocks[$key]=$block;$body=str_replace($block,'<!--cms-section:'.$key.'-->',$body);}
            $titles=['topnav'=>'Top notification bar','navbar'=>'Main navigation','hero'=>'Hero slider','category-showcase'=>'Category showcase','product-showcase'=>'Featured products','about-preview'=>'Our story preview','testimonials'=>'Customer testimonials','youtube'=>'YouTube feature','wholesale-cta'=>'Wholesale call to action','footer'=>'Footer'];
            foreach($siteBlocks as $key=>$block)\App\Models\Content::updateOrCreate(['app_client_id'=>$client->app_client_id,'type'=>'site','slug'=>$key],['title'=>$titles[$key]??ucfirst(str_replace('-',' ',$key)),'body'=>$block,'is_published'=>true,'sort_order'=>array_search($key,array_keys($titles),true)]);
        }
        $content=($styles?'<style>'.$styles.'</style>':'').$body;
        \App\Models\Content::updateOrCreate(['app_client_id'=>$client->app_client_id,'type'=>'page','slug'=>$slug],['title'=>$title,'body'=>$content,'is_published'=>true]);
        $this->info("Imported {$slug}");
    }
    return self::SUCCESS;
})->purpose('Import the original storefront pages into a client CMS as editable published pages');
