<?php

namespace Modules\Billing\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use Modules\Billing\Models\RetributionTariff;
use Modules\Core\Services\AuditLogger;
use Illuminate\Http\Request;

class TariffController extends Controller
{
    public function index()
    {
        return $this->responsView('billing::super.tarif', ['tarif' => RetributionTariff::orderBy('kelas_pasar')->orderBy('jenis_fasilitas')->orderByDesc('berlaku_dari')->get()]);
    }

    /** Tarif baru menutup tarif lama (berlaku_sampai = sehari sebelum). SKRD lama tidak terpengaruh (snapshot). */
    public function store(Request $r)
    {
        $d = $r->validate([
            'kelas_pasar' => 'required|in:I,II,III', 'jenis_fasilitas' => 'required|in:toko,kios,los,pelataran',
            'tarif_per_m2' => 'required|numeric|min:0', 'berlaku_dari' => 'required|date', 'dasar_hukum' => 'nullable|string',
        ]);
        RetributionTariff::where('kelas_pasar', $d['kelas_pasar'])->where('jenis_fasilitas', $d['jenis_fasilitas'])
            ->whereNull('berlaku_sampai')->whereDate('berlaku_dari', '<', $d['berlaku_dari'])
            ->update(['berlaku_sampai' => \Illuminate\Support\Carbon::parse($d['berlaku_dari'])->subDay()]);
        $t = RetributionTariff::create($d);
        AuditLogger::catat('tarif.dibuat', $t, null, $t->toArray());

        return $this->responsBerhasil('Tarif disimpan.', $t, 201);
    }
}
