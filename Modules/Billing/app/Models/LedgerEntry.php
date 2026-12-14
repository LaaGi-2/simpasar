<?php

namespace Modules\Billing\Models;

use Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Buku besar: append-only. Tidak boleh diubah/dihapus. */
class LedgerEntry extends BaseModel
{
    protected $table = 'ledger_entries';
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['dicatat_pada' => 'datetime', 'jumlah' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Ledger bersifat append-only.'));
        static::deleting(fn () => throw new LogicException('Ledger tidak boleh dihapus.'));
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(RetributionPayment::class, 'id_pembayaran');
    }
}
