<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

/** Dasar semua model SIMPASAR: timestamp berbahasa Indonesia, mass-assignment dikontrol di service. */
abstract class BaseModel extends Model
{
    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = 'diperbarui_pada';

    protected $guarded = [];
}
