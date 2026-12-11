<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class VideoController extends Controller {
 private function clientId(Request $r):?string{return $r->user()->user_type==='superadmin'?$r->session()->get('app_client_id'):$r->user()->app_client_id;}
 private function scoped(Request $r){$q=Video::query();if($id=$this->clientId($r))$q->where('app_client_id',$id);return $q;}
 private function rules(Request $r,bool $update=false,bool $hasVideo=false):array{$source=$r->input('source','link');$linkRequired=$source==='link'?'required':'nullable';$fileRequired=$source==='upload'?($update&&$hasVideo?'nullable':'required'):'nullable';return ['name'=>[$update?'sometimes':'required','string','max:120'],'title'=>[$update?'sometimes':'required','string','max:190'],'description'=>['nullable','string','max:5000'],'sort_order'=>['nullable','integer','min:0'],'is_active'=>['nullable','boolean'],'source'=>['required','in:link,upload'],'video_link'=>[$linkRequired,'url','regex:/^https?:\/\/.+/i','max:2048'],'video_file'=>[$fileRequired,'file','mimes:mp4,webm,mov','max:512000']];}
 public function index(Request $r){return view('admin.videos',['records'=>$this->scoped($r)->orderBy('sort_order')->orderByDesc('id')->paginate(25)]);}
 public function create(){return view('admin.video-form',['record'=>null]);}
 public function store(Request $r){$data=$r->validate($this->rules($r));$id=$this->clientId($r)??$r->input('app_client_id');abort_unless($id,422,'Select a client first.');$path=$r->file('video_file')?->store('videos','public');Video::create(['app_client_id'=>$id,'name'=>$data['name'],'title'=>$data['title'],'description'=>$data['description']??null,'video_link'=>$data['source']==='link'?$data['video_link']:null,'video_path'=>$path,'sort_order'=>$data['sort_order']??0,'is_active'=>$r->boolean('is_active')]);return redirect()->route('admin.videos.index')->with('success','Video created.');}
 public function edit(Request $r,int $video){return view('admin.video-form',['record'=>$this->scoped($r)->findOrFail($video)]);}
 public function update(Request $r,int $video){$item=$this->scoped($r)->findOrFail($video);$data=$r->validate($this->rules($r,true,(bool)$item->video_path));$path=$item->video_path;$link=$item->video_link;if($r->file('video_file')){if($path)Storage::disk('public')->delete($path);$path=$r->file('video_file')->store('videos','public');$link=null;}elseif($data['source']==='link'&&$r->filled('video_link')){if($path)Storage::disk('public')->delete($path);$path=null;$link=$data['video_link'];}elseif($data['source']==='upload')$link=null;$item->update(['name'=>$data['name']??$item->name,'title'=>$data['title']??$item->title,'description'=>$data['description']??null,'video_link'=>$link,'video_path'=>$path,'sort_order'=>$data['sort_order']??$item->sort_order,'is_active'=>$r->boolean('is_active')]);return redirect()->route('admin.videos.index')->with('success','Video updated.');}
 public function destroy(Request $r,int $video){$item=$this->scoped($r)->findOrFail($video);if($item->video_path)Storage::disk('public')->delete($item->video_path);$item->delete();return back()->with('success','Video deleted.');}
}



