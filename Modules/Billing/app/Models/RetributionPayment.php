<?php

namespace Modules\Billing\Models;

use Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RetributionPayment extends BaseModel
{
    protected $table = 'retribution_payments';

    protected function casts(): array
    {
        return ['dibuat_pada_qris' => 'datetime', 'kedaluwarsa_pada' => 'datetime', 'dibayar_pada' => 'datetime'];
    }

    public function skrd(): BelongsTo
    {
        return $this->belongsTo(SkrdDocument::class, 'id_skrd');
    }

    public function ledgerEntry(): HasOne
    {
        return $this->hasOne(LedgerEntry::class, 'id_pembayaran');
    }

    public function sudahKedaluwarsa(): bool
    {
        return $this->kedaluwarsa_pada->isPast();
    }
}
