<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as Eloquent;

class HariLibur extends Eloquent
{
    protected $table = 'hari_libur';

    protected $primaryKey = 'tanggal';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'tanggal' => 'date',
    ];
}
