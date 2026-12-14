<?php

namespace Modules\Billing\Models;

use Modules\Core\Models\BaseModel;
use Modules\Auth\Models\User;
use Modules\Market\Models\MarketSlot;
use Modules\Merchant\Models\Merchant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** SIPT. Jangan pernah dihapus; perpanjangan membuat baris baru yang menunjuk id_izin_sebelumnya. */
class Permit extends BaseModel
{
    protected $table = 'permits';

    protected function casts(): array
    {
        return ['tanggal_terbit' => 'date', 'berlaku_dari' => 'date', 'berlaku_sampai' => 'date'];
    }

    public function skrd(): BelongsTo
    {
        return $this->belongsTo(SkrdDocument::class, 'id_skrd');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'id_pedagang');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(MarketSlot::class, 'id_slot');
    }

    public function previous(): BelongsTo
    {
        return $this->belongsTo(self::class, 'id_izin_sebelumnya');
    }

    public function next(): HasOne
    {
        return $this->hasOne(self::class, 'id_izin_sebelumnya');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterbitkan_oleh');
    }
}
