<?php

namespace Modules\Auth\Models;

use Modules\Market\Models\Market;
use Modules\Merchant\Models\Merchant;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Permission\Traits\HasRoles;

/**
 * Role (pedagang | admin | super_admin) dikelola Spatie Permission -> $user->hasRole('admin').
 * Admin Pasar terikat ke satu pasar lewat id_pasar; Super Admin: id_pasar NULL.
 */
class User extends Authenticatable
{
    use HasRoles;

    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'users';
    protected $guarded = [];
    protected $hidden = ['kata_sandi', 'remember_token'];

    protected function casts(): array
    {
        return ['kata_sandi' => 'hashed', 'tanda_tangan_diperbarui_pada' => 'datetime'];
    }

    // Kolom password kustom.
    public function getAuthPasswordName(): string
    {
        return 'kata_sandi';
    }

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class, 'id_pasar');
    }

    public function merchant(): HasOne
    {
        return $this->hasOne(Merchant::class, 'id_pengguna');
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }
}
