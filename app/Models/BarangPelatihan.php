<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangPelatihan extends Model
{
    use HasFactory;

    protected $table = 'penggunaan_bahan';

    protected $primaryKey = 'id_bahan';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_pelatihan',
        'id_uk',
        'id_kurikulum',
        'nama_bahan_baku',
        'jumlah_pakai',
        'kategori',
        'satuan',
        'spesifikasi',
        'status',
        'keterangan',
        'pelatihan_id',
        'nama_barang',
        'jumlah',
    ];

    protected function casts(): array
    {
        return [
            'id_kurikulum' => 'integer',
            'jumlah_pakai' => 'integer',
        ];
    }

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

    public function getNamaBarangAttribute(): ?string
    {
        return $this->attributes['nama_bahan_baku'] ?? null;
    }

    public function setNamaBarangAttribute(?string $value): void
    {
        $this->attributes['nama_bahan_baku'] = $value;
    }

    public function getJumlahAttribute(): ?int
    {
        return $this->attributes['jumlah_pakai'] ?? null;
    }

    public function setJumlahAttribute(?int $value): void
    {
        $this->attributes['jumlah_pakai'] = $value;
    }

    public function pelatihan(): BelongsTo
    {
        return $this->belongsTo(Pelatihan::class, 'id_pelatihan', 'id_pelatihan');
    }

    public function unitKompetensi(): BelongsTo
    {
        return $this->belongsTo(UnitKompetensi::class, 'id_uk', 'id_uk');
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum', 'id_kurikulum');
    }
}
