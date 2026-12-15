<?php

namespace Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Billing\Models\Permit;
use Modules\Billing\Services\PdfService;

class PermitController extends Controller
{
    /** Cetak SIPT ke PDF. Akses: pemilik, admin pasar terkait, super admin. */
    public function pdf(Permit $permit, PdfService $pdf)
    {
        $permit->load('skrd.market', 'skrd.signer', 'skrd.merchant', 'slot.zone');
        $skrd = $permit->skrd;
        $u = auth()->user();
        $ok = $u->hasRole('super_admin')
            || ($u->hasRole('admin') && $u->id_pasar === $skrd->id_pasar)
            || $u->merchant?->id === $permit->id_pedagang;
        abort_unless($ok, 403);

        $isi = $pdf->dariView('billing::pdf.sipt', ['permit' => $permit, 'skrd' => $skrd, 'ttd' => $skrd->tandaTanganDataUri()]);

        return $pdf->respons($isi, $permit->nomor_izin);
    }
}
