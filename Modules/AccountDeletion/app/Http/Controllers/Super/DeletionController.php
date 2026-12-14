<?php

namespace Modules\AccountDeletion\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use Modules\AccountDeletion\Models\UserDeletionRequest;
use Modules\Core\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeletionController extends Controller
{
    public function index()
    {
        return $this->responsView('accountdeletion::super.hapus-akun', ['list' => UserDeletionRequest::with('target', 'requester')->latest('id')->paginate(20)]);
    }

    /** Disetujui => akun dinonaktifkan (bukan dihapus fisik: riwayat SKRD/SIPT/ledger wajib utuh). */
    public function putuskan(Request $r, UserDeletionRequest $req)
    {
        $d = $r->validate(['aksi' => 'required|in:setujui,tolak']);
        if ($req->status !== 'tertunda') {
            return $this->responsGagal('Sudah diputuskan.', 409);
        }
        DB::transaction(function () use ($req, $d, $r) {
            $req->update(['status' => $d['aksi'] === 'setujui' ? 'disetujui' : 'ditolak', 'diputuskan_oleh' => $r->user()->id, 'diputuskan_pada' => now()]);
            if ($d['aksi'] === 'setujui') {
                $req->target->update(['status' => 'tidak_aktif']);
                DB::table('api_tokens')->where('id_pengguna', $req->id_pengguna)->delete();
            }
            AuditLogger::catat('akun.hapus_diputuskan', $req, null, ['aksi' => $d['aksi']]);
        });

        return $this->responsBerhasil('Keputusan disimpan.', $req->fresh());
    }
}
