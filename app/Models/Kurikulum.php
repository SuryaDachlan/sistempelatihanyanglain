<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Kurikulum extends Model
{
    use HasFactory;

    public const KELOMPOK_UNIT_KOMPETENSI = 'unit_kompetensi';

    public const KELOMPOK_NON_UNIT_KOMPETENSI = 'non_unit_kompetensi';

    public const KELOMPOK_OJT = 'ojt';

    public const KELOMPOKS = [
        self::KELOMPOK_UNIT_KOMPETENSI,
        self::KELOMPOK_NON_UNIT_KOMPETENSI,
        self::KELOMPOK_OJT,
    ];

    protected $table = 'kurikulum';

    protected $primaryKey = 'id_kurikulum';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_pelatihan',
        'id_uk',
        'kelompok',
        'id_instruktur',
        'id_instruktur_2',
        'nama_instruktur',
        'nama_instruktur_2',
        'uraian_materi',
        'kode_materi',
        'nama_materi',
        'teori_jam',
        'praktek_jam',
        'total_jam',
        'created_by',
        'pelatihan_id',
        'unit_kompetensi_id',
        'pokok_bahasan',
    ];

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

    public function setPelatihanIdAttribute(?int$value): void
    {
        $this->attributes['id_pelatihan'] = $value;
    }

    public function getUnitKompetensiIdAttribute(): ?int
    {
        return $this->attributes['id_uk'] ?? null;
    }

    public function setUnitKompetensiIdAttribute(?int$value): void
    {
        $this->attributes['id_uk'] = $value;
    }

    public function getPokokBahasanAttribute(): ?string
    {
        return $this->attributes['uraian_materi'] ?? null;
    }

    public function setPokokBahasanAttribute(?string $value): void
    {
        $this->attributes['uraian_materi'] = $value ?? '';
    }

    public function getJpTeoriAttribute(): int
    {
        return (int) ($this->attributes['teori_jam'] ?? 0);
    }

    public function getJpPraktikAttribute(): int
    {
        return (int) ($this->attributes['praktek_jam'] ?? 0);
    }

    public function getTotalJpAttribute(): int
    {
        return (int) ($this->attributes['total_jam'] ?? 0);
    }

    public function getIdUnitAttribute(): ?int
    {
        return $this->attributes['id_uk'] ?? null;
    }

    public function effectiveKelompok(): string
    {
        $kelompok = $this->attributes['kelompok'] ?? self::KELOMPOK_UNIT_KOMPETENSI;

        return in_array($kelompok, self::KELOMPOKS, true)
            ? $kelompok
            : self::KELOMPOK_UNIT_KOMPETENSI;
    }

    public function resolvedInstrukturName(?Collection $instrukturByKurikulum = null): string
    {
        $names = $this->resolvedInstrukturNames();
        if ($names !== []) {
            return implode(' / ', $names);
        }

        $fromJadwal = $instrukturByKurikulum?->get($this->id_kurikulum);
        if (is_string($fromJadwal) && trim($fromJadwal) !== '') {
            return trim($fromJadwal);
        }

        return '-';
    }

    /**
     * @return array<int, string>
     */
    public function resolvedInstrukturNames(): array
    {
        $names = [];

        $name1 = trim((string) ($this->attributes['nama_instruktur'] ?? ''));
        if ($name1 === '' && $this->relationLoaded('instruktur') && $this->instruktur !== null) {
            $name1 = (string) ($this->instruktur->nama_lengkap ?? '');
        } elseif ($name1 === '' && array_key_exists('id_instruktur', $this->attributes) && $this->attributes['id_instruktur']) {
            $name1 = (string) ($this->instruktur?->nama_lengkap ?? '');
        }
        if ($name1 !== '') {
            $names[] = $name1;
        }

        $name2 = trim((string) ($this->attributes['nama_instruktur_2'] ?? ''));
        if ($name2 === '' && $this->relationLoaded('instrukturDua') && $this->instrukturDua !== null) {
            $name2 = (string) ($this->instrukturDua->nama_lengkap ?? '');
        } elseif ($name2 === '' && array_key_exists('id_instruktur_2', $this->attributes) && $this->attributes['id_instruktur_2']) {
            $name2 = (string) ($this->instrukturDua?->nama_lengkap ?? '');
        }
        if ($name2 !== '') {
            $names[] = $name2;
        }

        return array_values(array_unique(array_filter($names, fn (string $v): bool => trim($v) !== '')));
    }

    /* ------------------------------------------------------------------
     | Relasi
     * ------------------------------------------------------------------ */

    public function pelatihan(): BelongsTo
    {
        return $this->belongsTo(Pelatihan::class, 'id_pelatihan', 'id_pelatihan');
    }

    public function unitKompetensi(): BelongsTo
    {
        return $this->belongsTo(UnitKompetensi::class, 'id_uk', 'id_uk');
    }

    public function instruktur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_instruktur', 'id_user');
    }

    public function instrukturDua(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_instruktur_2', 'id_user');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class, 'id_kurikulum', 'id_kurikulum');
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_kurikulum', 'id_kurikulum');
    }
}
