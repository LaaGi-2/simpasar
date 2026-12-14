<?php

namespace Modules\Auth\Services;

use Modules\Auth\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApiTokenService
{
    public function issue(User $user, string $name = 'API token'): array
    {
        $plainTextToken = Str::random(80);
        $expiresAt = now()->addDays(30);
        $id = DB::table('api_tokens')->insertGetId([
            'id_pengguna' => $user->getKey(),
            'name' => $name,
            'token_hash' => hash('sha256', $plainTextToken),
            'last_used_at' => now(),
            'expires_at' => $expiresAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'id' => $id,
            'token' => $plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toISOString(),
        ];
    }

    public function revoke(int $id): void
    {
        DB::table('api_tokens')->where('id', $id)->delete();
    }

    public function revokeAll(User $user): void
    {
        DB::table('api_tokens')->where('id_pengguna', $user->getKey())->delete();
    }
}
