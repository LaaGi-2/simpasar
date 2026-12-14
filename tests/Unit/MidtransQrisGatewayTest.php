<?php

namespace Tests\Unit;

use Modules\Billing\Services\Qris\MidtransQrisGateway;
use PHPUnit\Framework\TestCase;

class MidtransQrisGatewayTest extends TestCase
{
    private const KEY = 'SB-Mid-server-contoh';

    private function payload(array $ubah = []): array
    {
        $p = ['order_id' => 'SMP-1-ABC', 'status_code' => '200', 'gross_amount' => '64000.00', 'transaction_status' => 'settlement', 'transaction_id' => 'mid-123'];
        $p = $ubah + $p;
        $p['signature_key'] = hash('sha512', $p['order_id'].$p['status_code'].$p['gross_amount'].self::KEY);

        return $p;
    }

    public function test_settlement_dinormalisasi_menjadi_berhasil(): void
    {
        $g = new MidtransQrisGateway(self::KEY);
        $n = $g->bacaWebhook('{}', $this->payload(), null);
        $this->assertSame(['reference' => 'SMP-1-ABC', 'status' => 'berhasil', 'provider_transaction_id' => 'mid-123', 'amount' => '64000.00'], $n);
    }

    public function test_status_lain(): void
    {
        $g = new MidtransQrisGateway(self::KEY);
        $this->assertSame('kedaluwarsa', $g->bacaWebhook('{}', $this->payload(['transaction_status' => 'expire']), null)['status']);
        $this->assertSame('gagal', $g->bacaWebhook('{}', $this->payload(['transaction_status' => 'cancel']), null)['status']);
        $this->assertSame('tertunda', $g->bacaWebhook('{}', $this->payload(['transaction_status' => 'pending']), null)['status']);
    }

    public function test_signature_dipalsukan_ditolak(): void
    {
        $g = new MidtransQrisGateway(self::KEY);
        $p = $this->payload();
        $p['gross_amount'] = '1.00'; // diubah setelah ditandatangani
        $this->assertNull($g->bacaWebhook('{}', $p, null));
        $this->assertNull((new MidtransQrisGateway('kunci-lain'))->bacaWebhook('{}', $this->payload(), null));
        $this->assertNull((new MidtransQrisGateway(''))->bacaWebhook('{}', $this->payload(), null));
    }
}
