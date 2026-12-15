<?php

namespace App\Http\Middleware;

use Modules\Auth\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $plainTextToken = $request->bearerToken();
        if (! $plainTextToken) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $token = DB::table('api_tokens')->where('token_hash', hash('sha256', $plainTextToken))->first();
        if (! $token) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($token->expires_at && now()->greaterThanOrEqualTo($token->expires_at)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $user = User::find($token->id_pengguna);
        if (! $user || ! $user->isAktif()) {
            return response()->json(['message' => 'This account is inactive.'], 403);
        }

        DB::table('api_tokens')->where('id', $token->id)->update(['last_used_at' => now()]);
        $request->attributes->set('api_token_id', $token->id);
        Auth::setUser($user);

        return $next($request);
    }
}
