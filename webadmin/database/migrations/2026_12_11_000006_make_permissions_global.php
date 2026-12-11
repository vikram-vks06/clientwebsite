<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        DB::transaction(function () {
            foreach (DB::table('permissions')->orderBy('id')->get()->groupBy('permission') as $key => $records) {
                if ($records->pluck('module_id')->unique()->count() > 1) {
                    throw new RuntimeException("Permission key {$key} belongs to more than one module.");
                }
                $master = $records->first();
                foreach ($records->skip(1) as $duplicate) {
                    foreach (DB::table('user_permissions')->where('permission_id', $duplicate->id)->get() as $grant) {
                        DB::table('user_permissions')->insertOrIgnore(['app_client_id' => $grant->app_client_id, 'user_id' => $grant->user_id, 'permission_id' => $master->id]);
                    }
                    foreach (DB::table('role_permissions')->where('permission_id', $duplicate->id)->get() as $grant) {
                        DB::table('role_permissions')->insertOrIgnore(['app_client_id' => $grant->app_client_id, 'role_id' => $grant->role_id, 'permission_id' => $master->id]);
                    }
                    DB::table('permissions')->where('id', $duplicate->id)->delete();
                }
            }
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->dropForeign(['app_client_id']);
            $table->dropUnique('permissions_client_key_unique');
            $table->dropIndex('permissions_app_client_id_index');
            $table->dropColumn('app_client_id');
            $table->unique('permission');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Restoring client-specific permission definitions requires a data migration.');
    }
};
