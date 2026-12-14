<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Database\Seeders\RoleSeeder;
use Modules\Auth\Models\User;
use Tests\TestCase;

class AuthRegistrationValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrasi_menolak_nik_dan_password_yang_tidak_valid(): void
    {
        Storage::fake('local');

        $this->post(route('register'), [
            'nama' => 'Pedagang Uji',
            'nik' => '123',
            'email' => 'bukan-email',
            'telepon' => '0812',
            'alamat' => 'Jl. Uji',
            'password' => 'pendek',
            'password_confirmation' => 'berbeda',
            'foto_ktp' => UploadedFile::fake()->create('ktp.txt', 100, 'text/plain'),
        ])
            ->assertSessionHasErrors(['nik', 'email', 'telepon', 'password', 'foto_ktp']);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('merchants', 0);
    }

    public function test_registrasi_web_membuat_akun_pedagang_dan_menyimpan_ktp(): void
    {
        Storage::fake('local');
        $this->seed(RoleSeeder::class);

        $this->post(route('register'), [
            'nama' => 'Pedagang Uji',
            'nik' => '3273012345678901',
            'email' => 'pedagang@example.test',
            'telepon' => ' 0812-0101-0001 ',
            'alamat' => 'Jl. Uji',
            'whatsapp' => ' (0813) 000-111 ',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'foto_ktp' => UploadedFile::fake()->image('ktp.jpg', 600, 400),
        ])->assertRedirect('/');

        $user = User::where('email', 'pedagang@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('pedagang'));
        $this->assertSame('081201010001', $user->telepon);
        $this->assertSame('0813000111', $user->merchant->whatsapp);
        Storage::disk('local')->assertExists($user->merchant->foto_ktp);
    }

    public function test_registrasi_menolak_nik_yang_sudah_terpakai(): void
    {
        Storage::fake('local');

        $existing = User::create([
            'nama' => 'Pedagang Lama',
            'email' => 'lama@example.test',
            'kata_sandi' => 'password123',
            'status' => 'aktif',
        ]);
        $existing->merchant()->create([
            'nik' => '3273012345678901',
            'nama' => 'Pedagang Lama',
            'alamat' => 'Jl. Lama',
            'foto_ktp' => 'ktp/lama.jpg',
            'status_verifikasi' => 'tertunda',
        ]);

        $this->post(route('register'), [
            'nama' => 'Pedagang Baru',
            'nik' => '3273012345678901',
            'email' => 'baru@example.test',
            'alamat' => 'Jl. Baru',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'foto_ktp' => UploadedFile::fake()->image('ktp.jpg', 600, 400),
        ])->assertSessionHasErrors(['nik']);
    }
}
