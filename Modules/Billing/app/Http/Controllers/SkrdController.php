<?php

namespace Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Billing\Models\RetributionPayment;
use Modules\Billing\Models\SkrdDocument;
use Modules\Billing\Services\PaymentService;
use Modules\Billing\Services\PdfService;
use Illuminate\Http\Request;

class SkrdController extends Controller
{
    public function __construct(private PaymentService $pay)
    {
    }

    public function show(SkrdDocument $skrd)
    {
        $this->otorisasi($skrd);
        $skrd->load('merchant.user', 'market', 'signer', 'payments', 'permit', 'slot.zone');

        // Jika SKRD belum lunas, otomatis cek/sinkronkan ke Midtrans jika transaksi sudah berhasil
        if ($skrd->status === 'belum_dibayar') {
            $orderId = request('order_id');
            $hasil = $this->pay->sinkronkanStatusMidtrans($skrd, $orderId);
            if ($hasil === 'berhasil') {
                $skrd->refresh()->load('merchant.user', 'market', 'signer', 'payments', 'permit', 'slot.zone');
            }
        }

        $payment = null;
        $redirectUrl = null;
        $snapToken = null;

        if ($skrd->status === 'belum_dibayar') {
            try {
                $payment = $this->pay->mulai($skrd);
            } catch (\Throwable $e) {
                $payment = $skrd->payments->sortByDesc('id')->first();
            }
        } else {
            $payment = $skrd->payments->sortByDesc('id')->first();
        }

        if ($payment) {
            $midtrans = $this->pay->dapatkanMidtransSnap($skrd, $payment);
            $redirectUrl = $midtrans['redirect_url'];
            $snapToken = $midtrans['token'];
        }

        return $this->responsView('billing::skrd.show', [
            'skrd' => $skrd,
            'payment' => $payment,
            'redirectUrl' => $redirectUrl,
            'snapToken' => $snapToken,
        ]);
    }

    public function cekStatus(Request $r, SkrdDocument $skrd)
    {
        $this->otorisasi($skrd);

        $orderId = $r->query('order_id') ?? $r->input('order_id');
        $hasil = $this->pay->sinkronkanStatusMidtrans($skrd, $orderId);
        $skrd->refresh();

        if ($r->wantsJson() || $r->ajax()) {
            return response()->json([
                'status' => $skrd->status,
                'lunas' => $skrd->status === 'dibayar',
                'hasil' => $hasil,
            ]);
        }

        return redirect()->route('skrd.show', $skrd)->with(
            $skrd->status === 'dibayar' ? 'ok' : 'status',
            $skrd->status === 'dibayar' ? 'Pembayaran berhasil dikonfirmasi!' : 'Status pembayaran masih menunggu konfirmasi.'
        );
    }

    public function pdf(SkrdDocument $skrd, PdfService $pdf)
    {
        $this->otorisasi($skrd);
        $skrd->load('merchant', 'market', 'signer', 'permit');
        $isi = $pdf->dariView('billing::pdf.skrd', ['skrd' => $skrd, 'ttd' => $skrd->tandaTanganDataUri()]);

        return $pdf->respons($isi, $skrd->nomor_dokumen);
    }

    public function bayar(SkrdDocument $skrd)
    {
        $this->otorisasi($skrd, true);

        try {
            $payment = $this->pay->mulai($skrd);
            $midtrans = $this->pay->dapatkanMidtransSnap($skrd, $payment);
            if (! empty($midtrans['redirect_url'])) {
                if (request()->expectsJson()) {
                    return response()->json(['data' => [
                        'payment' => $payment,
                        'redirect_url' => $midtrans['redirect_url'],
                        'snap_token' => $midtrans['token'],
                    ]], 201);
                }

                return redirect()->away($midtrans['redirect_url']);
            }
        } catch (\Throwable $e) {
            if (request()->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['aksi' => $e->getMessage()]);
        }

        if (request()->expectsJson()) {
            return $this->responsBerhasil('Tagihan pembayaran Midtrans siap.', [
                'payment' => $payment,
                'redirect_url' => $midtrans['redirect_url'] ?? null,
                'snap_token' => $midtrans['token'] ?? null,
            ], 201);
        }

        return redirect()->route('skrd.show', $skrd)->with('ok', 'Tagihan pembayaran Midtrans siap.');
    }

    /** Lingkungan lokal: meniru pembayaran sukses dari penyedia (Sandbox simulasi). */
    public function simulasi(RetributionPayment $payment)
    {
        abort_unless(app()->environment('local'), 404);
        $this->otorisasi($payment->skrd, true);

        return $this->jalankan(
            fn () => $this->pay->proses($payment->id_referensi, 'berhasil', 'MIDTRANS-SANDBOX-'.$payment->id, (string) $payment->jumlah),
            'Pembayaran disimulasikan berhasil (Sandbox). SIPT telah diterbitkan.'
        );
    }

    private function otorisasi(SkrdDocument $skrd, bool $hanyaPemilik = false): void
    {
        $u = auth()->user();
        $pemilik = $u->merchant && $u->merchant->id === $skrd->id_pedagang;
        $admin = $u->hasRole('admin') && $u->id_pasar === $skrd->id_pasar;
        $ok = $hanyaPemilik ? $pemilik : ($pemilik || $admin || $u->hasRole('super_admin'));
        abort_unless($ok, 403);
    }
}
