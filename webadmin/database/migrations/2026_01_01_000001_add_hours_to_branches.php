<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { if(!Schema::hasColumn('branches','hours')) Schema::table('branches',fn(Blueprint $table)=>$table->string('hours')->nullable()->after('address')); }
    public function down(): void { if(Schema::hasColumn('branches','hours')) Schema::table('branches',fn(Blueprint $table)=>$table->dropColumn('hours')); }
};
