<?php

namespace Modules\Merchant\Models;

use Modules\Billing\Models\Permit;
use Modules\Billing\Models\SkrdDocument;
use Modules\Core\Models\BaseModel;
use Modules\Auth\Models\User;
use Modules\FacilityReports\Models\FacilityReport;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Merchant extends BaseModel
{
    protected $table = 'merchants';

    protected function casts(): array
    {
        return ['diverifikasi_pada' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function permits(): HasMany
    {
        return $this->hasMany(Permit::class, 'id_pedagang');
    }

    public function activePermit(): HasOne
    {
        return $this->hasOne(Permit::class, 'id_pedagang')->where('status', 'aktif');
    }

    public function skrdDocuments(): HasMany
    {
        return $this->hasMany(SkrdDocument::class, 'id_pedagang');
    }

    public function facilityReports(): HasMany
    {
        return $this->hasMany(FacilityReport::class, 'id_pedagang');
    }

    public function terverifikasi(): bool
    {
        return $this->status_verifikasi === 'terverifikasi';
    }
}
