<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ClientPermissionController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\NavigationController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\HeroSlideController;
use App\Http\Controllers\Admin\ClientReviewController;
use App\Http\Controllers\Admin\PageSectionController;
Route::get('/media/{path}', function (string $path) {
    abort_if(str_contains($path, "\\") || collect(explode('/', $path))->contains(fn ($part) => $part === '..' || $part === '.' || $part === ''), 404);
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    abort_unless($disk->exists($path), 404);
    return $disk->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
})->where('path', '.*')->name('public-storage');
Route::middleware('guest')->group(function(){
    Route::get('/login',[AuthController::class,'form'])->name('login');
    Route::post('/login',[AuthController::class,'login'])->middleware('throttle:5,1');
});
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth')->name('logout');
Route::middleware(['auth','client.context'])->prefix('admin')->name('admin.')->group(function(){
    Route::get('/',DashboardController::class)->name('dashboard');
    Route::get('/clients',[ClientController::class,'index'])->middleware('superadmin')->name('clients.index');
    Route::post('/clients',[ClientController::class,'store'])->middleware('superadmin')->name('clients.store');
    Route::post('/client',[ClientController::class,'select'])->middleware('superadmin')->name('client.select');
    Route::resource('videos',VideoController::class)->except(['show'])->middleware('permission:videos');
    Route::resource('branches',BranchController::class)->except(['show'])->middleware('permission:branches');
    Route::resource('inquiries',InquiryController::class)->except(['show'])->middleware('permission:inquiries');
    Route::resource('roles',RoleController::class)->parameters(['roles'=>'record'])->except(['show'])->middleware('permission:roles');
    Route::resource('users',UserController::class)->parameters(['users'=>'record'])->except(['show'])->middleware('permission:users');
    Route::resource('permissions',ClientPermissionController::class)->except(['show'])->middleware('superadmin');
    Route::resource('modules',ModuleController::class)->parameters(['modules'=>'record'])->except(['show'])->middleware('superadmin');
    Route::resource('categories',CategoryController::class)->parameters(['categories'=>'record'])->except(['show'])->middleware('permission:categories');
    Route::resource('products',ProductController::class)->parameters(['products'=>'record'])->except(['show'])->middleware('permission:products');
    Route::resource('galleries',GalleryController::class)->parameters(['galleries'=>'record'])->except(['show'])->middleware('permission:galleries');
    Route::resource('navigation',NavigationController::class)->parameters(['navigation'=>'record'])->except(['show'])->middleware('permission:navigation');
    Route::resource('slides',HeroSlideController::class)->parameters(['slides'=>'record'])->except(['show'])->middleware('permission:slides');
    Route::resource('reviews',ClientReviewController::class)->parameters(['reviews'=>'record'])->except(['show'])->middleware('permission:reviews');
    Route::post('page-sections/reorder',[PageSectionController::class,'reorder'])->middleware('permission:page-sections')->name('page-sections.reorder');
    Route::put('page-sections/seo/{pageId}',[PageSectionController::class,'seo'])->middleware('permission:page-sections')->name('page-sections.seo');
    Route::put('page-sections/site-settings/{pageId}',[PageSectionController::class,'siteSettings'])->middleware('permission:page-sections')->name('page-sections.site-settings');
    Route::put('page-sections/activate/{pageId}',[PageSectionController::class,'activate'])->middleware('permission:page-sections')->name('page-sections.activate');
    Route::resource('page-sections',PageSectionController::class)->parameters(['page-sections'=>'record'])->except(['show'])->middleware('permission:page-sections');
    foreach(['pages','sections'] as $module){
        Route::resource($module,ResourceController::class)->parameters([$module=>'record'])->middleware("permission:$module");
    }
});
