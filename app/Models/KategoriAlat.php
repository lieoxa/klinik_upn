<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriAlat extends BaseModel
{
    protected $table = 'kategori_alat';

    public $timestamps = false;

    public function alat(): HasMany
    {
        return $this->hasMany(Alat::class, 'kategori_id');
    }
}
