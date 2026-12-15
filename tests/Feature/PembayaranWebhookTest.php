<?php

namespace Tests\Feature;

use Modules\Billing\Models\Permit;
use Modules\Billing\Models\RetributionPayment;
use Modules\Billing\Models\SkrdDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\MenyiapkanPasar;
use Tests\TestCase;

class PembayaranWebhookTest extends TestCase
{
    use MenyiapkanPasar, RefreshDatabase;

    private function siapkanTagihan(): array
    {
        $this->siapkanPasar();
        $pedagang = $this->buatPedagang();
        $this->actingAs($pedagang)->post(route('pedagang.ajukan'), ['id_slot' => $this->slot->id]);
        $skrd = SkrdDocument::firstOrFail();
        $this->actingAs($pedagang)->post(route('pedagang.bayar', $skrd))->assertSessionHasNoErrors();

        return [$skrd, RetributionPayment::firstOrFail(), $pedagang];
    }

    public function test_signature_salah_ditolak(): void
    {
        [, $pay] = $this->siapkanTagihan();
        $this->kirimWebhookFake(['reference' => $pay->id_referensi, 'status' => 'success', 'amount' => (string) $pay->jumlah], 'secret-salah')->assertStatus(401);
        $this->assertSame('tertunda', $pay->fresh()->status);
        $this->assertSame(0, Permit::count());
    }

    public function test_nominal_tidak_sesuai_ditolak(): void
    {
        [, $pay] = $this->siapkanTagihan();
        $this->kirimWebhookFake(['reference' => $pay->id_referensi, 'status' => 'success', 'amount' => '1000'])->assertStatus(422);
        $this->assertSame('tertunda', $pay->fresh()->status);
    }

    public function test_referensi_tidak_dikenal_ditolak(): void
    {
        $this->siapkanTagihan();
        $this->kirimWebhookFake(['reference' => 'SMP-TIDAK-ADA', 'status' => 'success', 'amount' => '64000'])->assertStatus(422);
    }

    public function test_kedaluwarsa_mencatat_status_tanpa_menerbitkan_sipt(): void
    {
        [$skrd, $pay] = $this->siapkanTagihan();
        $this->kirimWebhookFake(['reference' => $pay->id_referensi, 'status' => 'expired', 'amount' => (string) $pay->jumlah])->assertOk();
        $this->assertSame('kedaluwarsa', $pay->fresh()->status);
        $this->assertSame('belum_dibayar', $skrd->fresh()->status);
        $this->assertSame(0, Permit::count());
    }

    public function test_payment_button_is_available_on_skrd_page(): void
    {
        [$skrd, , $pedagang] = $this->siapkanTagihan();
        $this->actingAs($pedagang)->get(route('skrd.show', $skrd))
            ->assertOk()
            ->assertSee('Bayar melalui Midtrans');
    }

    public function test_snap_finish_returns_to_the_related_skrd(): void
    {
        [$skrd, $payment, $pedagang] = $this->siapkanTagihan();

        $this->actingAs($pedagang)
            ->get(route('payment.finish', ['order_id' => $payment->id_referensi]))
            ->assertRedirect(route('skrd.show', [
                'skrd' => $skrd->id,
                'order_id' => $payment->id_referensi,
            ]));
    }

    public function test_pedagang_lain_tidak_boleh_membuka_skrd(): void
    {
        [$skrd] = $this->siapkanTagihan();
        $lain = $this->buatPedagang('lain@uji.test', 'terverifikasi', '3374010101010009');
        $this->actingAs($lain)->get(route('skrd.show', $skrd))->assertForbidden();
        $this->actingAs($lain)->get(route('skrd.pdf', $skrd))->assertForbidden();
    }
}
