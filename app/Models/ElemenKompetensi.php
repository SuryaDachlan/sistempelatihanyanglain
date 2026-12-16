<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ElemenKompetensi extends Model
{
    protected $table = 'elemen_kompetensi';

    protected $primaryKey = 'id_elemen';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'id_uk',
        'nama_elemen',
        'urutan',
    ];

    public function unitKompetensi(): BelongsTo
    {
        return $this->belongsTo(UnitKompetensi::class, 'id_uk', 'id_uk');
    }

    public function kriteriaKerjas(): HasMany
    {
        return $this->hasMany(KriteriaKerja::class, 'id_elemen', 'id_elemen')
            ->orderBy('urutan')
            ->orderBy('id_kriteria');
    }
}
