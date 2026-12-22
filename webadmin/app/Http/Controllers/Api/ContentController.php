<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\{Content,Category,Product,Branch,NavigationItem,HeroSlide,ClientReview,PageSection,SiteSetting};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ContentController extends Controller
{
    private function clientId(Request $request): string { return $request->attributes->get('apiClient')->app_client_id; }
    private function imageUrl(Request $request, ?string $image, ?int $type): ?string
    {
        if (!$image || $type !== 2) return $image;
        return $request->getSchemeAndHttpHost().'/media/'.str_replace('%2F', '/', rawurlencode($image));
    }
    private function sectionData(Request $request, PageSection $section, string $clientId): array
    {
        $data=($section->source && $section->source->app_client_id===$clientId && $section->source->section_type_id===$section->section_type_id)?$section->source->data:$section->data;
        $data=is_array($data)?$data:[];
        if($section->type->key==='story')$data['image']=$this->imageUrl($request,$data['image']??null,isset($data['image_link_type'])?(int)$data['image_link_type']:null);
        if($section->type->key==='team' && is_array($data['members']??null))foreach($data['members'] as &$member)if(is_array($member))$member['image']=$this->imageUrl($request,$member['image']??null,isset($member['image_link_type'])?(int)$member['image_link_type']:null);
        return $data;
    }
    public function pages(Request $request) { 
        return response()->json([
            'data'=>Content::forClient($this->clientId($request))
            ->where('type','page')->where('is_published',true)
            ->where('use_sections',true)
            ->orderBy('slug')
            ->get(['slug','title','updated_at'])])
            ->header('Cache-Control','private, no-store'); 
        }

    public function site(Request $request) { return response()->json(['data'=>Content::forClient($this->clientId($request))->where('type','site')->where('is_published',true)->orderBy('sort_order')->get()])->header('Cache-Control','private, no-store'); }
    public function navigation(Request $request) { $items=NavigationItem::forClient($this->clientId($request))->where('is_active',true)->orderBy('sort_order')->get();$build=function($parentId=null,$depth=1)use(&$build,$items){if($depth>3)return [];return $items->where('parent_id',$parentId)->values()->map(fn($item)=>['id'=>$item->id,'label'=>$item->label,'url'=>$item->url,'children'=>$build($item->id,$depth+1)])->all();};return response()->json(['data'=>$build()])->header('Cache-Control','private, no-store'); }
    public function slides(Request $request) { $slides=HeroSlide::forClient($this->clientId($request))->where('is_active',true)->where('is_published',true)->orderBy('sort_order')->orderBy('id')->get()->map(function($slide)use($request){$slide->image_url=$this->imageUrl($request,$slide->image,$slide->image_link_type);return $slide;});return response()->json(['data'=>$slides])->header('Cache-Control','private, no-store'); }
    public function reviews(Request $request) { $reviews=ClientReview::forClient($this->clientId($request))->where('is_active',true)->where('is_published',true)->orderBy('sort_order')->orderBy('id')->get()->map(fn($review)=>['id'=>$review->id,'name'=>$review->name,'role'=>$review->role,'review'=>$review->review,'rating'=>$review->rating,'image_url'=>$this->imageUrl($request,$review->image,$review->image_link_type)]); return response()->json(['data'=>$reviews])->header('Cache-Control','private, no-store'); }
    public function page(Request $request,string $slug) { 
        $page=Content::forClient($this->clientId($request))
                        ->where('type','page')
                        ->where('slug',$slug)
                        ->where('is_published',true)
                        ->firstOrFail(); 
        return response()->json(['data'=>$page])
        ->header('Cache-Control','private, no-store'); 
    }
    public function home(Request $request)
    {
        $id = $this->clientId($request);
        $page = Content::forClient($id)
            ->where('type', 'page')
            ->whereIn('slug', ['index', 'home'])
            ->where('is_published', true)
            ->orderByRaw("CASE WHEN slug = 'index' THEN 0 ELSE 1 END")
            ->firstOrFail();

        return $this->pageLayoutResponse($request, $page, $id);
    }
    public function pageLayout(Request $request, string $slug)
    {
        $id = $this->clientId($request);
        $page = Content::forClient($id)
            ->where('type', 'page')
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return $this->pageLayoutResponse($request, $page, $id);
    }
    private function pageLayoutResponse(Request $request, Content $page, string $clientId)
    {
        $sections = PageSection::where('app_client_id', $clientId)
            ->where('page_id', $page->id)
            ->where('is_published', true)
            ->with(['type', 'source'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn($section) => [
                'id' => $section->id,
                'type' => $section->type->key,
                'data' => $this->sectionData($request, $section, $clientId),
            ]);

        return response()->json([
            'data' => [
                'title' => $page->title,
                'seo_title' => $page->seo_title,
                'seo_description' => $page->seo_description,
                'has_layout' => (bool) $page->use_sections,
                'sections' => $sections,
            ],
        ])->header('Cache-Control', 'private, no-store');
    }
    public function siteSettings(Request $request) { $settings=SiteSetting::where('app_client_id',$this->clientId($request))->first();$data=$settings?->data??[];if(isset($data['logo']))$data['logo']=$this->imageUrl($request,$data['logo'],isset($data['logo_link_type'])?(int)$data['logo_link_type']:null);return response()->json(['data'=>$data?:new \stdClass()])->header('Cache-Control','private, no-store'); }
    public function categories(Request $request) { $perPage=min(max($request->integer('per_page',100),1),100); $data=Category::forClient($this->clientId($request))->where('is_active',true)->where('is_published',true)->orderBy('name')->paginate($perPage); $data->through(function($item)use($request){$item->image=$this->imageUrl($request,$item->image,$item->image_link_type);return $item;}); return response()->json(['data'=>$data]); }
    public function products(Request $request) { $query=Product::with('category:id,name,slug')->forClient($this->clientId($request))->where('is_active',true)->where('is_published',true)->orderBy('created_at','desc'); if($request->filled('category')) $query->where('category_id',$request->integer('category')); $perPage=min(max($request->integer('per_page',100),1),100); $data=$query->paginate($perPage); $data->through(function($item)use($request){$item->image=$this->imageUrl($request,$item->image,$item->image_link_type);return $item;}); return response()->json(['data'=>$data]); }
    public function product(Request $request,Product $product) { abort_unless($product->app_client_id===$this->clientId($request)&&$product->is_active&&$product->is_published,404); $product->image=$this->imageUrl($request,$product->image,$product->image_link_type); return response()->json(['data'=>$product->load('category:id,name,slug')]); }
    public function branches(Request $request) { return response()->json(['data'=>Branch::forClient($this->clientId($request))->where('is_active',true)->orderBy('name')->get()]); }
    public function gallery(Request $request) { $perPage=min(max($request->integer('per_page',100),1),100); $data=DB::table('galleries')->where('app_client_id',$this->clientId($request))->where('is_active',true)->orderBy('sort_order')->paginate($perPage); $data->through(function($item)use($request){$item->image=$this->imageUrl($request,$item->image,$item->image_link_type);return $item;}); return response()->json(['data'=>$data]); }
}
