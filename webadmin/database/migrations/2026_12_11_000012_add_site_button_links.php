<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {foreach(DB::table('site_settings')->get(['id','data']) as $row){$data=json_decode($row->data,true)?:[];foreach(['top_button_url','nav_button_url','mobile_button_url'] as $key)if(!array_key_exists($key,$data))$data[$key]='/contact';DB::table('site_settings')->where('id',$row->id)->update(['data'=>json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);}}
 public function down():void {throw new RuntimeException('Site button links contain managed content and cannot be removed automatically.');}
};
