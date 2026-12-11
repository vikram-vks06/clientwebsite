<?php
namespace App\Http\Middleware;
use Closure;use Illuminate\Http\Request;
class EnsureSuperadmin {public function handle(Request $request,Closure $next){abort_unless($request->user()?->user_type==='superadmin',403);return $next($request);}}
