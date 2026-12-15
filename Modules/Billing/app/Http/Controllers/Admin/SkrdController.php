<?php

namespace Modules\Billing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Billing\Models\SkrdDocument;
use Modules\Billing\Services\SkrdService;
use Illuminate\Http\Request;

class SkrdController extends Controller
{
    public function __construct(private SkrdService $skrd)
    {
    }

    public function index(Request $r)
    {
        $pasar = $this->idPasarAdmin();
        $status = $r->query('status', 'belum_dibayar');
        $cari = trim((string) $r->query('cari', ''));
        $list = SkrdDocument::with('merchant', 'slot.zone', 'permit')
            ->where('id_pasar', $pasar)
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nomor_dokumen', 'like', "%{$cari}%")
                ->orWhere('snapshot_nama_wajib_retribusi', 'like', "%{$cari}%")->orWhere('snapshot_npwrd', 'like', "%{$cari}%")))
            ->latest('id')->paginate(20)->withQueryString();

        return $this->responsView('billing::admin.skrd', ['list' => $list, 'status' => $status, 'cari' => $cari]);
    }

    public function batalkan(Request $r, SkrdDocument $skrd)
    {
        abort_unless($skrd->id_pasar === $this->idPasarAdmin(), 403);
        $d = $r->validate(['alasan' => 'required|string|max:500']);
        $ulang = $r->boolean('terbit_ulang');

        return $this->jalankan(
            fn () => $this->skrd->batalkan($skrd, $r->user(), $d['alasan'], $ulang),
            $ulang ? 'SKRD dibatalkan dan diterbitkan ulang.' : 'SKRD dibatalkan; permohonan ditutup.'
        );
    }
}
