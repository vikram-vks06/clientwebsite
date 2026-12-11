<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\{Client,Permission,NavigationItem,Module};use Illuminate\Http\Request;use Illuminate\Support\Str;
class ClientController extends Controller {
 public function index(){return view('admin.clients',['clients'=>Client::latest()->get()]);}
 public function store(Request $r){$data=$r->validate(['name'=>'required|string|max:190','client_code'=>'required|string|max:64|alpha_dash|unique:app_clients,client_code']);$id=(string)Str::uuid();$secret=Str::random(48);$client=Client::create(['app_client_id'=>$id,'name'=>$data['name'],'client_code'=>$data['client_code'],'client_key'=>hash('sha256',$secret),'is_active'=>true]);foreach([['Home','/',1],['Our Story','/about',2],['Collections','/products',3],['Categories','/categories',4],['Gallery','/gallery',5],['Branches','/branches',6],['Contact','/contact',7]] as [$label,$url,$order])NavigationItem::create(['app_client_id'=>$id,'label'=>$label,'url'=>$url,'sort_order'=>$order,'is_active'=>true]);return redirect()->route('admin.clients.index')->with('newClient',['id'=>$client->app_client_id,'code'=>$client->client_code,'key'=>$secret]);}
 public function select(Request $r){$data=$r->validate(['app_client_id'=>['nullable','uuid',\Illuminate\Validation\Rule::exists('app_clients','app_client_id')->where('is_active',true)]]);$r->session()->put('app_client_id',$data['app_client_id']??null);$r->session()->save();return back()->with('success',empty($data['app_client_id'])?'Showing all clients.':'Client workspace selected.');}
}
