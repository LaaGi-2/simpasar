<?php

namespace Modules\Rental\Models;

use Modules\Billing\Models\Permit;
use Modules\Billing\Models\SkrdDocument;
use Modules\Core\Models\BaseModel;
use Modules\Auth\Models\User;
use Modules\Market\Models\MarketSlot;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RentalRequest extends BaseModel
{
    protected $table = 'rental_requests';

    protected function casts(): array
    {
        return ['diajukan_pada' => 'datetime', 'disetujui_pada' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(MarketSlot::class, 'id_slot');
    }

    /** SIPT lama yang diperpanjang (hanya jenis 'perpanjangan'). */
    public function currentPermit(): BelongsTo
    {
        return $this->belongsTo(Permit::class, 'id_izin_saat_ini');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    /** SKRD terbaru (bisa berstatus dibatalkan bila belum diterbitkan ulang). */
    public function skrd(): HasOne
    {
        return $this->hasOne(SkrdDocument::class, 'id_pengajuan_sewa')->latestOfMany();
    }

    /** Seluruh SKRD (termasuk yang dibatalkan lalu diterbitkan ulang). */
    public function skrdDocuments(): HasMany
    {
        return $this->hasMany(SkrdDocument::class, 'id_pengajuan_sewa');
    }
}
