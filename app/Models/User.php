<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Notifications\ResetKataSandiNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property RoleUser $role_user
 * @property StatusAkun $status_aktif
 * @property int $session_version
 *
 * @use HasFactory<UserFactory>
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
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
            'session_version' => 'integer',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    /** @param string $token */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify((new ResetKataSandiNotification($token))->locale('id'));
    }

    /** @return BelongsTo<Penduduk, $this> */
    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'id_penduduk', 'id_penduduk');
    }

    /** @return HasMany<PengajuanPendataan, $this> */
    public function pengajuan(): HasMany
    {
        return $this->hasMany(PengajuanPendataan::class, 'id_user', 'id_user');
    }

    /** @return HasMany<PengajuanPendataan, $this> */
    public function pengajuanDivalidasi(): HasMany
    {
        return $this->hasMany(PengajuanPendataan::class, 'id_validator', 'id_user');
    }

    /** @return HasMany<LogAktivitas, $this> */
    public function logAktivitas(): HasMany
    {
        return $this->hasMany(LogAktivitas::class, 'id_user', 'id_user');
    }
}
