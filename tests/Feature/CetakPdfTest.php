<?php

namespace Tests\Feature;

use Modules\Billing\Models\Permit;
use Modules\Rental\Models\RentalRequest;
use Modules\Billing\Models\RetributionPayment;
use Modules\Billing\Models\SkrdDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\MenyiapkanPasar;
use Tests\TestCase;

class CetakPdfTest extends TestCase
{
    use MenyiapkanPasar, RefreshDatabase;

    public function test_skrd_dan_sipt_dapat_dicetak_ke_pdf(): void
    {
        $this->siapkanPasar();
        $pedagang = $this->buatPedagang();
        $this->actingAs($pedagang)->post(route('pedagang.ajukan'), ['id_slot' => $this->slot->id]);
        $this->actingAs($this->admin)->post(route('admin.setujui', RentalRequest::firstOrFail()));
        $skrd = SkrdDocument::firstOrFail();

        $res = $this->actingAs($pedagang)->get(route('skrd.pdf', $skrd))->assertOk();
        $this->assertStringContainsString('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->actingAs($this->admin)->get(route('skrd.pdf', $skrd))->assertOk();

        $this->actingAs($pedagang)->post(route('pedagang.bayar', $skrd));
        $pay = RetributionPayment::firstOrFail();
        $this->kirimWebhookFake(['reference' => $pay->id_referensi, 'status' => 'success', 'amount' => (string) $pay->jumlah])->assertOk();

        $sipt = Permit::firstOrFail();
        $res = $this->actingAs($pedagang)->get(route('sipt.pdf', $sipt))->assertOk();
        $this->assertStringStartsWith('%PDF', $res->getContent());

        $lain = $this->buatPedagang('lain@uji.test', 'terverifikasi', '3374010101010009');
        $this->actingAs($lain)->get(route('sipt.pdf', $sipt))->assertForbidden();
    }
}
