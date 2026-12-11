<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class VideoController extends Controller {
 public function index(Request $r){$client=$r->attributes->get('apiClient');$videos=Video::forClient($client->app_client_id)->where('is_active',true)->orderBy('sort_order')->orderBy('id')->get(['id','name','title','description','video_link','video_path','sort_order'])->map(fn($v)=>['id'=>$v->id,'name'=>$v->name,'title'=>$v->title,'description'=>$v->description,'video_type'=>$v->video_path?'upload':'link','video_url'=>$v->video_path?$r->getSchemeAndHttpHost().'/media/'.str_replace('%2F','/',rawurlencode($v->video_path)):$v->video_link,'sort_order'=>$v->sort_order]);return response()->json(['data'=>$videos])->header('Cache-Control','private, no-store');}
}
