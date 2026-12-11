<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;use App\Models\Inquiry;use Illuminate\Http\Request;
class InquiryController extends Controller {public function store(Request $r){$data=$r->validate(['name'=>'required|string|max:120','email'=>'nullable|email|max:190','phone'=>'nullable|string|max:30','subject'=>'nullable|string|max:190','message'=>'required|string|max:5000']);$data['app_client_id']=$r->attributes->get('apiClient')->app_client_id;$inquiry=Inquiry::create($data);return response()->json(['message'=>'Inquiry received','id'=>$inquiry->id],201);}}
