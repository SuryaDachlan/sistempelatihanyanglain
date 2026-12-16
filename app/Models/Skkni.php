<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Skkni extends Model
{
    use HasFactory;

    protected $table = 'skkni';

    protected $primaryKey = 'id_skkni';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'nomor_skkni',
        'tahun',
        'tentang',
        'masih_berlaku',
        'id_kejuruan',
        'deskripsi',
        'status',
        'created_by',
        'approved_by',
    ];

    public function getIdAttribute(): mixed
    {
        return $this->getKey();
    }

    public function getJudulAttribute(): ?string
    {
        return $this->attributes['tentang'] ?? null;
    }

    public function setJudulAttribute(?string$value): void
    {
        $this->attributes['tentang'] = $value;
    }

    public function getKejuruanIdAttribute(): ?int
    {
        return $this->attributes['id_kejuruan'] ?? null;
    }

    public function setKejuruanIdAttribute(?int $value): void
    {
        $this->attributes['id_kejuruan'] = $value;
    }

    public function kejuruan(): BelongsTo
    {
        return $this->belongsTo(Kejuruan::class, 'id_kejuruan', 'id_kejuruan');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'id_user');
    }

    public function unitKompetensis(): HasMany
    {
        return $this->hasMany(UnitKompetensi::class, 'id_skkni', 'id_skkni');
    }

    public function pelatihans(): HasMany
    {
        return $this->hasMany(Pelatihan::class, 'id_skkni', 'id_skkni');
    }
}
