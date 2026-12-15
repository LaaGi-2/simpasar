<?php

namespace Modules\Market\Models;

use Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketZone extends BaseModel
{
    protected $table = 'market_zones';

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class, 'id_pasar');
    }

    public function slots(): HasMany
    {
        return $this->hasMany(MarketSlot::class, 'id_zona');
    }
}
