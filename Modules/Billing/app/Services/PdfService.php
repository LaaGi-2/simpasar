<?php

namespace Modules\Billing\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Render view Blade -> PDF (dompdf, tanpa akses jaringan; gambar disematkan sebagai data URI). */
class PdfService
{
    public function dariView(string $view, array $data, string $kertas = 'A4'): string
    {
        $opsi = new Options();
        $opsi->set('isRemoteEnabled', false);
        $opsi->set('defaultFont', 'Helvetica');

        $pdf = new Dompdf($opsi);
        $pdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $pdf->setPaper($kertas, 'portrait');
        $pdf->render();

        return $pdf->output();
    }

    public function respons(string $isi, string $namaBerkas)
    {
        return response($isi, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.str_replace(['/', '\\', '"'], '-', $namaBerkas).'.pdf"',
        ]);
    }
}
