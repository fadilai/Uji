<?php

namespace App\Models;

use App\Enums\JenisPermintaan;
use App\Enums\Prioritas;
use App\Enums\StatusPermintaan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Permintaan extends Model
{
    use SoftDeletes;

    protected $table = 'permintaan';

    protected $fillable = [
        'nomor',
        'judul',
        'jenis',
        'deskripsi',
        'target_tanggal',
        'prioritas',
        'status',
        'alasan_penolakan',
        'perangkat_daerah_id',
        'pemohon_id',
        'developer_id',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisPermintaan::class,
            'prioritas' => Prioritas::class,
            'status' => StatusPermintaan::class,
            'target_tanggal' => 'date',
            'deleted_at' => 'datetime',
        ];
    }

    public function perangkatDaerah(): BelongsTo
    {
        return $this->belongsTo(PerangkatDaerah::class)->withTrashed();
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemohon_id')->withTrashed();
    }

    public function developer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'developer_id')->withTrashed();
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class);
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(Lampiran::class);
    }
}
