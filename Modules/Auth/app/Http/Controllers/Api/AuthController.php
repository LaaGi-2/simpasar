<?php

namespace Modules\Auth\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Modules\Auth\Models\User;
use Modules\Auth\Services\ApiTokenService;
use Modules\Auth\Services\MerchantRegistrationService;
use Modules\Auth\Http\Requests\AuthRequest;
use Modules\Auth\Support\LoginNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private ApiTokenService $tokens, private MerchantRegistrationService $registration)
    {
    }

    public function register(AuthRequest $request)
    {
        $data = $request->validated();
        $user = $this->registration->register($data, $request->file('foto_ktp'));

        return response()->json([
            'message' => 'Registration successful. Your identity is awaiting market admin verification.',
            'data' => [
                'token' => $this->tokens->issue($user, $data['device_name'] ?? 'API token'),
                'user' => $this->userData($user),
            ],
        ], 201);
    }           

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => 'required|string|max:150',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);
        $login = LoginNormalizer::normalize($data['login']);
        $column = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'telepon';
        $key = Str::lower($login).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'message' => 'Too many login attempts.',
                'retry_after' => RateLimiter::availableIn($key),
            ], 429);
        }

        $user = User::where($column, $login)->first();
        if (! $user || ! $user->isAktif() || ! Hash::check($data['password'], $user->kata_sandi)) {
            RateLimiter::hit($key, 60);

            return response()->json(['message' => 'Invalid credentials or inactive account.'], 401);
        }

        RateLimiter::clear($key);

        return response()->json([
            'data' => [
                'token' => $this->tokens->issue($user, $data['device_name'] ?? 'API token'),
                'user' => $this->userData($user),
            ],
        ]);
    }

    public function me(Request $request)
    {
        return response()->json(['data' => $this->userData($request->user())]);
    }

    public function logout(Request $request)
    {
        $this->tokens->revoke((int) $request->attributes->get('api_token_id'));

        return response()->json(['message' => 'Token revoked.']);
    }

    public function logoutAll(Request $request)
    {
        $this->tokens->revokeAll($request->user());

        return response()->json(['message' => 'All API tokens revoked.']);
    }

    private function userData(User $user): array
    {
        $user->loadMissing('merchant', 'market');

        return $user->toArray() + ['roles' => $user->getRoleNames()];
    }
}
