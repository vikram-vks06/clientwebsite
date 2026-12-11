<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\{Client,Content,Product,Inquiry};use Illuminate\Http\Request;
class DashboardController extends Controller {public function __invoke(Request $r){$id=$r->session()->get('app_client_id');$scope=fn($q)=>$id?$q->where('app_client_id',$id):$q;return view('admin.dashboard',['clients'=>Client::where('is_active',true)->get(),'clientId'=>$id,'stats'=>['pages'=>$scope(Content::query())->count(),'products'=>$scope(Product::query())->count(),'inquiries'=>$scope(Inquiry::query())->count()]]);}}
