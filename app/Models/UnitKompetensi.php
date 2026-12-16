<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitKompetensi extends Model
{
    use HasFactory;

    protected $table = 'unit_kompetensi';

    protected $primaryKey = 'id_uk';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_skkni',
        'nama_uk',
        'jenis_kompetensi',
        'kode_unit',
        'jenis_standar',
        'deskripsi',
    ];

    public function getIdAttribute(): mixed
    {
        return $this->getKey();
    }

    public function getJudulUnitAttribute(): ?string
    {
        return $this->attributes['nama_uk'] ?? null;
    }

    public function setJudulUnitAttribute(?string$value): void
    {
        $this->attributes['nama_uk'] = $value;
    }

    public function getSkkniIdAttribute(): ?int
    {
        return $this->attributes['id_skkni'] ?? null;
    }

    public function setSkkniIdAttribute(?int $value): void
    {
        $this->attributes['id_skkni'] = $value;
    }

    public function skkni(): BelongsTo
    {
        return $this->belongsTo(Skkni::class, 'id_skkni', 'id_skkni');
    }

    public function elemenKompetensis(): HasMany
    {
        return $this->hasMany(ElemenKompetensi::class, 'id_uk', 'id_uk')
            ->orderBy('urutan')
            ->orderBy('id_elemen');
    }

    public function kurikulums(): HasMany
    {
        return $this->hasMany(Kurikulum::class, 'id_uk', 'id_uk');
    }
}
