<?php

namespace App\Models;

use App\Support\AccessResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Skema referensi: users(id_user, nama_lengkap, username, password, role, status_aktif).
     */
    protected $table = 'users';

    /**
     * Role utama yang ditampilkan pada filter Kelola User.
     * Ketua Kejuruan, Penanggung Jawab, dan Tim adalah sub role dari Instruktur.
     */
    public const ROLES_UTAMA = ['Super Admin', 'Instruktur', 'Manajemen'];

    /**
     * Nilai role di database yang masuk ke tiap opsi filter role utama.
     */
    public const FILTER_ROLE_UTAMA = [
        'Super Admin' => ['Super Admin'],
        'Instruktur' => ['Instruktur', 'Ketua Kejuruan', 'Penanggung Jawab'],
        'Manajemen' => ['Manajemen'],
    ];

    protected $primaryKey = 'id_user';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'nama_lengkap',
        'username',
        'email',
        'password',
        'role', // Hanya Super Admin, Instruktur, dan Manajemen untuk akun baru.
        'kejuruan_id',
        'nip',
        'telepon',
        'status_aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Role utama dan sub role ikut dikirim ke payload edit modal.
     * Sub role berasal dari penugasan, bukan dari kolom role.
     */
    protected $appends = ['role_utama', 'sub_role_label'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status_aktif' => 'boolean',
        ];
    }

    /* ------------------------------------------------------------------
     | Accessor kompatibilitas (nama kolom lama -> kolom referensi)
     * ------------------------------------------------------------------ */

    public function getIdAttribute(): mixed
    {
        return $this->getKey();
    }

    public function getNameAttribute(): ?string
    {
        return $this->attributes['nama_lengkap'] ?? null;
    }

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['nama_lengkap'] = $value;
    }

    public function getIsActiveAttribute(): bool
    {
        return (bool) ($this->attributes['status_aktif'] ?? false);
    }

    public function setIsActiveAttribute(?bool $value): void
    {
        $this->attributes['status_aktif'] = (bool) $value;
    }

    /* ------------------------------------------------------------------
     | Relasi
     * ------------------------------------------------------------------ */

    public function kejuruan(): BelongsTo
    {
        return $this->belongsTo(Kejuruan::class, 'kejuruan_id', 'id_kejuruan');
    }

    public function skknis(): HasMany
    {
        return $this->hasMany(Skkni::class, 'created_by', 'id_user');
    }

    public function pelatihansCreated(): HasMany
    {
        return $this->hasMany(Pelatihan::class, 'created_by', 'id_user');
    }

    public function pelatihansPenanggungJawab(): HasMany
    {
        return $this->hasMany(Pelatihan::class, 'id_penanggung_jawab', 'id_user');
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_instruktur', 'id_user');
    }

    public function penugasans(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'user_id', 'id_user');
    }

    public function penugasansAktif(): HasMany
    {
        return $this->penugasans()->where('status', Penugasan::STATUS_AKTIF);
    }

    /* ------------------------------------------------------------------
     | Query scope pilihan pengguna
     * ------------------------------------------------------------------ */

    /**
     * Akun yang boleh muncul pada pilihan pengguna/penugasan.
     * Akun nonaktif dianggap mati dan Super Admin tidak memiliki role tambahan.
     */
    public function scopeDapatDipilih(Builder $query): Builder
    {
        return $query
            ->where('status_aktif', true)
            ->where('role', '!=', 'Super Admin');
    }

    /* ------------------------------------------------------------------
     | Role helpers
     * ------------------------------------------------------------------ */

    public function isSuperAdmin(): bool
    {
        return $this->role === 'Super Admin';
    }

    public function isManajemen(): bool
    {
        return $this->role === 'Manajemen';
    }

    /**
     * "Instruktur" pada UI lama mencakup seluruh staf teknis:
     * Instruktur, Ketua Kejuruan, dan Penanggung Jawab.
     */
    public function isInstruktur(): bool
    {
        return in_array($this->role, ['Instruktur', 'Ketua Kejuruan', 'Penanggung Jawab'], true);
    }

    /**
     * Peran efektif user dalam istilah mode UI lama.
     */
    public function getActiveModeAttribute(): string
    {
        // Mode sub role aktif menggantikan mode role utama untuk tampilan lama.
        $subRole = app(AccessResolver::class)->activeSubRole($this);

        if ($subRole !== null) {
            return $subRole;
        }

        return match ($this->role) {
            'Super Admin' => 'superadmin',
            'Manajemen' => 'manajemen',
            'Ketua Kejuruan' => 'ketua_kejuruan',
            'Penanggung Jawab' => 'penanggung_jawab',
            default => 'instruktur',
        };
    }

    public function getRoleLabelAttribute(): string
    {
        // Label tampilan memakai role utama. Sub role (Ketua Kejuruan,
        // Penanggung Jawab, Tim) hanya muncul lewat penugasan aktif.
        return $this->role_utama;
    }

    /**
     * Role utama versi tampilan. Sub role tetap dianggap bagian dari Instruktur.
     */
    public function getRoleUtamaAttribute(): string
    {
        return match ($this->role) {
            'Super Admin', 'Manajemen' => $this->role,
            default => 'Instruktur',
        };
    }

    /**
     * Sub role tampilan diambil dari penugasan aktif yang diberikan kepada user.
     * Mengubah role utama tidak boleh menghapus atau mengubah penugasan ini.
     */
    public function getSubRoleLabelAttribute(): ?string
    {
        if (! $this->status_aktif || $this->isSuperAdmin()) {
            return null;
        }

        $labels = $this->penugasansAktif
            ->map(fn (Penugasan $penugasan): string => $penugasan->label())
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $labels === [] ? null : implode(', ', $labels);
    }

    public function canEditSkkni(): bool
    {
        return app(AccessResolver::class)->allows($this, 'manage-skkni');
    }

    public function canCreatePelatihan(): bool
    {
        return app(AccessResolver::class)->allows($this, 'create-pelatihan');
    }

    /**
     * Identitas pelatihan hanya dapat diperbarui oleh pengelola pelatihan
     * (Ketua Kejuruan melalui penugasan). Super Admin tidak berwenang.
     * Penunjukan PJ tetap menjadi wewenang Ketua Kejuruan.
     */
    public function canEditPelatihanIdentitas(): bool
    {
        return app(AccessResolver::class)->allows($this, 'edit-identitas-pelatihan');
    }

    public function canGradeStudents(): bool
    {
        return app(AccessResolver::class)->allows($this, 'grade-siswa');
    }
}
