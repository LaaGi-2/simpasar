<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Auth\AuthController as WebAuthController;
use App\Models\Merchant;
use App\Models\User;
use App\Services\ApiTokenService;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private ApiTokenService $tokens)
    {
    }

    public function register(Request $request)
    {
        $request->merge([
            'telepon' => $request->filled('telepon')
                ? WebAuthController::normalisasiLogin($request->input('telepon'))
                : null,
        ]);
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'telepon' => 'nullable|string|max:20|unique:users,telepon',
            'password' => 'required|string|min:8|confirmed',
            'nik' => 'required|digits:16|unique:merchants,nik',
            'alamat' => 'required|string',
            'whatsapp' => 'nullable|string|max:20',
            'komoditas' => 'nullable|string|max:100',
            'foto_ktp' => 'required|image|mimes:jpg,jpeg,png|max:4096',
            'device_name' => 'nullable|string|max:100',
        ]);

        $ktpPath = Storage::disk('local')->putFile('ktp', $request->file('foto_ktp'));
        $user = DB::transaction(function () use ($data, $ktpPath) {
            $user = User::create([
                'nama' => $data['nama'],
                'email' => $data['email'],
                'telepon' => $data['telepon'] ?? null,
                'kata_sandi' => $data['password'],
                'status' => 'aktif',
            ]);
            $user->assignRole('pedagang');
            $merchant = Merchant::create([
                'id_pengguna' => $user->getKey(),
                'nik' => $data['nik'],
                'nama' => $data['nama'],
                'alamat' => $data['alamat'],
                'whatsapp' => $data['whatsapp'] ?? null,
                'komoditas' => $data['komoditas'] ?? null,
                'foto_ktp' => $ktpPath,
            ]);
            AuditLogger::catat('pedagang.registrasi', $merchant);

            return $user;
        });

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
        $login = WebAuthController::normalisasiLogin($data['login']);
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
