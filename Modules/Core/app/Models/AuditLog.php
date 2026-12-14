<?php

namespace Modules\Core\Models;

use Modules\Auth\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends BaseModel
{
    protected $table = 'audit_logs';
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['nilai_lama' => 'array', 'nilai_baru' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }
}
