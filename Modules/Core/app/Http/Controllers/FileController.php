<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\FacilityReports\Models\FacilityReportPhoto;
use Modules\Merchant\Models\Merchant;
use Modules\Billing\Models\SkrdDocument;
use Illuminate\Support\Facades\Storage;

/** Menyajikan berkas PRIVATE (KTP, tanda tangan SKRD, foto laporan) setelah otorisasi. */
class FileController extends Controller
{
    public function ktp(Merchant $merchant)
    {
        $u = auth()->user();
        abort_unless($u->hasAnyRole(['admin', 'super_admin']) || $u->merchant?->id === $merchant->id, 403);

        return Storage::disk('local')->response($merchant->foto_ktp);
    }

    public function ttd(SkrdDocument $skrd)
    {
        $u = auth()->user();
        $ok = $u->hasRole('super_admin') || ($u->hasRole('admin') && $u->id_pasar === $skrd->id_pasar) || $u->merchant?->id === $skrd->id_pedagang;
        abort_unless($ok, 403);

        return Storage::disk('local')->response($skrd->path_snapshot_tanda_tangan);
    }

    public function foto(FacilityReportPhoto $photo)
    {
        $u = auth()->user();
        $lap = $photo->report;
        $ok = $u->hasRole('super_admin') || $u->merchant?->id === $lap->id_pedagang
            || ($u->hasRole('admin') && $lap->slot?->zone->id_pasar === $u->id_pasar);
        abort_unless($ok, 403);

        return Storage::disk('local')->response($photo->path_foto);
    }
}
