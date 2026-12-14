<?php

namespace Modules\Rental\Services;

use Modules\Core\Services\AuditLogger;
use Modules\Merchant\Models\Merchant;

class NpwrdGenerator
{
    /**
     * Terbitkan NPWRD permanen jika belum ada.
     * Format: random integer sepanjang 12 angka.
     * Panggil di dalam DB::transaction().
     */
    public function pastikan(Merchant $m): string
    {
        if ($m->npwrd && preg_match('/^\d{12}$/', (string) $m->npwrd)) {
            return $m->npwrd;
        }

        do {
            $angka = (string) random_int(100000000000, 999999999999);
        } while (Merchant::where('npwrd', $angka)->exists());

        $m->npwrd = $angka;
        $m->save();
        AuditLogger::catat('npwrd.terbit', $m, null, ['npwrd' => $m->npwrd]);

        return $m->npwrd;
    }
}
