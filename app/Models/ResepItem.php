<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResepItem extends BaseModel
{
    protected $table = 'resep_item';

    public $timestamps = false;

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function rekamMedis(): BelongsTo
    {
        return $this->belongsTo(RekamMedis::class, 'rekam_medis_id');
    }
}
