<?php

namespace Modules\Billing\Services;

use Modules\Billing\Contracts\QrisGateway;
use Modules\Billing\Models\LedgerEntry;
use Modules\Billing\Models\RetributionPayment;
use Modules\Billing\Models\SkrdDocument;
use Modules\Core\Exceptions\DomainException;
use Modules\Core\Services\AuditLogger;
use Modules\Billing\Services\Qris\MidtransQrisGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private QrisGateway $gateway, private PermitService $permits)
    {
    }

    /** Buat (atau pakai ulang) transaksi QRIS untuk SKRD. Beberapa percobaan diperbolehkan. */
    public function mulai(SkrdDocument $skrd): RetributionPayment
    {
        return DB::transaction(function () use ($skrd) {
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
            $exp = now()->addMinutes(config('simpasar.qris.expiry_menit'));
            $isProduction = (bool) config('simpasar.qris.midtrans.is_production', false);
            $baseUrl = $isProduction ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';

            $qr = null;
            if (config('simpasar.qris.driver') === 'fake') {
                try {
                    $qr = $this->gateway->buatQr($ref, (string) $skrd->jumlah_total, $exp);
                } catch (\Throwable $e) {
                    $qr = null;
                }
            }

            $p = RetributionPayment::create([
                'id_skrd' => $skrd->id, 'id_referensi' => $ref, 'jumlah' => $skrd->jumlah_total,
                'kode_qr' => $qr, 'dibuat_pada_qris' => now(), 'kedaluwarsa_pada' => $exp, 'status' => 'tertunda',
            ]);

            $serverKey = (string) config('simpasar.qris.midtrans.server_key');
            if (! empty($serverKey)) {
                try {
                    $snap = $this->dapatkanMidtransSnap($skrd, $p);
                    if (! empty($snap['redirect_url']) && ! str_contains($snap['redirect_url'], 'sandbox-demo')) {
                        $p->update(['kode_qr' => $snap['redirect_url']]);
                    }
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            AuditLogger::catat('pembayaran.dibuat', $p);

            return $p;
        });
    }

    /**
     * Dapatkan Snap Token & Redirect URL Midtrans Sandbox / Production.
     */
    public function dapatkanMidtransSnap(SkrdDocument $skrd, RetributionPayment $payment): array
    {
        $serverKey = (string) config('simpasar.qris.midtrans.server_key');
        $isProduction = (bool) config('simpasar.qris.midtrans.is_production', false);
        $baseUrl = $isProduction ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';

        // Jika transaksi ini sudah memiliki redirect URL Midtrans sungguhan, gunakan token dari URL tersebut
        if (! empty($payment->kode_qr) && str_starts_with($payment->kode_qr, 'http') && ! str_contains($payment->kode_qr, 'sandbox-demo')) {
            $token = basename(parse_url($payment->kode_qr, PHP_URL_PATH));

            return [
                'token' => $token,
                'redirect_url' => $payment->kode_qr,
            ];
        }

        if (empty($serverKey)) {
            $sandboxUrl = "{$baseUrl}/snap/v2/vtweb/sandbox-demo-{$payment->id_referensi}";

            return [
                'token' => 'sandbox-demo-'.$payment->id_referensi,
                'redirect_url' => $sandboxUrl,
            ];
        }

        try {
            $customer = [
                'first_name' => $skrd->snapshot_nama_wajib_retribusi,
                'email' => $skrd->merchant->user->email ?? 'pedagang@simpasar.test',
                'phone' => $skrd->merchant->whatsapp ?? $skrd->merchant->user->telepon ?? '08123456789',
            ];

            $payload = [
                'transaction_details' => [
                    'order_id' => $payment->id_referensi,
                    'gross_amount' => (int) $skrd->jumlah_total,
                ],
                'customer_details' => $customer,
                'item_details' => [
                    [
                        'id' => $skrd->nomor_dokumen,
                        'price' => (int) $skrd->jumlah_total,
                        'quantity' => 1,
                        'name' => substr('Retribusi '.$skrd->deskripsi_objek, 0, 50),
                    ],
                ],
                'callbacks' => [
                    'finish' => route('skrd.cek', $skrd),
                ],
            ];

            $res = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post("{$baseUrl}/snap/v1/transactions", $payload);

            // Jika ditolak karena callbacks (misal Midtrans menolak http localhost), coba kembali tanpa callbacks
            if (! $res->successful() && isset($payload['callbacks'])) {
                unset($payload['callbacks']);
                $res = Http::withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->asJson()
                    ->timeout(15)
                    ->post("{$baseUrl}/snap/v1/transactions", $payload);
            }

            if ($res->successful() && $res->json('token')) {
                $token = $res->json('token');
                $redirectUrl = $res->json('redirect_url');
                $payment->update(['kode_qr' => $redirectUrl]);

                return [
                    'token' => $token,
                    'redirect_url' => $redirectUrl,
                ];
            }

            \Illuminate\Support\Facades\Log::warning('Midtrans Snap request failed', [
                'status' => $res->status(),
                'body' => $res->json() ?? $res->body(),
                'order_id' => $payment->id_referensi,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        return [
            'token' => 'sandbox-demo-'.$payment->id_referensi,
            'redirect_url' => "{$baseUrl}/snap/v2/vtweb/sandbox-demo-{$payment->id_referensi}",
        ];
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


    public function sinkronkanStatusMidtrans(SkrdDocument $skrd, ?string $orderId = null): ?string
    {
        $serverKey = (string) config('simpasar.qris.midtrans.server_key');
        if (empty($serverKey)) {
            return null;
        }

        if ($skrd->status === 'dibayar') {
            return 'berhasil';
        }

        $payments = collect();
        if (! empty($orderId)) {
            $pOrderId = RetributionPayment::where('id_referensi', $orderId)->first();
            if ($pOrderId && (int) $pOrderId->id_skrd === (int) $skrd->id) {
                $payments->push($pOrderId);
            }
        }

        $pending = $skrd->payments()->where('status', 'tertunda')->get();
        $payments = $payments->merge($pending)->unique('id');

        if ($payments->isEmpty()) {
            $latest = $skrd->payments()->latest('id')->first();
            if ($latest && $latest->status === 'tertunda') {
                $payments = collect([$latest]);
            } else {
                return null;
            }
        }

        $isProduction = (bool) config('simpasar.qris.midtrans.is_production', false);
        $baseUrl = $isProduction ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        foreach ($payments as $p) {
            try {
                $res = Http::withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->timeout(12)
                    ->get("{$baseUrl}/v2/{$p->id_referensi}/status");

                if ($res->successful()) {
                    $json = $res->json();
                    $txStatus = $json['transaction_status'] ?? '';
                    $fraudStatus = $json['fraud_status'] ?? 'accept';
                    $grossAmount = (string) ($json['gross_amount'] ?? $p->jumlah);
                    $txId = (string) ($json['transaction_id'] ?? ('MIDTRANS-'.$p->id));

                    $status = match ($txStatus) {
                        'settlement' => 'berhasil',
                        'capture' => $fraudStatus === 'accept' ? 'berhasil' : 'gagal',
                        'expire' => 'kedaluwarsa',
                        'cancel', 'deny', 'failure' => 'gagal',
                        default => 'tertunda',
                    };

                    if ($status === 'berhasil') {
                        $this->proses($p->id_referensi, 'berhasil', $txId, number_format((float) $grossAmount, 2, '.', ''));
                        return 'berhasil';
                    } elseif ($status !== 'tertunda' && $p->status === 'tertunda') {
                        $p->update(['status' => $status]);
                    }
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return null;
    }

    public function bacaWebhook(string $body, array $payload, ?string $signatureHeader): ?array
    {
        $serverKey = (string) config('simpasar.qris.midtrans.server_key');
        if (! empty($serverKey) && (isset($payload['order_id'], $payload['signature_key']) || config('simpasar.qris.driver') === 'midtrans')) {
            $midtrans = new MidtransQrisGateway(
                $serverKey,
                (bool) config('simpasar.qris.midtrans.is_production', false),
                (int) config('simpasar.qris.expiry_menit', 30)
            );
            $hasil = $midtrans->bacaWebhook($body, $payload, $signatureHeader);
            if ($hasil !== null) {
                return $hasil;
            }
        }

        return $this->gateway->bacaWebhook($body, $payload, $signatureHeader);
    }
}
