<?php

namespace Tests\Feature;

use Modules\Auth\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_login_issues_a_bearer_token_that_can_be_revoked(): void
    {
        $user = User::create([
            'nama' => 'API User',
            'email' => 'api@example.test',
            'kata_sandi' => 'password123',
            'status' => 'aktif',
        ]);
        $user->assignRole('pedagang');

        $login = $this->postJson('/api/v1/auth/login', [
            'login' => $user->email,
            'password' => 'password123',
            'device_name' => 'test client',
        ])->assertOk()->assertJsonPath('data.user.email', $user->email);

        $token = $login->json('data.token.token');
        $this->assertIsString($token);
        $this->assertDatabaseHas('api_tokens', [
            'id_pengguna' => $user->id,
            'name' => 'test client',
            'token_hash' => hash('sha256', $token),
        ]);

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.roles.0', 'pedagang');

        $this->withToken($token)->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->assertDatabaseMissing('api_tokens', ['id_pengguna' => $user->id]);
    }

    public function test_invalid_credentials_do_not_issue_a_token(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'login' => 'missing@example.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('api_tokens', 0);
    }

    public function test_registration_creates_merchant_and_returns_api_token(): void
    {
        Storage::fake('local');

        $response = $this->postJson('/api/v1/auth/register', [
            'nama' => 'API Pedagang',
            'nik' => '3273012345678901',
            'email' => 'api-pedagang@example.test',
            'alamat' => 'Jl. API',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'foto_ktp' => UploadedFile::fake()->image('ktp.jpg', 600, 400),
            'device_name' => 'test client',
        ])->assertCreated()
            ->assertJsonPath('data.user.email', 'api-pedagang@example.test')
            ->assertJsonPath('data.token.token_type', 'Bearer');

        $user = User::where('email', 'api-pedagang@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('pedagang'));
        $this->assertDatabaseHas('api_tokens', ['id_pengguna' => $user->id, 'name' => 'test client']);
        Storage::disk('local')->assertExists($user->merchant->foto_ktp);
    }
}
