<?php

namespace Modules\Billing\Services;

use Modules\Billing\Contracts\PaymentGateway;
use Modules\Billing\Models\LedgerEntry;
use Modules\Billing\Models\RetributionPayment;
use Modules\Billing\Models\SkrdDocument;
use Modules\Core\Exceptions\DomainException;
use Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private PaymentGateway $gateway, private PermitService $permits)
    {
    }

    /** Buat atau pakai ulang checkout Midtrans untuk SKRD. */
    public function mulai(SkrdDocument $skrd): RetributionPayment
    {
        $payment = DB::transaction(function () use ($skrd) {
            $skrd = SkrdDocument::whereKey($skrd->id)->lockForUpdate()->firstOrFail();
            if ($skrd->status !== 'belum_dibayar') {
                throw new DomainException('SKRD tidak dalam status belum dibayar.');
            }
            if ($skrd->jatuh_tempo->endOfDay()->isPast()) {
                throw new DomainException('SKRD telah melewati jatuh tempo.');
            }

            // Tandai percobaan lama yang sudah kedaluwarsa.
            $skrd->payments()->where('status', 'tertunda')->where('kedaluwarsa_pada', '<', now())->update(['status' => 'kedaluwarsa']);
            $aktif = $skrd->payments()->where('status', 'tertunda')->latest('id')->first();
            if ($aktif) {
                return $aktif;
            }

            $ref = 'SMP-'.$skrd->id.'-'.strtoupper(Str::random(10));
            $expiresAt = now()->addMinutes(config('simpasar.payment.expiry_minutes', 30));
            $payment = RetributionPayment::create([
                'id_skrd' => $skrd->id, 'id_referensi' => $ref, 'jumlah' => $skrd->jumlah_total,
                'dimulai_pada' => now(), 'kedaluwarsa_pada' => $expiresAt, 'status' => 'tertunda',
            ]);
            AuditLogger::catat('pembayaran.dibuat', $payment);

            return $payment;
        });

        if ($payment->status === 'tertunda' && ! $this->isMidtransUrl($payment->url_pembayaran)) {
            $url = $this->gateway->buatTautan(
                $payment->id_referensi,
                (string) $payment->jumlah,
                $payment->kedaluwarsa_pada,
                route('payment.finish'),
            );
            $payment->update(['url_pembayaran' => $url]);
        }

        return $payment->refresh();
    }

    private function isMidtransUrl(?string $url): bool
    {
        if (config('simpasar.payment.driver') !== 'midtrans' || ! is_string($url) || str_contains($url, 'sandbox-demo')) {
            return false;
        }

        $host = config('simpasar.payment.midtrans.is_production')
            ? 'app.midtrans.com'
            : 'app.sandbox.midtrans.com';

        return parse_url($url, PHP_URL_SCHEME) === 'https' && parse_url($url, PHP_URL_HOST) === $host;
    }

    /**
     * Proses notifikasi dari penyedia.
     * $status: 'berhasil' | 'gagal' | 'kedaluwarsa'.
     */
    public function proses(string $referensi, string $status, ?string $idTransaksiPenyedia, string $jumlah): string
    {
        return DB::transaction(function () use ($referensi, $status, $idTransaksiPenyedia, $jumlah) {
            $p = RetributionPayment::where('id_referensi', $referensi)->lockForUpdate()->first();
            if (! $p) {
                throw new DomainException('Referensi pembayaran tidak dikenal.');
            }
            if ($p->status === 'berhasil') {
                return 'sudah_diproses';
            }
            if ($status !== 'berhasil') {
                if ($p->status === 'tertunda') {
                    $p->update(['status' => $status === 'kedaluwarsa' ? 'kedaluwarsa' : 'gagal']);
                }

                return 'dicatat';
            }
            if (abs((float) $jumlah - (float) $p->jumlah) > 0.01) {
                throw new DomainException('Nominal pembayaran tidak sesuai tagihan.');
            }

            $skrd = SkrdDocument::whereKey($p->id_skrd)->lockForUpdate()->firstOrFail();
            if ($skrd->status !== 'belum_dibayar') {
                // SKRD sudah lunas/dibatalkan oleh jalur lain: jangan lunasi dua kali; perlu refund manual.
                $p->update(['status' => 'gagal']);
                AuditLogger::catat('pembayaran.ganda_perlu_refund', $p, null, ['referensi' => $referensi]);

                return 'ditolak_ganda';
            }

            $p->update(['status' => 'berhasil', 'dibayar_pada' => now(), 'id_transaksi_penyedia' => $idTransaksiPenyedia]);
            $skrd->update(['status' => 'dibayar']);
            LedgerEntry::create([
                'id_pembayaran' => $p->id, 'jenis_entri' => 'kredit', 'jumlah' => $p->jumlah,
                'nomor_referensi' => $skrd->nomor_dokumen, 'deskripsi' => "Pelunasan {$skrd->nomor_dokumen}", 'dicatat_pada' => now(),
            ]);
            $this->permits->terbitkan($skrd);
            AuditLogger::catat('pembayaran.berhasil', $p, null, ['skrd' => $skrd->nomor_dokumen]);

            return 'berhasil';
        });
    }


    public function sinkronkanStatus(SkrdDocument $skrd, ?string $orderId = null): ?string
    {
        if ($skrd->status === 'dibayar') {
            return 'berhasil';
        }

        $payments = collect();
        if ($orderId !== null && $orderId !== '') {
            $specificPayment = $skrd->payments()->where('id_referensi', $orderId)->first();
            if ($specificPayment) {
                $payments->push($specificPayment);
            }
        }
        $payments = $payments->merge($skrd->payments()->where('status', 'tertunda')->get())->unique('id');

        foreach ($payments as $p) {
            $notification = $this->gateway->cekStatus($p->id_referensi);
            if ($notification === null || $notification['status'] === 'tertunda') {
                continue;
            }

            if ($notification['reference'] !== $p->id_referensi) {
                throw new DomainException('Referensi pembayaran Midtrans tidak sesuai.');
            }

            return $this->proses(
                $notification['reference'],
                $notification['status'],
                $notification['provider_transaction_id'],
                $notification['amount'],
            );
        }

        return null;
    }

    public function bacaWebhook(string $body, array $payload, ?string $signatureHeader): ?array
    {
        return $this->gateway->bacaWebhook($body, $payload, $signatureHeader);
    }
}
