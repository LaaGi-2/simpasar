<?php

namespace Modules\Billing\Services\Qris;

use Modules\Billing\Contracts\QrisGateway;
use Modules\Core\Exceptions\DomainException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class MidtransQrisGateway implements QrisGateway
{
    public function __construct(private string $serverKey, private bool $produksi = false, private int $expiryMenit = 30)
    {
    }

    public function buatQr(string $referensi, string $jumlah, Carbon $kedaluwarsaPada): string
    {
        $this->pastikanKonfigurasi();
        if (abs((float) $jumlah - (float) (int) $jumlah) > 0.001) {
            throw new DomainException('Nominal QRIS harus rupiah bulat.');
        }

        try {
            $res = Http::withBasicAuth($this->serverKey, '')->acceptJson()->asJson()->timeout(20)
                ->post($this->baseUrl().'/v2/charge', [
                    'payment_type' => 'qris',
                    'transaction_details' => ['order_id' => $referensi, 'gross_amount' => (int) $jumlah],
                    'qris' => ['acquirer' => 'gopay'],
                    'custom_expiry' => ['expiry_duration' => max(1, $this->expiryMenit), 'unit' => 'minute'],
                ]);
        } catch (ConnectionException $e) {
            throw new DomainException('Layanan pembayaran tidak terjangkau. Coba lagi sebentar.');
        }

        $qr = $res->json('qr_string');
        if (! in_array((string) $res->json('status_code'), ['200', '201'], true) || ! is_string($qr) || $qr === '') {
            report(new \RuntimeException('Midtrans charge gagal: '.$res->body()));
            throw new DomainException('Gagal membuat QRIS: '.($res->json('status_message') ?: 'respons tidak dikenal'));
        }

        return $qr;
    }

    public function bacaWebhook(string $bodyMentah, array $payload, ?string $signatureHeader): ?array
    {
        $order = (string) ($payload['order_id'] ?? '');
        $kode = (string) ($payload['status_code'] ?? '');
        $gross = (string) ($payload['gross_amount'] ?? '');
        $sig = (string) ($payload['signature_key'] ?? '');
        if ($this->serverKey === '' || $sig === '' || ! hash_equals(hash('sha512', $order.$kode.$gross.$this->serverKey), $sig)) {
            return null;
        }
        if ($order === '' || ! is_numeric($gross)) {
            throw new DomainException('Payload webhook tidak lengkap.');
        }

        $status = match ($payload['transaction_status'] ?? '') {
            'settlement' => 'berhasil',
            'capture' => ($payload['fraud_status'] ?? 'accept') === 'accept' ? 'berhasil' : 'gagal',
            'expire' => 'kedaluwarsa',
            'cancel', 'deny', 'failure' => 'gagal',
            default => 'tertunda', // pending dsb.
        };

        return [
            'reference' => $order,
            'status' => $status,
            'provider_transaction_id' => isset($payload['transaction_id']) ? (string) $payload['transaction_id'] : null,
            'amount' => number_format((float) $gross, 2, '.', ''),
        ];
    }

    public function batalkanQr(string $referensi): void
    {
        $this->pastikanKonfigurasi();
        Http::withBasicAuth($this->serverKey, '')->acceptJson()->timeout(15)
            ->post($this->baseUrl().'/v2/'.rawurlencode($referensi).'/cancel');
    }

    private function baseUrl(): string
    {
        return $this->produksi ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    private function pastikanKonfigurasi(): void
    {
        if ($this->serverKey === '') {
            throw new DomainException('MIDTRANS_SERVER_KEY belum diatur.');
        }
    }
}
