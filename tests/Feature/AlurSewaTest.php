<?php

namespace Tests\Feature;

use Modules\Billing\Models\LedgerEntry;
use Modules\Billing\Models\Permit;
use Modules\Rental\Models\RentalRequest;
use Modules\Billing\Models\RetributionPayment;
use Modules\Billing\Models\SkrdDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\MenyiapkanPasar;
use Tests\TestCase;

class AlurSewaTest extends TestCase
{
    use MenyiapkanPasar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPasar();
    }

    /** Ajukan baru -> checkout -> webhook sukses. Mengembalikan [SKRD, pembayaran]. */
    private function alurHinggaLunas(\Modules\Auth\Models\User $pedagang): array
    {
        $this->actingAs($pedagang)->post(route('pedagang.ajukan'), ['id_slot' => $this->slot->id])->assertSessionHasNoErrors();
        $skrd = SkrdDocument::firstOrFail();
        $this->actingAs($pedagang)->post(route('pedagang.bayar', $skrd))->assertSessionHasNoErrors();
        $pay = RetributionPayment::where('id_skrd', $skrd->id)->firstOrFail();
        $this->kirimWebhookFake(['reference' => $pay->id_referensi, 'status' => 'success', 'provider_transaction_id' => 'TRX-'.$pay->id, 'amount' => (string) $pay->jumlah])
            ->assertOk()->assertJson(['hasil' => 'berhasil']);

        return [$skrd->fresh(), $pay->fresh()];
    }

    public function test_alur_penuh_registrasi_hingga_sipt_terbit(): void
    {
        $pedagang = $this->buatPedagang();
        [$skrd, $pay] = $this->alurHinggaLunas($pedagang);

        // Kios kelas II: 8000 * 0,8 = 6400/m2 x 10 m2 = 64.000 (dibulatkan rupiah penuh).
        $this->assertSame('64000.00', (string) $skrd->jumlah_total);
        $this->assertSame('dibayar', $skrd->status);
        $this->assertSame('berhasil', $pay->status);
        $this->assertNotNull($pedagang->merchant->fresh()->npwrd);
        $this->assertSame(1, LedgerEntry::where('id_pembayaran', $pay->id)->where('jenis_entri', 'kredit')->count());

        $sipt = Permit::where('id_skrd', $skrd->id)->firstOrFail();
        $this->assertSame('aktif', $sipt->status);
        $this->assertSame('dihuni', $this->slot->fresh()->status_hunian);
    }

    public function test_webhook_ganda_idempoten(): void
    {
        $pedagang = $this->buatPedagang();
        [$skrd, $pay] = $this->alurHinggaLunas($pedagang);

        $this->kirimWebhookFake(['reference' => $pay->id_referensi, 'status' => 'success', 'amount' => (string) $pay->jumlah])
            ->assertOk()->assertJson(['hasil' => 'sudah_diproses']);

        $this->assertSame(1, LedgerEntry::count());
        $this->assertSame(1, Permit::count());
    }

    public function test_perpanjangan_menggantikan_sipt_lama(): void
    {
        $pedagang = $this->buatPedagang();
        [$skrd1] = $this->alurHinggaLunas($pedagang);
        $sipt1 = Permit::where('id_skrd', $skrd1->id)->firstOrFail();

        $this->actingAs($pedagang)->post(route('pedagang.perpanjang'))->assertSessionHasNoErrors();
        $req = RentalRequest::where('jenis_pengajuan', 'perpanjangan')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.setujui', $req))->assertSessionHasNoErrors();
        $skrd2 = SkrdDocument::where('id_pengajuan_sewa', $req->id)->firstOrFail();
        $this->assertSame($sipt1->berlaku_sampai->copy()->addDay()->toDateString(), $skrd2->awal_periode->toDateString());

        $this->actingAs($pedagang)->post(route('pedagang.bayar', $skrd2));
        $pay = RetributionPayment::where('id_skrd', $skrd2->id)->firstOrFail();
        $this->kirimWebhookFake(['reference' => $pay->id_referensi, 'status' => 'success', 'amount' => (string) $pay->jumlah])->assertOk();

        $sipt2 = Permit::where('id_skrd', $skrd2->id)->firstOrFail();
        $this->assertSame($sipt1->id, $sipt2->id_izin_sebelumnya);
        $this->assertSame('kedaluwarsa', $sipt1->fresh()->status);
        $this->assertSame('aktif', $sipt2->status);
        $this->assertSame(1, Permit::where('status', 'aktif')->count());
    }

    public function test_pedagang_belum_terverifikasi_tidak_bisa_mengajukan(): void
    {
        $pedagang = $this->buatPedagang('baru@uji.test', 'tertunda', '3374010101010002');
        $this->actingAs($pedagang)->post(route('pedagang.ajukan'), ['id_slot' => $this->slot->id])->assertSessionHasErrors('aksi');
        $this->assertSame(0, RentalRequest::count());
    }

    public function test_pedagang_bisa_membuka_daftar_pengajuan_dengan_skrd(): void
    {
        $pedagang = $this->buatPedagang();
        $this->actingAs($pedagang)
            ->post(route('pedagang.ajukan'), ['id_slot' => $this->slot->id])
            ->assertSessionHasNoErrors();
        $skrd = SkrdDocument::firstOrFail();

        $this->actingAs($pedagang)->get(route('pedagang.pengajuan'))
            ->assertOk()
            ->assertSee($skrd->nomor_dokumen)
            ->assertSee('Menunggu Pembayaran');
    }

    public function test_lapak_hanya_untuk_satu_pemohon(): void
    {
        $a = $this->buatPedagang('a@uji.test', 'terverifikasi', '3374010101010003');
        $b = $this->buatPedagang('b@uji.test', 'terverifikasi', '3374010101010004');
        $this->actingAs($a)->post(route('pedagang.ajukan'), ['id_slot' => $this->slot->id])->assertSessionHasNoErrors();
        $this->actingAs($b)->post(route('pedagang.ajukan'), ['id_slot' => $this->slot->id])->assertSessionHasErrors('aksi');
        $this->assertSame('dipesan', $this->slot->fresh()->status_hunian);
    }

    public function test_admin_pasar_lain_tidak_boleh_menyetujui_perpanjangan(): void
    {
        $pedagang = $this->buatPedagang();
        $this->alurHinggaLunas($pedagang);
        $this->actingAs($pedagang)->post(route('pedagang.perpanjang'))->assertSessionHasNoErrors();
        $req = RentalRequest::where('jenis_pengajuan', 'perpanjangan')->firstOrFail();

        $lain = \Modules\Market\Models\Market::create(['kode_pasar' => 'PSR-X', 'nama' => 'Pasar Lain', 'kelas' => 'I', 'alamat' => '-']);
        $adminLain = \Modules\Auth\Models\User::create(['nama' => 'Admin X', 'email' => 'x@uji.test', 'kata_sandi' => 'rahasia123', 'id_pasar' => $lain->id, 'path_tanda_tangan' => 'ttd/admin.png', 'status' => 'aktif']);
        $adminLain->assignRole('admin');

        $this->actingAs($adminLain)->post(route('admin.setujui', $req))->assertSessionHasErrors('aksi');
        $this->assertSame('tertunda', $req->fresh()->status);
    }
}
