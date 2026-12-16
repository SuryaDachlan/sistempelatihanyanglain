<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kejuruan extends Model
{
    use HasFactory;

    protected $table = 'kejuruan';

    protected $primaryKey = 'id_kejuruan';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'nama_kejuruan',
        'id_ketua_kejuruan',
        'kode_kejuruan',
        'deskripsi',
    ];

    public function getIdAttribute(): mixed
    {
        return $this->getKey();
    }

    public function getKetuaIdAttribute(): ?int
    {
        return $this->attributes['id_ketua_kejuruan'] ?? null;
    }

    public function setKetuaIdAttribute(?int$value): void
    {
        $this->attributes['id_ketua_kejuruan'] = $value;
    }

    public function ketua(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_ketua_kejuruan', 'id_user');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'kejuruan_id', 'id_kejuruan');
    }

    public function skknis(): HasMany
    {
        return $this->hasMany(Skkni::class, 'id_kejuruan', 'id_kejuruan');
    }

    public function pelatihans(): HasMany
    {
        return $this->hasMany(Pelatihan::class, 'id_kejuruan', 'id_kejuruan');
    }
}
