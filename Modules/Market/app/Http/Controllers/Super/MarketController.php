<?php

namespace Modules\Market\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use Modules\Market\Models\Market;
use Modules\Core\Services\AuditLogger;
use Illuminate\Http\Request;

class MarketController extends Controller
{
    public function index()
    {
        return $this->responsView('market::super.pasar', ['pasar' => Market::withCount('admins')->orderBy('nama')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());
        $m = Market::create($d);
        AuditLogger::catat('pasar.dibuat', $m, null, $m->toArray());

        return $this->responsBerhasil('Pasar ditambahkan.', $m, 201);
    }

    public function update(Request $r, Market $market)
    {
        $d = $r->validate($this->rules($market->id));
        $lama = $market->only(array_keys($d));
        $market->update($d);
        AuditLogger::catat('pasar.diubah', $market, $lama, $d);

        return $this->responsBerhasil('Pasar diperbarui.', $market);
    }
    
    public function destroy(Market $market)
    {
        $market->delete();
        AuditLogger::catat('pasar.dihapus', $market, $market->toArray(), null);

        return $this->responsBerhasil('Pasar dihapus.');
    }

    private function rules(?int $id = null): array
    {
        return [
            'kode_pasar' => 'required|max:30|unique:markets,kode_pasar'.($id ? ",$id" : ''),
            'nama' => 'required|max:150', 'kelas' => 'required|in:I,II,III', 'alamat' => 'required',
            'luas_m2' => 'nullable|numeric|min:0', 'nama_uptd' => 'nullable|max:150', 'rekening_pembayaran' => 'nullable|string',
            'status' => 'required|in:aktif,tidak_aktif',
        ];
    }
}
