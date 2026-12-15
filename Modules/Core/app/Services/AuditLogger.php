<?php

namespace Modules\Core\Services;

use Modules\Core\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public static function catat(string $aksi, ?Model $model = null, ?array $lama = null, ?array $baru = null): void
    {
        AuditLog::create([
            'id_pengguna' => Auth::id(),
            'aksi' => $aksi,
            'nama_tabel' => $model?->getTable(),
            'id_rekaman' => $model?->getKey(),
            'nilai_lama' => $lama,
            'nilai_baru' => $baru,
            'alamat_ip' => request()?->ip(),
        ]);
    }
}
