<?php

namespace Modules\Billing\Models;

use Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;

class RetributionTariff extends BaseModel
{
    protected $table = 'retribution_tariffs';

    protected function casts(): array
    {
        return ['berlaku_dari' => 'date', 'berlaku_sampai' => 'date'];
    }

    /** Tarif yang berlaku pada tanggal tertentu. */
    public function scopeBerlakuPada(Builder $q, $tanggal): Builder
    {
        return $q->whereDate('berlaku_dari', '<=', $tanggal)
            ->where(fn ($w) => $w->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai', '>=', $tanggal));
    }
}
