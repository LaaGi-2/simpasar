<?php

namespace Tests\Feature;

use Modules\Rental\Models\RentalRequest;
use Modules\Billing\Models\RetributionPayment;
use Modules\Billing\Models\RetributionTariff;
use Modules\Billing\Models\SkrdDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\MenyiapkanPasar;
use Tests\TestCase;

class SkrdBatalTerbitUlangTest extends TestCase
{
    use MenyiapkanPasar, RefreshDatabase;

    private function skrdBelumBayar(): SkrdDocument
    {
        $this->siapkanPasar();
        $pedagang = $this->buatPedagang();
        $this->actingAs($pedagang)->post(route('pedagang.ajukan'), ['id_slot' => $this->slot->id]);
        $this->actingAs($this->admin)->post(route('admin.setujui', RentalRequest::firstOrFail()));

        return SkrdDocument::firstOrFail();
    }

    public function test_batalkan_dan_terbitkan_ulang_dengan_tarif_baru(): void
    {
        $lama = $this->skrdBelumBayar();
        $this->assertSame('64000.00', (string) $lama->jumlah_total);

        // Koreksi tarif: kios kelas II jadi 9000/m2 mulai hari ini.
        RetributionTariff::create([
            'kelas_pasar' => 'II', 'jenis_fasilitas' => 'kios', 'jenis_periode' => 'bulanan',
            'tarif_per_m2' => 9000, 'berlaku_dari' => now()->toDateString(), 'dasar_hukum' => 'Perda koreksi',
        ]);

        $this->actingAs($this->admin)->post(route('admin.skrd.batal', $lama), ['alasan' => 'Tarif salah', 'terbit_ulang' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame('dibatalkan', $lama->fresh()->status);
        $baru = SkrdDocument::where('id_pengajuan_sewa', $lama->id_pengajuan_sewa)->where('status', 'belum_dibayar')->firstOrFail();
        $this->assertNotSame($lama->id, $baru->id);
        $this->assertSame('90000.00', (string) $baru->jumlah_total);
        $this->assertNotSame($lama->nomor_dokumen, $baru->nomor_dokumen);
        $this->assertSame('dipesan', $this->slot->fresh()->status_hunian); // slot tetap terkunci untuk pemohon
    }

    public function test_batalkan_tanpa_terbit_ulang_melepas_lapak(): void
    {
        $skrd = $this->skrdBelumBayar();
        $this->actingAs($this->admin)->post(route('admin.skrd.batal', $skrd), ['alasan' => 'Pemohon mundur'])->assertSessionHasNoErrors();

        $this->assertSame('dibatalkan', $skrd->fresh()->status);
        $this->assertSame('dibatalkan', RentalRequest::firstOrFail()->status);
        $this->assertSame('kosong', $this->slot->fresh()->status_hunian);
    }

    public function test_pembayaran_tertunda_ditandai_gagal_dan_webhook_terlambat_ditolak(): void
    {
        $skrd = $this->skrdBelumBayar();
        $this->actingAs($skrd->merchant->user)->post(route('pedagang.bayar', $skrd))->assertSessionHasNoErrors();
        $pay = RetributionPayment::firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.skrd.batal', $skrd), ['alasan' => 'Koreksi'])->assertSessionHasNoErrors();
        $this->assertSame('gagal', $pay->fresh()->status);

        // Pembayaran yang terlanjur dilakukan setelah pembatalan tidak boleh melunasi SKRD.
        $this->kirimWebhookFake(['reference' => $pay->id_referensi, 'status' => 'success', 'amount' => (string) $pay->jumlah])
            ->assertOk()->assertJson(['hasil' => 'ditolak_ganda']);
        $this->assertSame('dibatalkan', $skrd->fresh()->status);
        $this->assertSame(0, \Modules\Billing\Models\Permit::count());
    }

    public function test_skrd_dibayar_tidak_bisa_dibatalkan(): void
    {
        $skrd = $this->skrdBelumBayar();
        $skrd->update(['status' => 'dibayar']);
        $this->actingAs($this->admin)->post(route('admin.skrd.batal', $skrd), ['alasan' => 'x'])->assertSessionHasErrors('aksi');
        $this->assertSame('dibayar', $skrd->fresh()->status);
    }

    public function test_halaman_daftar_skrd_admin(): void
    {
        $this->skrdBelumBayar();
        $this->actingAs($this->admin)->get(route('admin.skrd'))->assertOk()->assertSee('SKRD/PSR-T/', false);
    }
}
