<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private array $tables = ['categories', 'products', 'galleries', 'hero_slides', 'contents'];

    public function up(): void
    {
        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedTinyInteger('image_link_type')->nullable()->after('image')->comment('1 = URL, 2 = upload');
            });
            DB::table($name)->whereNotNull('image')->where('image', '!=', '')->orderBy('id')->chunkById(200, function ($rows) use ($name) {
                foreach ($rows as $row) {
                    $path = trim($row->image);
                    $type = preg_match('~^(?:https?://|/|data:)~i', $path) ? 1 : (str_starts_with($path, 'images/') ? 2 : 1);
                    DB::table($name)->where('id', $row->id)->update(['image_link_type' => $type]);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $name) Schema::table($name, fn (Blueprint $table) => $table->dropColumn('image_link_type'));
    }
};
