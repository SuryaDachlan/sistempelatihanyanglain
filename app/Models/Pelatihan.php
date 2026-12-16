<?php

namespace App\Models;

use App\Support\AccessResolver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class Pelatihan extends Model
{
    use HasFactory;

    protected $table = 'pelatihan';

    protected $primaryKey = 'id_pelatihan';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'nama_pelatihan',
        'kualifikasi_jenjang',
        'tahap',
        'jenis_pendanaan',
        'tahun_anggaran',
        'id_kejuruan',
        'id_penanggung_jawab',
        'id_kepala_upt',
        'id_kasi_ps',
        'id_skkni',
        'kode_pelatihan',
        'deskripsi',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function getIdAttribute(): mixed
    {
        return $this->getKey();
    }

    public function getKejuruanIdAttribute(): ?int
    {
        return $this->attributes['id_kejuruan'] ?? null;
    }

    public function setKejuruanIdAttribute(?int $value): void
    {
        $this->attributes['id_kejuruan'] = $value;
    }

    public function getSkkniIdAttribute(): ?int
    {
        return $this->attributes['id_skkni'] ?? null;
    }

    public function setSkkniIdAttribute(?int $value): void
    {
        $this->attributes['id_skkni'] = $value;
    }

    public function getPenanggungJawabIdAttribute(): ?int
    {
        return $this->attributes['id_penanggung_jawab'] ?? null;
    }

    public function setPenanggungJawabIdAttribute(?int $value): void
    {
        $this->attributes['id_penanggung_jawab'] = $value;
    }

    public function kejuruan(): BelongsTo
    {
        return $this->belongsTo(Kejuruan::class, 'id_kejuruan', 'id_kejuruan');
    }

    public function skkni(): BelongsTo
    {
        return $this->belongsTo(Skkni::class, 'id_skkni', 'id_skkni');
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_penanggung_jawab', 'id_user');
    }

    public function kepalaUpt(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_kepala_upt', 'id_user');
    }

    public function kasiPs(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_kasi_ps', 'id_user');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    public function kurikulums(): HasMany
    {
        return $this->hasMany(Kurikulum::class, 'id_pelatihan', 'id_pelatihan');
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class, 'id_pelatihan', 'id_pelatihan');
    }

    public function barangs(): HasMany
    {
        return $this->hasMany(BarangPelatihan::class, 'id_pelatihan', 'id_pelatihan');
    }

    public function siswas(): HasMany
    {
        return $this->hasMany(Siswa::class, 'id_pelatihan', 'id_pelatihan');
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_pelatihan', 'id_pelatihan');
    }

    public function penugasans(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'pelatihan_id', 'id_pelatihan');
    }

    public function pembiayaans(): HasMany
    {
        return $this->hasMany(Pembiayaan::class, 'id_pelatihan', 'id_pelatihan');
    }

    /**
     * Daftar instruktur pelatihan diambil dari instruktur pengajar pada
     * jadwal pelatihan (tanpa duplikat).
     *
     * @return Collection<int, User>
     */
    public function instrukturList(): Collection
    {
        return $this->jadwals
            ->sortBy('id_jadwal')
            ->pluck('instruktur')
            ->filter()
            ->unique('id_user')
            ->values();
    }

    public function instrukturPosition(User $user): ?int
    {
        $index = $this->instrukturList()->search(
            fn (User $instruktur): bool => $instruktur->id_user === $user->id_user
        );

        return $index === false ? null : ((int) $index + 1);
    }

    public function isInstrukturSatu(User $user): bool
    {
        return $this->instrukturPosition($user) === 1;
    }

    public function isInstrukturDua(User $user): bool
    {
        $position = $this->instrukturPosition($user);

        return $position !== null && $position >= 2;
    }

    public function hasActiveTimAssignment(User $user): bool
    {
        $activeAssignment = app(AccessResolver::class)->activeAssignment($user);

        return $activeAssignment !== null
            && $activeAssignment->sub_role === 'tim'
            && (int) $activeAssignment->pelatihan_id === (int) $this->getKey();
    }

    public function canGradeBy(User $user): bool
    {
        if ($this->hasActiveTimAssignment($user)) {
            return Gate::forUser($user)->allows('grade-siswa', $this);
        }

        if (! $user->canGradeStudents() || $user->isManajemen()) {
            return false;
        }

        return $this->isInstrukturSatu($user);
    }

    /**
     * Apakah user berwenang mengelola modul pelatihan ini (kurikulum,
     * jadwal, penggunaan bahan, dan pembiayaan).
     */
    public function isManagedBy(User $user): bool
    {
        if ($this->id_penanggung_jawab === $user->id_user) {
            return true;
        }

        if ($this->kejuruan && $this->kejuruan->id_ketua_kejuruan === $user->id_user) {
            return true;
        }

        if ($this->jadwals()->where('id_instruktur', $user->id_user)->exists()) {
            return true;
        }

        // Instruktur yang ditetapkan pada kurikulum pelatihan ini (Instruktur 1/2)
        // juga dianggap pengelola konteks pelatihan tersebut.
        return $this->kurikulums()
            ->where(function ($q) use ($user) {
                $q->where('id_instruktur', $user->id_user)
                    ->orWhere('id_instruktur_2', $user->id_user);
            })
            ->exists();
    }
}
