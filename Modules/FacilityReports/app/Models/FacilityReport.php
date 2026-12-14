<?php

namespace Modules\FacilityReports\Models;

use Modules\Core\Models\BaseModel;
use Modules\Auth\Models\User;
use Modules\Market\Models\MarketSlot;
use Modules\Merchant\Models\Merchant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacilityReport extends BaseModel
{
    protected $table = 'facility_reports';

    protected function casts(): array
    {
        return ['dilaporkan_pada' => 'datetime', 'diselesaikan_pada' => 'datetime'];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'id_pedagang');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(MarketSlot::class, 'id_slot');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(FacilityReportPhoto::class, 'id_laporan_fasilitas');
    }
}
