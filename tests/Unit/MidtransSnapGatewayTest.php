<?php

namespace Tests\Unit;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Modules\Billing\Services\MidtransSnapGateway;
use Modules\Core\Exceptions\DomainException;
use Tests\TestCase;

class MidtransSnapGatewayTest extends TestCase
{
    private const SERVER_KEY = 'SB-Mid-server-contoh';

    public function test_checkout_returns_snap_redirect_and_uses_amount_and_expiry(): void
    {
        Carbon::setTestNow('2026-12-15 12:00:00');
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token',
            ]),
        ]);

        try {
            $url = (new MidtransSnapGateway(self::SERVER_KEY))->buatTautan(
                'SMP-1-ABC',
                '64000.00',
                Carbon::now()->addMinutes(30),
                'https://simpasar.test/pembayaran/selesai',
            );
        } finally {
            Carbon::setTestNow();
        }

        $this->assertSame('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token', $url);
        Http::assertSent(fn (Request $request) => $request->data()['transaction_details'] === [
            'order_id' => 'SMP-1-ABC',
            'gross_amount' => 64000,
        ] && $request->data()['expiry']['duration'] === 30
            && $request->data()['callbacks']['finish'] === 'https://simpasar.test/pembayaran/selesai');
    }

    public function test_webhook_signature_is_verified_and_status_is_normalized(): void
    {
        $payload = $this->payload();
        $gateway = new MidtransSnapGateway(self::SERVER_KEY);

        $this->assertSame([
            'reference' => 'SMP-1-ABC',
            'status' => 'berhasil',
            'provider_transaction_id' => 'mid-123',
            'amount' => '64000.00',
        ], $gateway->bacaWebhook(json_encode($payload), $payload, null));

        $payload['gross_amount'] = '1.00';
        $this->assertNull($gateway->bacaWebhook(json_encode($payload), $payload, null));
    }

    public function test_capture_only_succeeds_after_midtrans_accepts_fraud_review(): void
    {
        $payload = $this->payload(['transaction_status' => 'capture', 'fraud_status' => 'challenge']);
        $notification = (new MidtransSnapGateway(self::SERVER_KEY))->bacaWebhook(json_encode($payload), $payload, null);

        $this->assertSame('tertunda', $notification['status']);
    }

    public function test_status_response_must_match_requested_order(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/SMP-1-ABC/status' => Http::response([
                'order_id' => 'SMP-OTHER',
                'gross_amount' => '64000.00',
                'transaction_status' => 'settlement',
            ]),
        ]);

        $this->expectException(DomainException::class);
        (new MidtransSnapGateway(self::SERVER_KEY))->cekStatus('SMP-1-ABC');
    }

    public function test_checkout_rejects_non_midtrans_redirects(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'redirect_url' => 'https://example.test/checkout',
            ]),
        ]);

        $this->expectException(DomainException::class);
        (new MidtransSnapGateway(self::SERVER_KEY))->buatTautan(
            'SMP-1-ABC',
            '64000.00',
            Carbon::now()->addMinutes(30),
            'https://simpasar.test/pembayaran/selesai',
        );
    }

    private function payload(array $changes = []): array
    {
        $payload = $changes + [
            'order_id' => 'SMP-1-ABC',
            'status_code' => '200',
            'gross_amount' => '64000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'mid-123',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SERVER_KEY,
        );

        return $payload;
    }
}
