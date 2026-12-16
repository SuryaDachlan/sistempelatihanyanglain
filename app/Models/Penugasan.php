<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penugasan extends Model
{
    public const SESSION_KEY = 'active_assignment_id';

    public const SUB_ROLES = ['pj', 'ketua_kejuruan', 'tim'];

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    protected $table = 'penugasan';

    protected $fillable = [
        'user_id',
        'sub_role',
        'pelatihan_id',
        'kejuruan_id',
        'ditunjuk_oleh',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id_user');
    }

    public function pelatihan(): BelongsTo
    {
        return $this->belongsTo(Pelatihan::class, 'pelatihan_id', 'id_pelatihan');
    }

    public function kejuruan(): BelongsTo
    {
        return $this->belongsTo(Kejuruan::class, 'kejuruan_id', 'id_kejuruan');
    }

    public function penunjuk(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditunjuk_oleh', 'id_user');
    }

    /**
     * @param  Builder<Penugasan>  $query
     */
    public function scopeAktif(Builder $query): void
    {
        $query->where('status', self::STATUS_AKTIF);
    }

    /**
     * @param  Builder<Penugasan>  $query
     */
    public function scopeUntukUser(Builder $query, int $userId): void
    {
        $query->where('user_id', $userId);
    }

    public function label(): string
    {
        return (string) config('access.assignments.'.$this->sub_role.'.label', $this->sub_role);
    }

    public function contextLabel(): string
    {
        if ($this->relationLoaded('pelatihan') && $this->pelatihan !== null) {
            return $this->pelatihan->nama_pelatihan;
        }

        if ($this->relationLoaded('kejuruan') && $this->kejuruan !== null) {
            return $this->kejuruan->nama_kejuruan;
        }

        if ($this->pelatihan_id !== null) {
            return (string) ($this->pelatihan?->nama_pelatihan ?? 'Pelatihan #'.$this->pelatihan_id);
        }

        if ($this->kejuruan_id !== null) {
            return (string) ($this->kejuruan?->nama_kejuruan ?? 'Kejuruan #'.$this->kejuruan_id);
        }

        return 'Seluruh konteks';
    }
}
