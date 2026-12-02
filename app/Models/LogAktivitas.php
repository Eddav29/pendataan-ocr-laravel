<?php

namespace App\Models;

use App\Enums\KategoriLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
