<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->uuid('app_client_id')->index();
            $table->string('eyebrow', 120)->nullable();
            $table->string('title', 190);
            $table->string('highlight', 190)->nullable();
            $table->text('description')->nullable();
            $table->string('image', 2048)->nullable();
            $table->string('image_alt', 190)->nullable();
            $table->string('primary_label', 120)->nullable();
            $table->string('primary_url', 500)->nullable();
            $table->string('secondary_label', 120)->nullable();
            $table->string('secondary_url', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->foreign('app_client_id')->references('app_client_id')->on('app_clients')->cascadeOnDelete();
            $table->index(['app_client_id', 'is_active', 'is_published', 'sort_order'], 'hero_slides_public_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_slides');
    }
};
