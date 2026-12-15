<?php

namespace Modules\Billing\Services;

use Illuminate\Support\Carbon;
use Modules\Billing\Contracts\PaymentGateway;
use Modules\Core\Exceptions\DomainException;

class FakePaymentGateway implements PaymentGateway
{
    public function buatTautan(string $referensi, string $jumlah, Carbon $kedaluwarsaPada, string $urlSelesai): ?string
    {
        return null;
    }

    public function bacaWebhook(string $bodyMentah, array $payload, ?string $signatureHeader): ?array
    {
        $secret = (string) config('simpasar.payment.webhook_secret');
        if ($secret === '' || $signatureHeader === null || ! hash_equals(hash_hmac('sha256', $bodyMentah, $secret), $signatureHeader)) {
            return null;
        }

        $referensi = $payload['reference'] ?? null;
        $status = $payload['status'] ?? null;
        $jumlah = $payload['amount'] ?? null;
        if (! is_string($referensi) || $referensi === '' || ! in_array($status, ['success', 'failed', 'expired'], true) || ! is_numeric($jumlah)) {
            throw new DomainException('Payload webhook tidak lengkap.');
        }

        return [
            'reference' => $referensi,
            'status' => ['success' => 'berhasil', 'failed' => 'gagal', 'expired' => 'kedaluwarsa'][$status],
            'provider_transaction_id' => isset($payload['provider_transaction_id']) ? (string) $payload['provider_transaction_id'] : null,
            'amount' => number_format((float) $jumlah, 2, '.', ''),
        ];
    }

    public function cekStatus(string $referensi): ?array
    {
        return null;
    }

    public function batalkan(string $referensi): void
    {
    }
}
