<?php

namespace Modules\Merchant\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Merchant\Models\Merchant;
use Modules\Core\Services\AuditLogger;
use Illuminate\Http\Request;

class MerchantController extends Controller
{
    public function index(Request $r)
    {
        $status = $r->query('status', 'tertunda');
        $list = Merchant::with('user')->when($status !== 'semua', fn ($q) => $q->where('status_verifikasi', $status))->latest('id')->paginate(20)->withQueryString();

        return $this->responsView('merchant::admin.pedagang', ['list' => $list, 'status' => $status]);
    }

    public function verifikasi(Request $r, Merchant $merchant)
    {
        $d = $r->validate(['aksi' => 'required|in:terima,tolak', 'catatan' => 'required_if:aksi,tolak|nullable|string|max:500']);
        $lama = ['status' => $merchant->status_verifikasi];
        $merchant->update([
            'status_verifikasi' => $d['aksi'] === 'terima' ? 'terverifikasi' : 'ditolak',
            'diverifikasi_oleh' => $r->user()->id, 'diverifikasi_pada' => now(), 'catatan_verifikasi' => $d['catatan'] ?? null,
        ]);
        AuditLogger::catat('pedagang.verifikasi', $merchant, $lama, ['status' => $merchant->status_verifikasi]);

        return $this->responsBerhasil('Verifikasi disimpan.', $merchant);
    }

}
