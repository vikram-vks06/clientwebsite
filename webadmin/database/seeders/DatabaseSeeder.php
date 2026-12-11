<?php
namespace Database\Seeders;
use App\Models\User;use Illuminate\Database\Seeder;use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder {public function run():void{$email=env('SUPERADMIN_EMAIL');$password=env('SUPERADMIN_PASSWORD');if(!$email||!$password)throw new \RuntimeException('Set SUPERADMIN_EMAIL and SUPERADMIN_PASSWORD before seeding.');User::firstOrCreate(['email'=>$email],['name'=>env('SUPERADMIN_NAME','Site Owner'),'password'=>Hash::make($password),'user_type'=>'superadmin','is_active'=>true]);}}
