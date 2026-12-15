<?php
namespace App\Http\Middleware;
use Closure;use Illuminate\Http\Request;
use App\Models\Client;

class ClientKey {
    public function handle(Request $request,Closure $next)
    {
        $id=$request->header('X-Client-Id');
        $key=$request->header('X-Client-Key');
        
        if(!$id||!$key)
            return response()->json(['message'=>'Client credentials required'],401);

        $client=Client::where('app_client_id',$id)
               // ->where('client_key',hash('sha256',$key))
                ->where('client_key',$key)
                ->where('is_active',1)->first();
        
        if(!$client)
            return response()->json(['message'=>'Invalid client credentials'],401);
            $request->attributes->set('apiClient',$client);
            return $next($request);
    }
}
