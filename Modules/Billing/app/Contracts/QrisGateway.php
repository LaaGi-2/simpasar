<?php

namespace Modules\Billing\Contracts;

use Illuminate\Support\Carbon;

interface QrisGateway
{
    /**
     * Buat QRIS dinamis. Kembalikan string payload QR (EMV) yang akan dirender menjadi gambar.
     * Lempar Modules\Core\Exceptions\DomainException bila penyedia menolak / tidak terjangkau.
     */
    public function buatQr(string $referensi, string $jumlah, Carbon $kedaluwarsaPada): string;

    /**
     * Verifikasi + normalisasi notifikasi webhook. NULL = signature tidak valid.
     * Lempar DomainException bila payload tidak lengkap.
     *
     * @return array{reference:string,status:string,provider_transaction_id:?string,amount:string}|null
     *         status: berhasil | gagal | kedaluwarsa | tertunda (tertunda = abaikan)
     */
    public function bacaWebhook(string $bodyMentah, array $payload, ?string $signatureHeader): ?array;

    /** Batalkan transaksi QR yang belum dibayar di sisi penyedia (best effort). */
    public function batalkanQr(string $referensi): void;
}
