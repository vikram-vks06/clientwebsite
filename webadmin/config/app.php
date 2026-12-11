<?php
return [
 'name'=>env('APP_NAME','Rajni Web Admin'),'env'=>env('APP_ENV','production'),'debug'=>(bool)env('APP_DEBUG',false),'url'=>env('APP_URL','http://localhost'),'timezone'=>'Asia/Kolkata','locale'=>'en','fallback_locale'=>'en','key'=>env('APP_KEY'),'cipher'=>'AES-256-CBC','providers'=>Illuminate\Support\ServiceProvider::defaultProviders()->merge([App\Providers\AppServiceProvider::class])->toArray(),
];
