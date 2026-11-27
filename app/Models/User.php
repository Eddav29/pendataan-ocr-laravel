<?php

namespace App\Models;

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    public $timestamps = true;

    protected $fillable = [
        'nama',
        'email',
        'password_hash',
        'role_user',
        'status_aktif',
        'id_penduduk',
    ];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'role_user' => RoleUser::class,
            'status_aktif' => StatusAkun::class,
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'id_penduduk', 'id_penduduk');
    }

    public function pengajuan(): HasMany
    {
        return $this->hasMany(PengajuanPendataan::class, 'id_user', 'id_user');
    }

    public function pengajuanDivalidasi(): HasMany
    {
        return $this->hasMany(PengajuanPendataan::class, 'id_validator', 'id_user');
    }

    public function logAktivitas(): HasMany
    {
        return $this->hasMany(LogAktivitas::class, 'id_user', 'id_user');
    }
}
