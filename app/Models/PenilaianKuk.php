<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenilaianKuk extends Model
{
    use HasFactory;

    public const STATUS_KOMPETEN = 'K';

    public const STATUS_BELUM_KOMPETEN = 'BK';

    public const VALID_STATUSES = [
        self::STATUS_KOMPETEN,
        self::STATUS_BELUM_KOMPETEN,
    ];

    protected $table = 'penilaian_kuk';

    protected $fillable = [
        'id_pelatihan',
        'id_kurikulum',
        'id_siswa',
        'id_kriteria',
        'percobaan_1',
        'percobaan_2',
        'percobaan_3',
        'dinilai_oleh',
    ];

    protected function casts(): array
    {
        return [
            'id_pelatihan' => 'integer',
            'id_kurikulum' => 'integer',
            'id_siswa' => 'integer',
            'id_kriteria' => 'integer',
            'dinilai_oleh' => 'integer',
        ];
    }

    public function pelatihan(): BelongsTo
    {
        return $this->belongsTo(Pelatihan::class, 'id_pelatihan', 'id_pelatihan');
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum', 'id_kurikulum');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function kriteria(): BelongsTo
    {
        return $this->belongsTo(KriteriaKerja::class, 'id_kriteria', 'id_kriteria');
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dinilai_oleh', 'id_user');
    }

    public function latestStatus(): ?string
    {
        foreach ([$this->percobaan_3, $this->percobaan_2, $this->percobaan_1] as $attempt) {
            if ($attempt === self::STATUS_KOMPETEN || $attempt === self::STATUS_BELUM_KOMPETEN) {
                return $attempt;
            }
        }

        return null;
    }

    public function isKompeten(): bool
    {
        return $this->latestStatus() === self::STATUS_KOMPETEN;
    }
}
