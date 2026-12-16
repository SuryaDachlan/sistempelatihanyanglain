<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\V1\Concerns\ApiResponds;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicController extends Controller
{
    use ApiResponds;
    public function summary(): JsonResponse
    {
        return $this->api([
            'total_kejuruan' => DB::table('kejuruan')->count(),
            'total_skkni' => DB::table('skkni')->count(),
            'total_pelatihan' => DB::table('pelatihan')->count(),
            'pelatihan_berjalan' => DB::table('pelatihan')->where('status', 'Berjalan')->count(),
            'pelatihan_selesai' => DB::table('pelatihan')->where('status', 'Selesai')->count(),
            'total_siswa' => DB::table('siswa')->count(),
            'total_kurikulum' => DB::table('kurikulum')->count(),
            'total_instruktur' => DB::table('users')->where('role', 'Instruktur')->where('status_aktif', true)->count(),
        ]);
    }

    public function instrukturs(): JsonResponse
    {
        $items = DB::table('users as u')
            ->leftJoin('kejuruan as k', 'u.kejuruan_id', '=', 'k.id_kejuruan')
            ->where('u.role', 'Instruktur')
            ->where('u.status_aktif', true)
            ->select('u.id_user', 'u.nama_lengkap', 'k.nama_kejuruan', 'k.kode_kejuruan')
            ->orderBy('u.nama_lengkap')
            ->get();

        return $this->api(['data' => $items]);
    }

    public function pendaftaranStatus(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return $this->api(['data' => []]);
        }

        $items = DB::table('pendaftaran as pd')
            ->leftJoin('pelatihan as p', 'pd.id_pelatihan', '=', 'p.id_pelatihan')
            ->where(function ($query) use ($q) {
                $query->where('pd.nama', 'like', "%{$q}%")
                    ->orWhere('pd.telepon', 'like', "%{$q}%");
            })
            ->select('pd.id', 'pd.nama', 'pd.instansi_asal', 'pd.status', 'pd.created_at', 'p.nama_pelatihan', 'p.kode_pelatihan')
            ->orderByDesc('pd.id')
            ->limit(20)
            ->get();

        return $this->api(['data' => $items]);
    }

    public function kejuruans(): JsonResponse
    {
        $items = DB::table('kejuruan as k')
            ->leftJoin('users as u', 'k.id_ketua_kejuruan', '=', 'u.id_user')
            ->select(
                'k.id_kejuruan',
                'k.kode_kejuruan',
                'k.nama_kejuruan',
                'k.deskripsi',
                'u.nama_lengkap as ketua_kejuruan'
            )
            ->orderBy('k.nama_kejuruan')
            ->get()
            ->map(function ($row) {
                $row->pelatihan_count = DB::table('pelatihan')->where('id_kejuruan', $row->id_kejuruan)->count();
                $row->skkni_count = DB::table('skkni')->where('id_kejuruan', $row->id_kejuruan)->count();

                return $row;
            });

        return $this->api(['data' => $items]);
    }

    public function skknis(Request $request): JsonResponse
    {
        $query = DB::table('skkni as s')
            ->leftJoin('kejuruan as k', 's.id_kejuruan', '=', 'k.id_kejuruan')
            ->select(
                's.id_skkni',
                's.nomor_skkni',
                's.tahun',
                's.tentang',
                's.deskripsi',
                's.status',
                's.id_kejuruan',
                'k.nama_kejuruan',
                'k.kode_kejuruan'
            );

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('s.nomor_skkni', 'like', "%{$search}%")
                    ->orWhere('s.tentang', 'like', "%{$search}%")
                    ->orWhere('k.nama_kejuruan', 'like', "%{$search}%");
            });
        }

        if ($kejuruanId = $request->query('kejuruan_id')) {
            $query->where('s.id_kejuruan', $kejuruanId);
        }

        $items = $query->orderByDesc('s.tahun')->orderByDesc('s.id_skkni')->get()->map(function ($row) {
            $row->units = DB::table('unit_kompetensi')
                ->where('id_skkni', $row->id_skkni)
                ->select('id_uk', 'kode_unit', 'nama_uk', 'jenis_kompetensi')
                ->orderBy('kode_unit')
                ->get();
            $row->unit_count = $row->units->count();
            $row->pelatihan_count = DB::table('pelatihan')->where('id_skkni', $row->id_skkni)->count();

            return $row;
        });

        return $this->api(['data' => $items]);
    }

    public function skkniDetail(int $id): JsonResponse
    {
        $skkni = DB::table('skkni as s')
            ->leftJoin('kejuruan as k', 's.id_kejuruan', '=', 'k.id_kejuruan')
            ->where('s.id_skkni', $id)
            ->select(
                's.id_skkni',
                's.nomor_skkni',
                's.tahun',
                's.tentang',
                's.deskripsi',
                's.status',
                's.id_kejuruan',
                'k.nama_kejuruan',
                'k.kode_kejuruan'
            )
            ->first();

        if (! $skkni) {
            return $this->api(['message' => 'SKKNI tidak ditemukan.'], 404);
        }

        $units = DB::table('unit_kompetensi')
            ->where('id_skkni', $id)
            ->orderBy('kode_unit')
            ->get()
            ->map(function ($unit) {
                $elemens = DB::table('elemen_kompetensi')
                    ->where('id_uk', $unit->id_uk)
                    ->orderBy('urutan')
                    ->orderBy('id_elemen')
                    ->get()
                    ->map(function ($elemen) {
                        $elemen->kriteria_kerjas = DB::table('kriteria_kerja')
                            ->where('id_elemen', $elemen->id_elemen)
                            ->orderBy('urutan')
                            ->orderBy('id_kriteria')
                            ->get();

                        return $elemen;
                    });

                $unit->elemen_kompetensis = $elemens;
                $unit->elemen_count = $elemens->count();
                $unit->kriteria_count = $elemens->sum(fn ($e) => $e->kriteria_kerjas->count());

                return $unit;
            });

        $pelatihans = DB::table('pelatihan')
            ->where('id_skkni', $id)
            ->select('id_pelatihan', 'kode_pelatihan', 'nama_pelatihan', 'status')
            ->orderByDesc('id_pelatihan')
            ->get();

        $skkni->units = $units;
        $skkni->pelatihans = $pelatihans;

        return $this->api(['data' => $skkni]);
    }

    public function pelatihans(Request $request): JsonResponse
    {
        $query = DB::table('pelatihan as p')
            ->leftJoin('kejuruan as k', 'p.id_kejuruan', '=', 'k.id_kejuruan')
            ->leftJoin('skkni as s', 'p.id_skkni', '=', 's.id_skkni')
            ->leftJoin('users as pj', 'p.id_penanggung_jawab', '=', 'pj.id_user')
            ->select(
                'p.id_pelatihan',
                'p.kode_pelatihan',
                'p.nama_pelatihan',
                'p.kualifikasi_jenjang',
                'p.tahap',
                'p.jenis_pendanaan',
                'p.tahun_anggaran',
                'p.deskripsi',
                'p.status',
                'p.tanggal_mulai',
                'p.tanggal_selesai',
                'k.id_kejuruan',
                'k.nama_kejuruan',
                'k.kode_kejuruan',
                's.nomor_skkni',
                's.tentang as judul_skkni',
                'pj.nama_lengkap as penanggung_jawab'
            );

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('p.nama_pelatihan', 'like', "%{$search}%")
                    ->orWhere('p.kode_pelatihan', 'like', "%{$search}%")
                    ->orWhere('k.nama_kejuruan', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('p.status', $status);
        }

        if ($kejuruanId = $request->query('kejuruan_id')) {
            $query->where('p.id_kejuruan', $kejuruanId);
        }

        $items = $query->orderByDesc('p.id_pelatihan')->get()->map(function ($row) {
            $row->siswa_count = DB::table('siswa')->where('id_pelatihan', $row->id_pelatihan)->count();
            $row->kurikulum_count = DB::table('kurikulum')->where('id_pelatihan', $row->id_pelatihan)->count();
            $row->jadwal_count = DB::table('jadwal_pelatihan')->where('id_pelatihan', $row->id_pelatihan)->count();

            return $row;
        });

        return $this->api(['data' => $items]);
    }

    public function pelatihanDetail(int $id): JsonResponse
    {
        $pelatihan = DB::table('pelatihan as p')
            ->leftJoin('kejuruan as k', 'p.id_kejuruan', '=', 'k.id_kejuruan')
            ->leftJoin('skkni as s', 'p.id_skkni', '=', 's.id_skkni')
            ->leftJoin('users as pj', 'p.id_penanggung_jawab', '=', 'pj.id_user')
            ->where('p.id_pelatihan', $id)
            ->select(
                'p.*',
                'k.nama_kejuruan',
                'k.kode_kejuruan',
                's.nomor_skkni',
                's.tentang as judul_skkni',
                'pj.nama_lengkap as penanggung_jawab'
            )
            ->first();

        if (! $pelatihan) {
            return $this->api(['message' => 'Pelatihan tidak ditemukan.'], 404);
        }

        $kurikulum = DB::table('kurikulum as kur')
            ->leftJoin('unit_kompetensi as uk', 'kur.id_uk', '=', 'uk.id_uk')
            ->where('kur.id_pelatihan', $id)
            ->select(
                'kur.id_kurikulum',
                'kur.kelompok',
                'kur.kode_materi',
                'kur.nama_materi',
                'kur.teori_jam',
                'kur.praktek_jam',
                'kur.total_jam',
                'kur.nama_instruktur',
                'uk.kode_unit',
                'uk.nama_uk as judul_unit'
            )
            ->orderBy('kur.id_kurikulum')
            ->get();

        $jadwal = DB::table('jadwal_pelatihan as j')
            ->leftJoin('users as u', 'j.id_instruktur', '=', 'u.id_user')
            ->where('j.id_pelatihan', $id)
            ->select(
                'j.id_jadwal',
                'j.tanggal',
                'j.sesi_jp',
                'j.jp_mulai',
                'j.jp_selesai',
                'j.jumlah_jp',
                'j.waktu_mulai',
                'j.waktu_selesai',
                'j.ruangan',
                'j.topik',
                'j.metode',
                'u.nama_lengkap as instruktur'
            )
            ->orderBy('j.tanggal')
            ->orderBy('j.jp_mulai')
            ->get();

        $jumlahSiswa = DB::table('siswa')->where('id_pelatihan', $id)->count();

        return $this->api([
            'data' => [
                'pelatihan' => $pelatihan,
                'kurikulum' => $kurikulum,
                'jadwal' => $jadwal,
                'jumlah_siswa' => $jumlahSiswa,
            ],
        ]);
    }
}
