<?php

namespace Modules\Billing\Services;

use Modules\Core\Services\AuditLogger;
use Modules\Market\Models\MarketSlot;
use Modules\Billing\Models\Permit;
use Modules\Billing\Models\SkrdDocument;

class PermitService
{
    /**
     * Terbitkan SIPT setelah SKRD lunas. Panggil dalam DB::transaction().
     * SIPT lama TIDAK dihapus: dinonaktifkan (kedaluwarsa) dan ditautkan lewat id_izin_sebelumnya.
     */
    public function terbitkan(SkrdDocument $skrd): Permit
    {
        if ($skrd->permit()->exists()) {
            return $skrd->permit; // idempoten
        }
        $req = $skrd->rentalRequest;
        $sebelumnya = $req->id_izin_saat_ini ? Permit::whereKey($req->id_izin_saat_ini)->lockForUpdate()->first() : null;
        $sebelumnya?->update(['status' => 'kedaluwarsa']); // harus lebih dulu agar unique "satu aktif" lolos

        $permit = Permit::create([
            'id_skrd' => $skrd->id,
            'id_pedagang' => $skrd->id_pedagang,
            'id_slot' => $skrd->id_slot,
            'id_izin_sebelumnya' => $sebelumnya?->id,
            'nomor_izin' => sprintf('SIPT/%s/%s/%05d', $skrd->snapshot_kode_pasar, now()->format('Y'), $skrd->id),
            'tanggal_terbit' => now()->toDateString(),
            'berlaku_dari' => $skrd->awal_periode,
            'berlaku_sampai' => $skrd->akhir_periode,
            'status' => 'aktif',
            'diterbitkan_oleh' => $skrd->ditandatangani_oleh,
        ]);
        MarketSlot::whereKey($skrd->id_slot)->update(['status_hunian' => 'dihuni']);
        AuditLogger::catat('sipt.terbit', $permit, null, ['nomor' => $permit->nomor_izin]);

        return $permit;
    }
}
