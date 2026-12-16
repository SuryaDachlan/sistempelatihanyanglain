<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penilaian extends Model
{
    use HasFactory;

    public const STATUS_KOMPETEN = 'Kompeten';

    public const STATUS_BELUM_KOMPETEN = 'Belum Kompeten';

    protected $table = 'penilaian';

    protected $primaryKey = 'id_nilai';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_pelatihan',
        'nama_peserta',
        'nilai_akhir',
        'id_siswa',
        'id_kurikulum',
        'id_instruktur',
        'nilai_teori',
        'nilai_praktek',
        'nilai_sikap',
        'predikat', // Kompeten, Belum Kompeten
        'catatan',
        // nama lama (kompatibilitas)
        'pelatihan_id',
        'siswa_id',
        'kurikulum_id',
        'instruktur_id',
    ];

    protected function casts(): array
    {
        return [
            'nilai_teori' => 'float',
            'nilai_praktek' => 'float',
            'nilai_sikap' => 'float',
            'nilai_akhir' => 'float',
        ];
    }

    /* ------------------------------------------------------------------
     | Accessor kompatibilitas (nama kolom lama -> kolom referensi)
     * ------------------------------------------------------------------ */

    public function getIdAttribute(): mixed
    {
        return $this->getKey();
    }

    public function getPelatihanIdAttribute(): ?int
    {
        return $this->attributes['id_pelatihan'] ?? null;
    }

    public function setPelatihanIdAttribute(?int $value): void
    {
        $this->attributes['id_pelatihan'] = $value;
    }

    public function getSiswaIdAttribute(): ?int
    {
        return $this->attributes['id_siswa'] ?? null;
    }

    public function setSiswaIdAttribute(?int $value): void
    {
        $this->attributes['id_siswa'] = $value;
    }

    public function getKurikulumIdAttribute(): ?int
    {
        return $this->attributes['id_kurikulum'] ?? null;
    }

    public function setKurikulumIdAttribute(?int $value): void
    {
        $this->attributes['id_kurikulum'] = $value;
    }

    public function getInstrukturIdAttribute(): ?int
    {
        return $this->attributes['id_instruktur'] ?? null;
    }

    public function setInstrukturIdAttribute(?int $value): void
    {
        $this->attributes['id_instruktur'] = $value;
    }

    /* ------------------------------------------------------------------
     | Relasi
     * ------------------------------------------------------------------ */

    public function pelatihan(): BelongsTo
    {
        return $this->belongsTo(Pelatihan::class, 'id_pelatihan', 'id_pelatihan');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum', 'id_kurikulum');
    }

    public function instruktur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_instruktur', 'id_user');
    }

    public static function normalizePredikat(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return match (strtoupper(trim($value))) {
            'K', 'KOMPETEN' => self::STATUS_KOMPETEN,
            'BK', 'BELUM KOMPETEN' => self::STATUS_BELUM_KOMPETEN,
            default => null,
        };
    }

    public function isKompeten(): bool
    {
        return self::normalizePredikat($this->predikat) === self::STATUS_KOMPETEN;
    }

    public function getKodeKompetensiAttribute(): string
    {
        return $this->isKompeten() ? 'K' : 'BK';
    }

    public function getLabelKompetensiAttribute(): string
    {
        return $this->isKompeten() ? 'K — Kompeten' : 'BK — Belum Kompeten';
    }
}
