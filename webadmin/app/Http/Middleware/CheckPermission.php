<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $module)
    {
        $user = $request->user();
        if (!$user || $user->user_type === 'superadmin') return $next($request);
        abort_unless($user->app_client_id, 403);

        $action = match ($request->route()->getActionMethod()) {
            'index', 'show' => 'view',
            'create', 'store' => 'create',
            'edit', 'update' => 'update',
            'destroy' => 'delete',
            default => 'view',
        };
        abort_unless($user->hasPermission($module, $action), 403);
        return $next($request);
    }
}
