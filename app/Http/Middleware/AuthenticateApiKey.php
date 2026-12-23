<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        $key = $token
            ? DB::table('api_keys')->where('key_hash', hash('sha256', $token))->first()
            : null;

        abort_unless($key, 401, 'Invalid API key.');

        $request->attributes->set('api_key_id', $key->id);
        $request->attributes->set('merchant_id', $key->merchant_id);

        return $next($request);
    }
}
