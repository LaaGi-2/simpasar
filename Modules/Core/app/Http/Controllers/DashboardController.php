<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Billing\Models\LedgerEntry;
use Modules\Market\Models\Market;
use Modules\Market\Models\MarketSlot;
use Modules\Merchant\Models\Merchant;
use Modules\Rental\Models\RentalRequest;
use Modules\Billing\Models\SkrdDocument;
use Modules\AccountDeletion\Models\UserDeletionRequest;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $u = auth()->user();
        $data = [];
        if ($u->hasRole('super_admin')) {
            $data = [
                'pasar' => Market::count(),
                'pemasukan' => LedgerEntry::where('jenis_entri', 'kredit')->sum('jumlah'),
                'hapus_tertunda' => UserDeletionRequest::where('status', 'tertunda')->count(),
            ];
        } elseif ($u->hasRole('admin')) {
            $p = $u->id_pasar;
            $data = [
                'pengajuan_tertunda' => RentalRequest::where('status', 'tertunda')->whereHas('slot.zone', fn ($q) => $q->where('id_pasar', $p))->count(),
                'verifikasi_tertunda' => Merchant::where('status_verifikasi', 'tertunda')->count(),
                'lapak_kosong' => MarketSlot::where('status_hunian', 'kosong')->whereHas('zone', fn ($q) => $q->where('id_pasar', $p))->count(),
            ];
        } else {
            $m = $u->merchant;
            $data = [
                'merchant' => $m,
                'izin' => $m?->activePermit()->with('slot.zone.market')->first(),
                'skrd_belum' => $m ? SkrdDocument::where('id_pedagang', $m->id)->where('status', 'belum_dibayar')->get() : collect(),
                'riwayat' => $m ? SkrdDocument::where('id_pedagang', $m->id)->latest('awal_periode')->latest('id')->take(3)->get() : collect(),
            ];
        }

        $view = $u->hasAnyRole(['super_admin', 'admin']) ? 'core::dashboard' : 'core::pedagang.beranda';

        return $this->responsView($view, $data);
    }
}
