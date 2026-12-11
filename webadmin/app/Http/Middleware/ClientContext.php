<?php
namespace App\Http\Middleware;
use Closure;use Illuminate\Http\Request;
class ClientContext {public function handle(Request $request,Closure $next){$user=$request->user();if(!$user||!$user->is_active)abort(403);if($user->user_type!=='superadmin'){$request->session()->put('app_client_id',$user->app_client_id);}elseif(!$request->session()->has('app_client_id')){$request->session()->put('app_client_id',null);}view()->share('currentClientId',$request->session()->get('app_client_id'));return $next($request);}}
