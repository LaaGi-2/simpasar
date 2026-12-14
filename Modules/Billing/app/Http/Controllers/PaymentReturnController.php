<?php

namespace Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Billing\Models\RetributionPayment;

class PaymentReturnController extends Controller
{
    public function __invoke(Request $request)
    {
        $orderId = $request->query('order_id');
        abort_unless(\is_string($orderId) && $orderId !== '', 404);

        $payment = RetributionPayment::where('id_referensi', $orderId)->firstOrFail();

        return redirect()->route('skrd.show', [
            'skrd' => $payment->id_skrd,
            'order_id' => $orderId,
        ]);
    }
}
