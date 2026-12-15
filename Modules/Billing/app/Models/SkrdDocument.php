<?php

namespace Modules\Billing\Models;

use Modules\Core\Models\BaseModel;
use Modules\Auth\Models\User;
use Modules\Market\Models\Market;
use Modules\Market\Models\MarketSlot;
use Modules\Merchant\Models\Merchant;
use Modules\Rental\Models\RentalRequest;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use LogicException;

/**
 * SKRD yang sudah terbit TIDAK boleh diubah (hanya kolom `status`).
 * Koreksi = batalkan (status 'dibatalkan') lalu terbitkan ulang.
 */
class SkrdDocument extends BaseModel
{
    protected $table = 'skrd_documents';

    protected function casts(): array
    {
        return [
            'diterbitkan_pada' => 'datetime',
            'awal_periode' => 'date',
            'akhir_periode' => 'date',
            'jatuh_tempo' => 'date',
            'snapshot_dasar_hukum' => 'array',
            'jumlah_total' => 'decimal:2',
            'tarif_per_m2' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $m) {
            $dilarang = array_diff(array_keys($m->getDirty()), ['status', 'diperbarui_pada']);
            if ($dilarang) {
                throw new LogicException('SKRD yang diterbitkan tidak boleh diubah: '.implode(',', $dilarang));
            }
        });
        static::deleting(fn () => throw new LogicException('SKRD tidak boleh dihapus; gunakan pembatalan.'));
    }

    public function rentalRequest(): BelongsTo
    {
        return $this->belongsTo(RentalRequest::class, 'id_pengajuan_sewa');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'id_pedagang');
    }

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class, 'id_pasar');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(MarketSlot::class, 'id_slot');
    }

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(RetributionTariff::class, 'id_tarif');
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditandatangani_oleh');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(RetributionPayment::class, 'id_skrd');
    }

    public function permit(): HasOne
    {
        return $this->hasOne(Permit::class, 'id_skrd');
    }

    /** Tanda tangan snapshot sebagai data URI (untuk PDF; tanpa akses jaringan/berkas publik). */
    public function tandaTanganDataUri(): ?string
    {
        $disk = Storage::disk('local');
        if (! $this->path_snapshot_tanda_tangan || ! $disk->exists($this->path_snapshot_tanda_tangan)) {
            return null;
        }
        $mime = strtolower(pathinfo($this->path_snapshot_tanda_tangan, PATHINFO_EXTENSION)) === 'png' ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($disk->get($this->path_snapshot_tanda_tangan));
    }
}
