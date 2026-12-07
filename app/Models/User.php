<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'user';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = true;

    protected $fillable = [
        'nim_nip', 'nama', 'email', 'role',
        'prodi', 'fakultas', 'no_hp', 'unit', 'alergi', 'aktif', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'role' => Role::class,
        'aktif' => 'boolean',
        'password' => 'hashed',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->id)) {
                $model->id = (string) \Illuminate\Support\Str::ulid();
            }
        });
    }

    public function antreanSebagaiMahasiswa(): HasMany
    {
        return $this->hasMany(Antrean::class, 'mahasiswa_id');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'peminjam_id');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id');
    }

    public function rekamMedis(): HasMany
    {
        return $this->hasMany(RekamMedis::class, 'mahasiswa_id');
    }

    public function isPetugas(): bool
    {
        return $this->role === Role::PETUGAS;
    }

    public function isMahasiswa(): bool
    {
        return $this->role === Role::MAHASISWA;
    }
}
