<?php

namespace Modules\Market\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Market\Models\MarketSlot;
use Modules\Market\Models\MarketZone;
use Modules\Core\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SlotController extends Controller
{
    public function index()
    {
        $zones = MarketZone::with(['slots' => fn ($q) => $q->orderBy('kode_slot')])->where('id_pasar', $this->idPasarAdmin())->get();

        return $this->responsView('market::admin.slot', ['zones' => $zones]);
    }

    public function storeZone(Request $r)
    {
        $p = $this->idPasarAdmin();
        $d = $r->validate(['nama_zona' => ['required', 'max:100', Rule::unique('market_zones')->where('id_pasar', $p)], 'deskripsi' => 'nullable|string']);
        $z = MarketZone::create($d + ['id_pasar' => $p]);
        AuditLogger::catat('zona.dibuat', $z, null, $z->toArray());

        return $this->responsBerhasil('Zona ditambahkan.', $z, 201);
    }

    public function storeSlot(Request $r)
    {
        $d = $r->validate([
            'id_zona' => 'required|exists:market_zones,id', 'kode_slot' => 'required|max:50', 'nomor_slot' => 'required|max:50',
            'jenis_fasilitas' => 'required|in:toko,kios,los,pelataran', 'luas_m2' => 'required|numeric|gt:0',
        ]);
        $zona = MarketZone::findOrFail($d['id_zona']);
        abort_unless($zona->id_pasar === $this->idPasarAdmin(), 403);
        if (MarketSlot::where('id_zona', $zona->id)->where(fn ($q) => $q->where('nomor_slot', $d['nomor_slot'])->orWhere('kode_slot', $d['kode_slot']))->exists()) {
            return $this->responsGagal('Kode/nomor lapak sudah dipakai dalam zona ini.', 409);
        }
        $s = MarketSlot::create($d);
        AuditLogger::catat('slot.dibuat', $s, null, $s->toArray());

        return $this->responsBerhasil('Lapak ditambahkan.', $s, 201);
    }

    /** Admin hanya mengubah kondisi fisik; status_hunian diatur oleh alur sewa. */
    public function update(Request $r, MarketSlot $slot)
    {
        abort_unless($slot->zone->id_pasar === $this->idPasarAdmin(), 403);
        $d = $r->validate(['status_kondisi' => 'required|in:baik,rusak,pemeliharaan']);
        $lama = ['status_kondisi' => $slot->status_kondisi];
        $slot->update($d);
        AuditLogger::catat('slot.kondisi', $slot, $lama, $d);

        return $this->responsBerhasil('Kondisi lapak diperbarui.', $slot);
    }
}
