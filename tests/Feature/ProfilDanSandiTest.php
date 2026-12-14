<?php

namespace Tests\Feature;

use App\Mail\ResetSandiMail;
use Modules\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\MenyiapkanPasar;
use Tests\TestCase;

class ProfilDanSandiTest extends TestCase
{
    use MenyiapkanPasar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPasar();
    }

    public function test_login_dengan_email_atau_telepon(): void
    {
        $u = $this->buatPedagang();
        $this->post(route('login'), ['login' => 'budi@uji.test', 'password' => 'rahasia123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($u);
        auth()->logout();

        $this->post(route('login'), ['login' => ' '.$u->telepon.' ', 'password' => 'rahasia123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($u);
    }

    public function test_login_dibatasi_setelah_lima_kali_gagal(): void
    {
        $this->buatPedagang();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['login' => 'budi@uji.test', 'password' => 'salah'])->assertSessionHasErrors('login');
        }
        $this->post(route('login'), ['login' => 'budi@uji.test', 'password' => 'rahasia123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_reset_kata_sandi_lewat_email(): void
    {
        Mail::fake();
        $u = $this->buatPedagang();

        $this->post(route('password.email'), ['login' => 'budi@uji.test'])->assertSessionHas('ok');
        Mail::assertSent(ResetSandiMail::class, function (ResetSandiMail $m) use (&$tautan) {
            $tautan = $m->tautan;

            return true;
        });
        $token = basename(parse_url($tautan, PHP_URL_PATH));

        $this->post(route('password.update'), ['token' => $token, 'email' => 'budi@uji.test', 'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('sandibaru123', $u->fresh()->kata_sandi));
        $this->assertSame(0, DB::table('password_reset_tokens')->count());

        // Token tidak dapat dipakai dua kali.
        $this->post(route('password.update'), ['token' => $token, 'email' => 'budi@uji.test', 'password' => 'lainlagi123', 'password_confirmation' => 'lainlagi123'])
            ->assertSessionHasErrors('email');
    }

    public function test_reset_tidak_membocorkan_akun_yang_tidak_ada(): void
    {
        Mail::fake();
        $this->post(route('password.email'), ['login' => 'tidakada@uji.test'])->assertSessionHas('ok');
        Mail::assertNothingSent();
    }

    public function test_token_kedaluwarsa_ditolak(): void
    {
        Mail::fake();
        $this->buatPedagang();
        $this->post(route('password.email'), ['login' => 'budi@uji.test']);
        Mail::assertSent(ResetSandiMail::class, function (ResetSandiMail $m) use (&$tautan) {
            $tautan = $m->tautan;

            return true;
        });
        $token = basename(parse_url($tautan, PHP_URL_PATH));
        DB::table('password_reset_tokens')->update(['dibuat_pada' => now()->subMinutes(61)]);

        $this->post(route('password.update'), ['token' => $token, 'email' => 'budi@uji.test', 'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123'])
            ->assertSessionHasErrors('email');
    }

    public function test_ganti_kata_sandi_butuh_sandi_lama(): void
    {
        $u = $this->buatPedagang();
        $this->actingAs($u)->put(route('profil.sandi'), ['sandi_lama' => 'salah', 'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123'])
            ->assertSessionHasErrors('sandi_lama');
        $this->actingAs($u)->put(route('profil.sandi'), ['sandi_lama' => 'rahasia123', 'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('sandibaru123', $u->fresh()->kata_sandi));
    }

    public function test_unggah_ulang_ktp_setelah_ditolak_mengirim_ulang_verifikasi(): void
    {
        $u = $this->buatPedagang('budi@uji.test', 'ditolak');
        $u->merchant->update(['catatan_verifikasi' => 'Foto buram']);
        $lama = $u->merchant->foto_ktp;

        $this->actingAs($u)->put(route('profil.update'), [
            'nama' => 'Budi Santoso', 'nik' => '3374010101010001', 'alamat' => 'Jl. Baru 9', 'telepon' => $u->telepon,
            'foto_ktp' => UploadedFile::fake()->image('ktp.jpg', 600, 400),
        ])->assertSessionHasNoErrors();

        $m = $u->merchant->fresh();
        $this->assertSame('tertunda', $m->status_verifikasi);
        $this->assertNull($m->catatan_verifikasi);
        $this->assertSame('Budi Santoso', $m->nama);
        $this->assertNotSame($lama, $m->foto_ktp);
        Storage::disk('local')->assertExists($m->foto_ktp);
        Storage::disk('local')->assertMissing($lama);
    }

    public function test_data_identitas_terkunci_setelah_terverifikasi(): void
    {
        $u = $this->buatPedagang();
        $this->actingAs($u)->put(route('profil.update'), [
            'nama' => 'Nama Palsu', 'nik' => '3374019999999999', 'alamat' => 'Jl. Pindah 1', 'telepon' => ' 0812-0101-0001 ', 'whatsapp' => '0813000111',
        ])->assertSessionHasNoErrors();

        $m = $u->merchant->fresh();
        $this->assertSame('081201010001', $u->fresh()->telepon);
        $this->assertSame('Budi', $m->nama);
        $this->assertSame('3374010101010001', $m->nik);
        $this->assertSame('Jl. Pindah 1', $m->alamat);
        $this->assertSame('0813000111', $m->whatsapp);
        $this->assertSame('terverifikasi', $m->status_verifikasi);
    }

    public function test_halaman_login_dan_profil_dapat_dibuka(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Selamat datang kembali')->assertSee('No. Telp atau email');
        $this->get(route('password.request'))->assertOk();
        $this->actingAs($this->buatPedagang())->get(route('profil.edit'))->assertOk();
        $this->actingAs($this->admin)->get(route('profil.edit'))->assertOk();
    }
}
