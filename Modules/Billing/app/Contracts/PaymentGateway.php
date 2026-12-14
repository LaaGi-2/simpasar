<?php

namespace Modules\Billing\Contracts;

use Illuminate\Support\Carbon;

interface PaymentGateway
{
    public function buatTautan(string $referensi, string $jumlah, Carbon $kedaluwarsaPada, string $urlSelesai): ?string;

    public function bacaWebhook(string $bodyMentah, array $payload, ?string $signatureHeader): ?array;

    public function cekStatus(string $referensi): ?array;

    public function batalkan(string $referensi): void;
}
