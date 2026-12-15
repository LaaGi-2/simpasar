<?php

namespace Modules\Market\Models;

use Modules\Billing\Models\Permit;
use Modules\Core\Models\BaseModel;
use Modules\Rental\Models\RentalRequest;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketSlot extends BaseModel
{
    protected $table = 'market_slots';

    public function zone(): BelongsTo
    {
        return $this->belongsTo(MarketZone::class, 'id_zona');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(RentalRequest::class, 'id_slot');
    }

    public function permits(): HasMany
    {
        return $this->hasMany(Permit::class, 'id_slot');
    }

    public function market(): Market
    {
        return $this->zone->market;
    }

    public function label(): string
    {
        return ucfirst($this->jenis_fasilitas)." {$this->kode_slot} ({$this->luas_m2} m²)";
    }
}
