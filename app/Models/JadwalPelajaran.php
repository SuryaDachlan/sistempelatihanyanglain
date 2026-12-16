<?php

namespace App\Models;

use App\Support\JadwalSlotService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPelajaran extends Model
{
    use HasFactory;

    protected $table = 'jadwal_pelatihan';

    protected $primaryKey = 'id_jadwal';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_pelatihan',
        'sesi_jp',
        'jp_mulai',
        'jp_selesai',
        'jumlah_jp',
        'durasi_menit',
        'waktu_mulai',
        'waktu_selesai',
        'tanggal',
        'ruangan',
        'topik',
        'metode',
        'id_kurikulum',
        'id_instruktur',
        'pelatihan_id',
        'kurikulum_id',
        'instruktur_id',
        'jam_mulai',
        'jam_selesai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jp_mulai' => 'integer',
            'jp_selesai' => 'integer',
            'jumlah_jp' => 'integer',
            'durasi_menit' => 'integer',
            'sesi_jp' => 'integer',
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

    public function getJamMulaiAttribute(): ?string
    {
        return $this->attributes['waktu_mulai'] ?? null;
    }

    public function setJamMulaiAttribute(?string $value): void
    {
        $this->attributes['waktu_mulai'] = $value;
    }

    public function getJamSelesaiAttribute(): ?string
    {
        return $this->attributes['waktu_selesai'] ?? null;
    }

    public function setJamSelesaiAttribute(?string $value): void
    {
        $this->attributes['waktu_selesai'] = $value;
    }

    /* ------------------------------------------------------------------
     | Relasi
     * ------------------------------------------------------------------ */

    public function pelatihan(): BelongsTo
    {
        return $this->belongsTo(Pelatihan::class, 'id_pelatihan', 'id_pelatihan');
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum', 'id_kurikulum');
    }

    public function instruktur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_instruktur', 'id_user');
    }

    public function isSoftSkill(): bool
    {
        return JadwalSlotService::isSoftSkill($this->metode);
    }

    public function effectiveJp(): int
    {
        if (($this->jumlah_jp ?? 0) > 0) {
            return (int) $this->jumlah_jp;
        }

        if ($this->jp_mulai !== null && $this->jp_selesai !== null && $this->jp_selesai >= $this->jp_mulai) {
            return ($this->jp_selesai - $this->jp_mulai) + 1;
        }

        return max((int) ($this->sesi_jp ?? 0), 0);
    }

    public function effectiveDurationMinutes(): int
    {
        if (($this->durasi_menit ?? 0) > 0) {
            return (int) $this->durasi_menit;
        }

        return $this->effectiveJp() * JadwalSlotService::MINUTES_PER_JP;
    }

    public function slotLabel(): string
    {
        if ($this->jp_mulai !== null && $this->jp_selesai !== null) {
            return $this->jp_mulai === $this->jp_selesai
                ? 'JP '.$this->jp_mulai
                : 'JP '.$this->jp_mulai.' - '.$this->jp_selesai;
        }

        $jp = $this->effectiveJp();

        return $jp > 0 ? $jp.' JP' : '-';
    }

    public function sesiWaktuLabel(): ?string
    {
        if ($this->jp_mulai === null || $this->jp_selesai === null) {
            return null;
        }

        $afterJp = JadwalSlotService::ISOMA['after_jp'];

        if ($this->jp_selesai <= $afterJp) {
            return 'Pagi';
        }

        if ($this->jp_mulai > $afterJp) {
            return 'Siang';
        }

        return 'Pagi - Siang';
    }
}
