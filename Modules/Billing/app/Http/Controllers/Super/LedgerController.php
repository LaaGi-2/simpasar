<?php

namespace Modules\Billing\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use Modules\Billing\Models\LedgerEntry;
use Modules\Market\Models\Market;

class LedgerController extends Controller
{
    public function index()
    {
        $entries = LedgerEntry::with('payment.skrd.market')->latest('dicatat_pada')->paginate(30);
        $perPasar = LedgerEntry::query()
            ->join('retribution_payments as p', 'p.id', '=', 'ledger_entries.id_pembayaran')
            ->join('skrd_documents as s', 's.id', '=', 'p.id_skrd')
            ->join('markets as m', 'm.id', '=', 's.id_pasar')
            ->where('ledger_entries.jenis_entri', 'kredit')
            ->groupBy('m.id', 'm.nama')->selectRaw('m.nama, SUM(ledger_entries.jumlah) as total')->get();

        return $this->responsView('billing::super.ledger', ['entries' => $entries, 'perPasar' => $perPasar]);
    }
}
