<?php

namespace Modules\Market\Models;

use Modules\Core\Models\BaseModel;
use Modules\Auth\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Market extends BaseModel
{
    protected $table = 'markets';

    public function zones(): HasMany
    {
        return $this->hasMany(MarketZone::class, 'id_pasar');
    }

    public function admins(): HasMany
    {
        return $this->hasMany(User::class, 'id_pasar');
    }

    public function slots(): HasManyThrough
    {
        return $this->hasManyThrough(MarketSlot::class, MarketZone::class, 'id_pasar', 'id_zona');
    }
}
