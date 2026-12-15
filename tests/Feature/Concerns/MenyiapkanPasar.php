<?php

namespace Tests\Feature\Concerns;

use Modules\Market\Models\Market;
use Modules\Market\Models\MarketSlot;
use Modules\Market\Models\MarketZone;
use Modules\Merchant\Models\Merchant;
use Modules\Auth\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TariffSeeder;
use Illuminate\Support\Facades\Storage;

/** Data dasar untuk feature test: pasar kelas II, 1 lapak kios 10 m2, admin bertanda tangan, tarif contoh. */
trait MenyiapkanPasar
{
    protected Market $pasar;
    protected MarketSlot $slot;
    protected User $admin;

    // PNG 1x1 valid.
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function siapkanPasar(): void
    {
        Storage::fake('local');
        $this->seed(RoleSeeder::class);
        $this->seed(TariffSeeder::class);

        $this->pasar = Market::create([
            'kode_pasar' => 'PSR-T', 'nama' => 'Pasar Uji', 'kelas' => 'II', 'alamat' => 'Jl. Uji 1',
            'rekening_pembayaran' => 'Bank Uji 123',
        ]);
        $zona = MarketZone::create(['id_pasar' => $this->pasar->id, 'nama_zona' => 'Blok A']);
        $this->slot = MarketSlot::create([
            'id_zona' => $zona->id, 'kode_slot' => 'A-1', 'nomor_slot' => '1', 'jenis_fasilitas' => 'kios', 'luas_m2' => 10,
        ]);

        Storage::disk('local')->put('ttd/admin.png', base64_decode(self::PNG));
        $this->admin = User::create([
            'nama' => 'Admin Uji', 'email' => 'admin@uji.test', 'kata_sandi' => 'rahasia123',
            'id_pasar' => $this->pasar->id, 'path_tanda_tangan' => 'ttd/admin.png', 'status' => 'aktif',
        ]);
        $this->admin->assignRole('admin');
    }

    /** Pedagang + profil. Default sudah terverifikasi. */
    protected function buatPedagang(string $email = 'budi@uji.test', string $status = 'terverifikasi', string $nik = '3374010101010001'): User
    {
        Storage::disk('local')->put("ktp/{$nik}.png", base64_decode(self::PNG));
        $u = User::create(['nama' => 'Budi', 'email' => $email, 'telepon' => '0812'.substr($nik, -8), 'kata_sandi' => 'rahasia123', 'status' => 'aktif']);
        $u->assignRole('pedagang');
        Merchant::create([
            'id_pengguna' => $u->id, 'nik' => $nik, 'nama' => 'Budi', 'alamat' => 'Jl. Pedagang 5',
            'foto_ktp' => "ktp/{$nik}.png", 'status_verifikasi' => $status,
        ]);

        return $u->fresh();
    }

    /** Header webhook driver fake: body JSON + X-Signature HMAC. */
    protected function kirimWebhookFake(array $payload, ?string $secret = null)
    {
        $body = json_encode($payload);
        $sig = hash_hmac('sha256', $body, $secret ?? config('simpasar.payment.webhook_secret'));

        return $this->call('POST', route('webhook.midtrans'), [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => $sig, 'HTTP_ACCEPT' => 'application/json',
        ], $body);
    }
}
