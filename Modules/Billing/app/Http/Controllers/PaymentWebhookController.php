<?php

namespace Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Core\Exceptions\DomainException;
use Modules\Billing\Services\PaymentService;
use Illuminate\Http\Request;

/**
 * Webhook pembayaran Midtrans (POST /webhook/midtrans); fake payload hanya dipakai oleh pengujian:
 *  - midtrans: JSON notifikasi Midtrans (order_id, status_code, gross_amount, signature_key, transaction_status, ...)
 *  - fake:     { reference, status: success|failed|expired, provider_transaction_id?, amount } + header X-Signature (HMAC-SHA256)
 * Idempoten: notifikasi berulang aman.
 */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $r, PaymentService $pay)
    {
        $body = $r->getContent();
        $payload = json_decode($body, true);
        $payload = is_array($payload) ? $payload : [];

        try {
            $n = $pay->bacaWebhook($body, $payload, $r->header('X-Signature'));
            if ($n === null) {
                return response()->json(['pesan' => 'signature tidak valid'], 401);
            }
            if ($n['status'] === 'tertunda') {
                return response()->json(['hasil' => 'diabaikan']);
            }
            $hasil = $pay->proses($n['reference'], $n['status'], $n['provider_transaction_id'], $n['amount']);
        } catch (DomainException $e) {
            return response()->json(['pesan' => $e->getMessage()], 422);
        }

        return response()->json(['hasil' => $hasil]);
    }
}
