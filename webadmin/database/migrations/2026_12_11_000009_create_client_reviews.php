<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('client_reviews', function (Blueprint $table) {
            $table->id();
            $table->uuid('app_client_id')->index();
            $table->foreign('app_client_id')->references('app_client_id')->on('app_clients')->cascadeOnDelete();
            $table->string('name', 190);
            $table->string('role', 190)->nullable();
            $table->text('review');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->string('image', 2048)->nullable();
            $table->unsignedTinyInteger('image_link_type')->nullable()->comment('1 = URL, 2 = upload');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->index(['app_client_id', 'is_active', 'is_published', 'sort_order'], 'reviews_client_public_index');
        });

        $moduleId = DB::table('modules')->where('slug', 'reviews')->value('id');
        if (!$moduleId) {
            $moduleId = DB::table('modules')->insertGetId([
                'parent_id' => DB::table('modules')->where('slug', 'website-content')->value('id'),
                'name' => 'Client reviews', 'slug' => 'reviews', 'route_name' => 'admin.reviews.index',
                'icon' => 'fa-comments', 'sort_order' => 85, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach (['view'=>'View records','create'=>'Create records','update'=>'Update records','delete'=>'Delete records'] as $action=>$name) {
            DB::table('permissions')->updateOrInsert(['permission'=>'reviews.'.$action], ['module_id'=>$moduleId,'name'=>$name]);
        }

        // Import the testimonial cards already present in each client's CMS sections.
        foreach (DB::table('contents')->where('type', 'site')->whereNotNull('body')->get(['app_client_id', 'body']) as $section) {
            if (!str_contains($section->body, 'testimonial-card')) continue;
            $dom = new DOMDocument();
            $previous = libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="UTF-8">'.$section->body);
            libxml_clear_errors(); libxml_use_internal_errors($previous);
            $xpath = new DOMXPath($dom);
            $cards = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " testimonial-card ")]');
            foreach ($cards as $index => $card) {
                $find = fn ($class) => $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " '.$class.' ")]', $card)->item(0);
                $name = trim($find('author-name')?->textContent ?? '');
                $review = trim($find('quote')?->textContent ?? '', " \t\n\r\0\x0B\"“”");
                if ($name === '' || $review === '') continue;
                $image = $xpath->query('.//img', $card)->item(0)?->getAttribute('src') ?: null;
                $stars = trim($find('stars')?->textContent ?? '');
                $rating = mb_substr_count($stars, '★');
                DB::table('client_reviews')->insert([
                    'app_client_id'=>$section->app_client_id, 'name'=>$name, 'role'=>trim($find('author-role')?->textContent ?? '') ?: null,
                    'review'=>$review, 'rating'=>$rating >= 1 && $rating <= 5 ? $rating : 5,
                    'image'=>$image, 'image_link_type'=>$image ? (preg_match('~^https?://~i', $image) || str_starts_with($image, '/') ? 1 : 2) : null,
                    'sort_order'=>$index, 'is_active'=>true, 'is_published'=>true, 'created_at'=>now(), 'updated_at'=>now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Removing client reviews would delete managed review data.');
    }
};
