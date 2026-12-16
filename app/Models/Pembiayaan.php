<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembiayaan extends Model
{
    use HasFactory;

    protected $table = 'pembiayaan';

    protected $primaryKey = 'id_pembiayaan';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_pelatihan',
        'id_uk',
        'uraian',
        'kategori',
        'jumlah',
        'satuan',
        'harga_satuan',
        'total_biaya',
        'sumber_dana',
        'status',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'harga_satuan' => 'decimal:2',
            'total_biaya' => 'decimal:2',
        ];
    }

    public function pelatihan(): BelongsTo
    {
        return $this->belongsTo(Pelatihan::class, 'id_pelatihan', 'id_pelatihan');
    }

    public function unitKompetensi(): BelongsTo
    {
        return $this->belongsTo(UnitKompetensi::class, 'id_uk', 'id_uk');
    }
}
