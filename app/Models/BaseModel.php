<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Support\Str;

/**
 * Basis model domain. Skema berasal dari aplikasi lama (Prisma):
 * primary key string (cuid), bukan auto-increment.
 */
abstract class BaseModel extends Eloquent
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if ($model->getKeyName() === 'id' && empty($model->id)) {
                $model->id = (string) Str::ulid();
            }
        });
    }
}
