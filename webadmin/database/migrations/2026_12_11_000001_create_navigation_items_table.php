<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        Schema::create('navigation_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('app_client_id')->index();
            $table->foreignId('parent_id')->nullable()->constrained('navigation_items')->cascadeOnDelete();
            $table->string('label',120);
            $table->string('url',500);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->foreign('app_client_id')->references('app_client_id')->on('app_clients')->cascadeOnDelete();
        });
        foreach (DB::table('app_clients')->get(['app_client_id']) as $client) {
            DB::table('permissions')->updateOrInsert(['app_client_id'=>$client->app_client_id,'module'=>'navigation'],['can_view'=>false,'can_create'=>false,'can_update'=>false,'can_delete'=>false]);
            $this->seedMenu($client->app_client_id);
        }
    }
    public function down(): void { Schema::dropIfExists('navigation_items'); }
    private function seedMenu(string $clientId): void {
        foreach ([['Home','/',1],['Our Story','/about',2],['Collections','/products',3],['Categories','/categories',4],['Gallery','/gallery',5],['Branches','/branches',6],['Contact','/contact',7]] as [$label,$url,$order]) {
            DB::table('navigation_items')->insert(['app_client_id'=>$clientId,'label'=>$label,'url'=>$url,'sort_order'=>$order,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
        }
    }
};
