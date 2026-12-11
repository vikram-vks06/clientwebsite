<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            if (!Schema::hasColumn('modules', 'route_name')) $table->string('route_name', 190)->nullable()->after('slug');
            if (!Schema::hasColumn('modules', 'icon')) $table->string('icon', 80)->nullable()->after('route_name');
            if (Schema::hasColumn('modules', 'is_group')) $table->dropColumn('is_group');
        });

        $routes = [
            'pages'=>'admin.pages.index','sections'=>'admin.sections.index','navigation'=>'admin.navigation.index',
            'categories'=>'admin.categories.index','products'=>'admin.products.index','galleries'=>'admin.galleries.index',
            'videos'=>'admin.videos.index','branches'=>'admin.branches.index','inquiries'=>'admin.inquiries.index',
            'users'=>'admin.users.index','roles'=>'admin.roles.index',
        ];
        $icons = ['pages'=>'fa-file-lines','sections'=>'fa-table-columns','navigation'=>'fa-list','categories'=>'fa-tags','products'=>'fa-gem','galleries'=>'fa-images','videos'=>'fa-circle-play','branches'=>'fa-location-dot','inquiries'=>'fa-comments','users'=>'fa-users','roles'=>'fa-shield-halved'];
        foreach ($routes as $slug=>$route) DB::table('modules')->where('slug',$slug)->update(['route_name'=>$route,'icon'=>$icons[$slug]]);

        $website = DB::table('modules')->where('slug','website-content')->value('id');
        if ($website && !DB::table('modules')->where('slug','slides')->exists()) {
            DB::table('modules')->insert(['parent_id'=>$website,'name'=>'Hero slider','slug'=>'slides','route_name'=>'admin.slides.index','icon'=>'fa-images','sort_order'=>25,'created_at'=>now(),'updated_at'=>now()]);
        }

        Schema::table('permissions', function (Blueprint $table) {
            if (!Schema::hasColumn('permissions', 'module_id')) $table->unsignedBigInteger('module_id')->nullable()->after('app_client_id');
            if (!Schema::hasColumn('permissions', 'name')) $table->string('name', 120)->nullable()->after('module_id');
            if (!Schema::hasColumn('permissions', 'permission')) $table->string('permission', 190)->nullable()->after('name');
        });

        if (DB::select("SHOW INDEX FROM permissions WHERE Key_name = ?", ['permissions_app_client_id_module_unique'])) {
            Schema::table('permissions', fn (Blueprint $table) => $table->dropUnique('permissions_app_client_id_module_unique'));
        }

        if (!Schema::hasTable('user_permissions')) Schema::create('user_permissions', function (Blueprint $table) {
            $table->id();
            $table->uuid('app_client_id')->index();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->foreign('app_client_id')->references('app_client_id')->on('app_clients')->cascadeOnDelete();
            $table->unique(['app_client_id','user_id','permission_id'],'user_permissions_client_user_permission_unique');
        });

        $actionMap = [
            'can_view'=>['View records','view'],
            'can_create'=>['Create records','create'],
            'can_update'=>['Update records','update'],
            'can_delete'=>['Delete records','delete'],
        ];
        foreach (DB::table('permissions')->whereNull('module_id')->get() as $legacy) {
            $module = DB::table('modules')->where('slug',$legacy->module)->first();
            if (!$module) {
                $moduleId = DB::table('modules')->insertGetId(['name'=>ucfirst($legacy->module),'slug'=>$legacy->module,'route_name'=>'admin.'.$legacy->module.'.index','sort_order'=>90,'created_at'=>now(),'updated_at'=>now()]);
                $module = DB::table('modules')->where('id',$moduleId)->first();
            }
            $grantedRoleIds = DB::table('role_permissions')->where('permission_id',$legacy->id)->pluck('role_id');
            $assignedUsers = $grantedRoleIds->isEmpty() ? collect() : DB::table('user_roles')->where('app_client_id',$legacy->app_client_id)->whereIn('role_id',$grantedRoleIds)->pluck('user_id');
            foreach ($actionMap as $column=>[$name,$action]) {
                if (!(bool)$legacy->{$column}) continue;
                $permissionKey = $module->slug.'.'.$action;
                $existing = DB::table('permissions')->where('app_client_id',$legacy->app_client_id)->where('permission',$permissionKey)->first();
                $permissionId = $existing?->id;
                if (!$permissionId) {
                    $permissionId = DB::table('permissions')->insertGetId([
                        'app_client_id'=>$legacy->app_client_id,'module'=>$module->slug,'module_id'=>$module->id,'name'=>$name,'permission'=>$permissionKey,
                    ]);
                }
                foreach ($assignedUsers as $userId) DB::table('user_permissions')->insertOrIgnore(['app_client_id'=>$legacy->app_client_id,'user_id'=>$userId,'permission_id'=>$permissionId]);
            }
            DB::table('role_permissions')->where('permission_id',$legacy->id)->delete();
            DB::table('permissions')->where('id',$legacy->id)->delete();
        }

        foreach (DB::table('app_clients')->get(['app_client_id']) as $client) {
            foreach (DB::table('modules')->get(['id','slug']) as $module) {
                foreach ($actionMap as $column=>[$name,$action]) {
                    $key=$module->slug.'.'.$action;
                    if (!DB::table('permissions')->where('app_client_id',$client->app_client_id)->where('permission',$key)->exists()) {
                        DB::table('permissions')->insert(['app_client_id'=>$client->app_client_id,'module'=>$module->slug,'module_id'=>$module->id,'name'=>$name,'permission'=>$key]);
                    }
                }
            }
        }

        $sectionsModule=DB::table('modules')->where('slug','sections')->first();
        $slidesModule=DB::table('modules')->where('slug','slides')->first();
        if($sectionsModule&&$slidesModule){
            $sectionGrants=DB::table('user_permissions')->join('permissions','permissions.id','=','user_permissions.permission_id')->where('permissions.module_id',$sectionsModule->id)->get(['user_permissions.app_client_id','user_permissions.user_id','permissions.permission']);
            foreach($sectionGrants as $grant){
                $action=substr($grant->permission,strrpos($grant->permission,'.')+1);
                $slidePermission=DB::table('permissions')->where('app_client_id',$grant->app_client_id)->where('permission','slides.'.$action)->first();
                if($slidePermission)DB::table('user_permissions')->insertOrIgnore(['app_client_id'=>$grant->app_client_id,'user_id'=>$grant->user_id,'permission_id'=>$slidePermission->id]);
            }
        }

        Schema::table('permissions', function (Blueprint $table) {
            // The legacy client/module unique index was dropped before expanding permissions.
            $table->dropColumn(['module','can_view','can_create','can_update','can_delete']);
            $table->foreign('module_id')->references('id')->on('modules')->cascadeOnDelete();
            $table->unique(['app_client_id','permission'],'permissions_client_key_unique');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('This migration changes permission records into individual permission keys and cannot be safely reversed.');
    }
};
