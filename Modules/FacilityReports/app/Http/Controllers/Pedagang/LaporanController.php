<?php

namespace Modules\FacilityReports\Http\Controllers\Pedagang;

use App\Http\Controllers\Controller;
use Modules\Core\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LaporanController extends Controller
{
    public function index()
    {
        $m = auth()->user()->merchant;
        $laporan = $m ? $m->facilityReports()->with('slot', 'photos')->latest('id')->get() : collect();
        $izin = $m?->activePermit()->with('slot')->first();

        return $this->responsView('facilityreports::pedagang.laporan', ['laporan' => $laporan, 'izin' => $izin]);
    }

    public function create()
    {
        $izin = auth()->user()->merchant?->activePermit()->with('slot')->first();

        return $this->responsView('facilityreports::pedagang.buat', ['izin' => $izin]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['judul' => 'nullable|string|max:100', 'deskripsi' => 'required|string|max:2000', 'foto.*' => 'nullable|image|max:4096', 'foto' => 'nullable|array|max:5']);
        $m = $r->user()->merchant;
        abort_unless($m && $m->terverifikasi(), 403);
        $izin = $m->activePermit;
        // Tabel belum punya kolom judul: simpan sebagai baris pertama deskripsi.
        if (! empty($d['judul'])) {
            $d['deskripsi'] = $d['judul']."\n".$d['deskripsi'];
        }

        $laporan = DB::transaction(function () use ($d, $r, $m, $izin) {
            $lap = $m->facilityReports()->create(['id_slot' => $izin?->id_slot, 'deskripsi' => $d['deskripsi']]);
            foreach ($r->file('foto', []) as $f) {
                $lap->photos()->create(['path_foto' => Storage::disk('local')->putFile('laporan', $f), 'diunggah_oleh' => $r->user()->id]);
            }
            AuditLogger::catat('laporan.dibuat', $lap);

            return $lap->load('slot', 'photos');
        });

        if (! $r->expectsJson()) {
            return redirect()->route('pedagang.laporan')->with('ok', 'Laporan terkirim.');
        }

        return $this->responsBerhasil('Laporan terkirim.', $laporan, 201);
    }
}
