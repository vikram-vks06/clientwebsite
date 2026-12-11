<?php
use Illuminate\Database\Migrations\Migration;use Illuminate\Database\Schema\Blueprint;use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('videos',function(Blueprint $t){$t->id();$t->uuid('app_client_id')->index();$t->string('name',120);$t->string('title',190);$t->text('description')->nullable();$t->string('video_link',2048)->nullable();$t->string('video_path',2048)->nullable();$t->unsignedInteger('sort_order')->default(0);$t->boolean('is_active')->default(true);$t->timestamps();$t->foreign('app_client_id')->references('app_client_id')->on('app_clients')->cascadeOnDelete();});}
 public function down():void {Schema::dropIfExists('videos');}
};
