<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Siswa extends Model
{
    use HasFactory;

    protected $table = 'siswa';

    protected $primaryKey = 'id_siswa';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_pelatihan',
        'nomor_induk',
        'nama',
        'email',
        'telepon',
        'instansi_asal',
        // nama lama (kompatibilitas)
        'pelatihan_id',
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

    public function setPelatihanIdAttribute(?int $value): void
    {
        $this->attributes['id_pelatihan'] = $value;
    }

    /* ------------------------------------------------------------------
     | Relasi
     * ------------------------------------------------------------------ */

    public function pelatihan(): BelongsTo
    {
        return $this->belongsTo(Pelatihan::class, 'id_pelatihan', 'id_pelatihan');
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_siswa', 'id_siswa');
    }
}
