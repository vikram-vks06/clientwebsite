<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\VideoController;
Route::prefix('v1')->middleware('client.key')->group(function(){
 Route::get('/pages', [ContentController::class,'pages']);
 Route::get('/pages/{slug}', [ContentController::class,'page']);
 Route::get('/home', [ContentController::class,'home']);
 Route::get('/page-layout/{slug}', [ContentController::class,'pageLayout']);
 Route::get('/site', [ContentController::class,'site']);
 Route::get('/site-settings', [ContentController::class,'siteSettings']);
 Route::get('/navigation', [ContentController::class,'navigation']);
 Route::get('/slides', [ContentController::class,'slides']);
 Route::get('/reviews', [ContentController::class,'reviews']);
 Route::get('/categories', [ContentController::class,'categories']);
 Route::get('/products', [ContentController::class,'products']);
 Route::get('/products/{product}', [ContentController::class,'product']);
 Route::get('/branches', [ContentController::class,'branches']);
 Route::get('/gallery', [ContentController::class,'gallery']);
 Route::get('/videos',[VideoController::class,'index']);
 Route::post('/inquiries', [InquiryController::class,'store'])->middleware('throttle:10,1');
});


