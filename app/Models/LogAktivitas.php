<?php

namespace App\Models;

use App\Enums\KategoriLog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id_log
 * @property int|null $id_user
 * @property string $nama_aktor
 * @property KategoriLog $kategori
 * @property string $aksi
 * @property string|null $target_tipe
 * @property int|null $target_id
 * @property array<string, mixed>|null $nilai_lama
 * @property array<string, mixed>|null $nilai_baru
 * @property CarbonImmutable $created_at
 */
class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    protected $primaryKey = 'id_log';

    public $timestamps = true;

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_user', 'nama_aktor', 'kategori', 'aksi', 'target_tipe',
        'target_id', 'ip_address', 'nilai_lama', 'nilai_baru',
    ];

    protected function casts(): array
    {
        return [
            'kategori' => KategoriLog::class,
            'nilai_lama' => 'array',
            'nilai_baru' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
