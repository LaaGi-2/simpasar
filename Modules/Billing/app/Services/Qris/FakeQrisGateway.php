<?php

namespace Modules\Billing\Services\Qris;

use Modules\Billing\Contracts\QrisGateway;
use Modules\Core\Exceptions\DomainException;
use Illuminate\Support\Carbon;

/**
 * Gateway palsu untuk pengembangan/test. Signature = HMAC-SHA256(bodyMentah, QRIS_WEBHOOK_SECRET) pada header X-Signature.
 * Payload: { reference, status: success|failed|expired, provider_transaction_id?, amount }
 */
class FakeQrisGateway implements QrisGateway
{
    public function buatQr(string $referensi, string $jumlah, Carbon $kedaluwarsaPada): string
    {
        return "FAKE-QRIS|ref={$referensi}|amt={$jumlah}|exp={$kedaluwarsaPada->toIso8601String()}";
    }

    public function bacaWebhook(string $bodyMentah, array $payload, ?string $signatureHeader): ?array
    {
        $secret = (string) config('simpasar.qris.webhook_secret');
        if ($secret === '' || $signatureHeader === null || ! hash_equals(hash_hmac('sha256', $bodyMentah, $secret), $signatureHeader)) {
            return null;
        }
        $ref = $payload['reference'] ?? null;
        $status = $payload['status'] ?? null;
        $amount = $payload['amount'] ?? null;
        if (! is_string($ref) || $ref === '' || ! in_array($status, ['success', 'failed', 'expired'], true) || ! is_numeric($amount)) {
            throw new DomainException('Payload webhook tidak lengkap.');
        }

        return [
            'reference' => $ref,
            'status' => ['success' => 'berhasil', 'failed' => 'gagal', 'expired' => 'kedaluwarsa'][$status],
            'provider_transaction_id' => isset($payload['provider_transaction_id']) ? (string) $payload['provider_transaction_id'] : null,
            'amount' => number_format((float) $amount, 2, '.', ''),
        ];
    }

    public function batalkanQr(string $referensi): void
    {
    }
}
