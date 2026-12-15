<?php

namespace Modules\Billing\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Modules\Billing\Contracts\PaymentGateway;
use Modules\Core\Exceptions\DomainException;

class MidtransSnapGateway implements PaymentGateway
{
    public function __construct(private string $serverKey, private bool $production = false)
    {
    }

    public function buatTautan(string $referensi, string $jumlah, Carbon $kedaluwarsaPada, string $urlSelesai): ?string
    {
        $this->pastikanServerKey();
        if (! is_numeric($jumlah) || (float) $jumlah <= 0 || abs((float) $jumlah - round((float) $jumlah)) > 0.001) {
            throw new DomainException('Nominal pembayaran harus rupiah bulat.');
        }

        try {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post($this->snapUrl().'/snap/v1/transactions', [
                    'transaction_details' => [
                        'order_id' => $referensi,
                        'gross_amount' => (int) round((float) $jumlah),
                    ],
                    'callbacks' => [
                        'finish' => $urlSelesai,
                    ],
                    'expiry' => [
                        'start_time' => now()->format('Y-m-d H:i:s O'),
                        'unit' => 'minute',
                        'duration' => max(1, (int) floor(($kedaluwarsaPada->timestamp - now()->timestamp) / 60)),
                    ],
                ]);
        } catch (ConnectionException $e) {
            report($e);
            throw new DomainException('Layanan pembayaran Midtrans tidak dapat dihubungi. Silakan coba lagi.');
        }

        if (! $response->successful()) {
            report(new \RuntimeException('Midtrans Snap gagal membuat transaksi (HTTP '.$response->status().').'));
            throw new DomainException('Midtrans gagal membuat tautan pembayaran. Silakan coba lagi.');
        }

        $url = $response->json('redirect_url');
        if (! is_string($url) || ! $this->urlMidtransValid($url)) {
            report(new \RuntimeException('Midtrans Snap tidak mengembalikan redirect_url yang valid.'));
            throw new DomainException('Midtrans mengembalikan tautan pembayaran yang tidak valid.');
        }

        return $url;
    }

    public function bacaWebhook(string $bodyMentah, array $payload, ?string $signatureHeader): ?array
    {
        if ($this->serverKey === '') {
            return null;
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! is_string($payload[$field] ?? null)) {
                return null;
            }
        }

        $referensi = $payload['order_id'];
        $kodeStatus = $payload['status_code'];
        $jumlah = $payload['gross_amount'];
        $signature = $payload['signature_key'];
        $expectedSignature = hash('sha512', $referensi.$kodeStatus.$jumlah.$this->serverKey);

        if ($referensi === '' || ! is_numeric($jumlah) || ! hash_equals($expectedSignature, $signature)) {
            return null;
        }

        return $this->normalisasi($referensi, $payload);
    }

    public function cekStatus(string $referensi): ?array
    {
        $this->pastikanServerKey();

        try {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->acceptJson()
                ->timeout(12)
                ->get($this->apiUrl().'/v2/'.rawurlencode($referensi).'/status');
        } catch (ConnectionException $e) {
            report($e);
            throw new DomainException('Layanan pembayaran Midtrans tidak dapat dihubungi. Silakan coba lagi.');
        }

        if (! $response->successful()) {
            report(new \RuntimeException('Midtrans gagal memeriksa transaksi (HTTP '.$response->status().').'));
            throw new DomainException('Tidak dapat memeriksa status pembayaran ke Midtrans.');
        }

        $data = $response->json();
        if (! is_array($data) || ($data['order_id'] ?? null) !== $referensi || ! is_numeric($data['gross_amount'] ?? null)) {
            throw new DomainException('Respons status pembayaran Midtrans tidak valid.');
        }

        return $this->normalisasi($referensi, $data);
    }

    public function batalkan(string $referensi): void
    {
        $this->pastikanServerKey();

        try {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->acceptJson()
                ->timeout(12)
                ->post($this->apiUrl().'/v2/'.rawurlencode($referensi).'/cancel');
        } catch (ConnectionException $e) {
            throw new DomainException('Layanan pembayaran Midtrans tidak dapat dihubungi.');
        }

        if (! $response->successful()) {
            report(new \RuntimeException('Midtrans gagal membatalkan transaksi (HTTP '.$response->status().').'));
            throw new DomainException('Midtrans gagal membatalkan transaksi.');
        }
    }

    private function normalisasi(string $referensi, array $payload): array
    {
        $status = match ($payload['transaction_status'] ?? '') {
            'settlement' => 'berhasil',
            'capture' => match ($payload['fraud_status'] ?? '') {
                'accept' => 'berhasil',
                'deny' => 'gagal',
                default => 'tertunda',
            },
            'expire' => 'kedaluwarsa',
            'cancel', 'deny', 'failure' => 'gagal',
            default => 'tertunda',
        };

        return [
            'reference' => $referensi,
            'status' => $status,
            'provider_transaction_id' => isset($payload['transaction_id']) ? (string) $payload['transaction_id'] : null,
            'amount' => number_format((float) $payload['gross_amount'], 2, '.', ''),
        ];
    }

    private function pastikanServerKey(): void
    {
        if ($this->serverKey === '') {
            throw new DomainException('MIDTRANS_SERVER_KEY belum diatur.');
        }
    }

    private function snapUrl(): string
    {
        return $this->production ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    private function apiUrl(): string
    {
        return $this->production ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    private function urlMidtransValid(string $url): bool
    {
        $host = $this->production ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';

        return parse_url($url, PHP_URL_SCHEME) === 'https' && parse_url($url, PHP_URL_HOST) === $host;
    }
}
