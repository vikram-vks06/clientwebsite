<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_group')->default(false);
            $table->timestamps();
        });

        $now = now();
        $groups = [
            ['name' => 'Website content', 'slug' => 'website-content', 'sort_order' => 10],
            ['name' => 'Store operations', 'slug' => 'store-operations', 'sort_order' => 20],
            ['name' => 'Administration', 'slug' => 'administration', 'sort_order' => 30],
        ];

        foreach ($groups as $group) {
            $groupIds[$group['slug']] = DB::table('modules')->insertGetId([
                ...$group,
                'is_group' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $children = [
            'website-content' => ['pages', 'sections', 'navigation', 'categories', 'products', 'galleries', 'videos'],
            'store-operations' => ['branches', 'inquiries'],
            'administration' => ['users', 'roles'],
        ];

        foreach ($children as $parentSlug => $slugs) {
            foreach ($slugs as $index => $slug) {
                DB::table('modules')->insert([
                    'parent_id' => $groupIds[$parentSlug],
                    'name' => ucfirst($slug),
                    'slug' => $slug,
                    'sort_order' => ($index + 1) * 10,
                    'is_group' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('modules');
    }
};
