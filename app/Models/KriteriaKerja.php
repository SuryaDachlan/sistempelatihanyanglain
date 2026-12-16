<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KriteriaKerja extends Model
{
    protected $table = 'kriteria_kerja';

    protected $primaryKey = 'id_kriteria';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'id_elemen',
        'deskripsi',
        'urutan',
    ];

    public function elemenKompetensi(): BelongsTo
    {
        return $this->belongsTo(ElemenKompetensi::class, 'id_elemen', 'id_elemen');
    }
}
