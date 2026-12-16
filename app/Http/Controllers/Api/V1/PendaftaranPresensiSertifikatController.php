<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Presensi;
use App\Models\Sertifikat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PendaftaranPresensiSertifikatController extends Controller
{
    // ==================== PENDAFTARAN ====================

    public function publicStorePendaftaran(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_kejuruan' => ['required', 'integer', 'exists:kejuruan,id_kejuruan'],
            'id_pelatihan' => ['nullable', 'integer', 'exists:pelatihan,id_pelatihan'],
            'nama' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'string', 'max:32'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date'],
            'jenis_kelamin' => ['required', 'in:Laki-laki,Perempuan'],
            'alamat' => ['required', 'string'],
            'email' => ['nullable', 'email', 'max:255'],
            'telepon' => ['required', 'string', 'max:50'],
            'pendidikan_terakhir' => ['required', 'string', 'max:50'],
            'instansi_asal' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string'],
            'foto_selfie' => ['required', 'image', 'max:4096'],
        ]);

        $selfiePath = $request->file('foto_selfie')->store('selfies', 'public');

        $pelatihanId = $validated['id_pelatihan'] ?? DB::table('pelatihan')
            ->where('id_kejuruan', $validated['id_kejuruan'])
            ->orderByDesc('id_pelatihan')
            ->value('id_pelatihan');

        $item = Pendaftaran::query()->create([
            'user_id' => $request->user()?->id_user,
            'id_kejuruan' => $validated['id_kejuruan'],
            'id_pelatihan' => $pelatihanId,
            'nama' => $validated['nama'],
            'nik' => $validated['nik'],
            'tempat_lahir' => $validated['tempat_lahir'],
            'tanggal_lahir' => $validated['tanggal_lahir'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'alamat' => $validated['alamat'],
            'email' => $validated['email'] ?? null,
            'telepon' => $validated['telepon'],
            'pendidikan_terakhir' => $validated['pendidikan_terakhir'],
            'instansi_asal' => $validated['instansi_asal'] ?? null,
            'catatan' => $validated['catatan'] ?? null,
            'foto_selfie' => '/storage/'.$selfiePath,
            'status' => 'menunggu',
        ]);

        return response()->json([
            'message' => 'Pendaftaran kejuruan berhasil dikirim dan menunggu verifikasi.',
            'data' => $item,
        ], 201);
    }

    public function publicMyPendaftaran(Request $request): JsonResponse
    {
        $items = DB::table('pendaftaran as pd')
            ->leftJoin('kejuruan as k', 'pd.id_kejuruan', '=', 'k.id_kejuruan')
            ->leftJoin('pelatihan as p', 'pd.id_pelatihan', '=', 'p.id_pelatihan')
            ->where('pd.user_id', $request->user()->id_user)
            ->select('pd.*', 'k.nama_kejuruan', 'p.nama_pelatihan')
            ->orderByDesc('pd.id')
            ->get();

        return response()->json(['data' => $items]);
    }

    public function indexPendaftaran(Request $request): JsonResponse
    {
        $query = DB::table('pendaftaran as pd')
            ->leftJoin('kejuruan as k', 'pd.id_kejuruan', '=', 'k.id_kejuruan')
            ->leftJoin('pelatihan as p', 'pd.id_pelatihan', '=', 'p.id_pelatihan')
            ->select('pd.*', 'k.nama_kejuruan', 'p.nama_pelatihan', 'p.kode_pelatihan')
            ->orderByDesc('pd.id');

        if ($status = $request->query('status')) {
            $query->where('pd.status', $status);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function updatePendaftaranStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:menunggu,diterima,ditolak'],
            'catatan' => ['nullable', 'string'],
        ]);

        $pendaftaran = Pendaftaran::query()->find($id);
        if (! $pendaftaran) {
            return response()->json(['message' => 'Data pendaftaran tidak ditemukan.'], 404);
        }

        $pendaftaran->status = $validated['status'];
        if (array_key_exists('catatan', $validated)) {
            $pendaftaran->catatan = $validated['catatan'];
        }
        $pendaftaran->save();

        if ($validated['status'] === 'diterima' && $pendaftaran->id_pelatihan) {
            $exists = DB::table('siswa')
                ->where('id_pelatihan', $pendaftaran->id_pelatihan)
                ->where('nama', $pendaftaran->nama)
                ->exists();

            if (! $exists) {
                DB::table('siswa')->insert([
                    'id_pelatihan' => $pendaftaran->id_pelatihan,
                    'nomor_induk' => 'REG-'.str_pad((string) $pendaftaran->id, 4, '0', STR_PAD_LEFT),
                    'nama' => $pendaftaran->nama,
                    'email' => $pendaftaran->email,
                    'telepon' => $pendaftaran->telepon,
                    'instansi_asal' => $pendaftaran->instansi_asal,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return response()->json([
            'message' => 'Status pendaftaran diperbarui.',
            'data' => $pendaftaran,
        ]);
    }

    // ==================== PRESENSI ====================

    public function indexPresensi(Request $request, int $pelatihanId): JsonResponse
    {
        $query = DB::table('presensi as pr')
            ->leftJoin('siswa as s', 'pr.id_siswa', '=', 's.id_siswa')
            ->leftJoin('jadwal_pelatihan as j', 'pr.id_jadwal', '=', 'j.id_jadwal')
            ->where('pr.id_pelatihan', $pelatihanId)
            ->select(
                'pr.*',
                's.nama as nama_siswa',
                's.nomor_induk',
                'j.tanggal',
                'j.jp_mulai',
                'j.jp_selesai',
                'j.topik'
            )
            ->orderByDesc('pr.id');

        if ($jadwalId = $request->query('id_jadwal')) {
            $query->where('pr.id_jadwal', $jadwalId);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function storePresensi(Request $request, int $pelatihanId): JsonResponse
    {
        $validated = $request->validate([
            'id_jadwal' => ['required', 'integer', 'exists:jadwal_pelatihan,id_jadwal'],
            'id_siswa' => ['required', 'integer', 'exists:siswa,id_siswa'],
            'status' => ['required', 'in:Hadir,Izin,Sakit,Alpha'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $record = Presensi::query()->updateOrCreate(
            [
                'id_jadwal' => $validated['id_jadwal'],
                'id_siswa' => $validated['id_siswa'],
            ],
            [
                'id_pelatihan' => $pelatihanId,
                'status' => $validated['status'],
                'keterangan' => $validated['keterangan'] ?? null,
                'dicatat_oleh' => $request->user()?->id_user,
            ]
        );

        return response()->json([
            'message' => 'Presensi berhasil dicatat.',
            'data' => $record,
        ], 201);
    }

    // ==================== SERTIFIKAT ====================

    public function indexSertifikat(int $pelatihanId): JsonResponse
    {
        $items = DB::table('sertifikat as sr')
            ->leftJoin('siswa as s', 'sr.id_siswa', '=', 's.id_siswa')
            ->where('sr.id_pelatihan', $pelatihanId)
            ->select('sr.*', 's.nama as nama_siswa', 's.nomor_induk')
            ->orderByDesc('sr.id')
            ->get();

        return response()->json(['data' => $items]);
    }

    public function storeSertifikat(Request $request, int $pelatihanId): JsonResponse
    {
        $validated = $request->validate([
            'id_siswa' => ['required', 'integer', 'exists:siswa,id_siswa'],
            'tanggal_terbit' => ['nullable', 'date'],
        ]);

        $existing = Sertifikat::query()
            ->where('id_pelatihan', $pelatihanId)
            ->where('id_siswa', $validated['id_siswa'])
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Sertifikat siswa ini sudah diterbitkan.',
                'data' => $existing,
            ], 200);
        }

        $nomor = sprintf(
            'SIMPEL/%s/%03d/%04d',
            date('Y'),
            $pelatihanId,
            $validated['id_siswa']
        );

        $sertifikat = Sertifikat::query()->create([
            'id_pelatihan' => $pelatihanId,
            'id_siswa' => $validated['id_siswa'],
            'nomor_sertifikat' => $nomor,
            'tanggal_terbit' => $validated['tanggal_terbit'] ?? now()->toDateString(),
            'status' => 'terbit',
        ]);

        return response()->json([
            'message' => 'Sertifikat berhasil diterbitkan.',
            'data' => $sertifikat,
        ], 201);
    }

    public function revokeSertifikat(int $id): JsonResponse
    {
        $sertifikat = Sertifikat::query()->find($id);
        if (! $sertifikat) {
            return response()->json(['message' => 'Sertifikat tidak ditemukan.'], 404);
        }

        $sertifikat->status = 'dicabut';
        $sertifikat->save();

        return response()->json([
            'message' => 'Sertifikat dicabut.',
            'data' => $sertifikat,
        ]);
    }

    public function publicVerifySertifikat(string $nomor): JsonResponse
    {
        $item = DB::table('sertifikat as sr')
            ->leftJoin('siswa as s', 'sr.id_siswa', '=', 's.id_siswa')
            ->leftJoin('pelatihan as p', 'sr.id_pelatihan', '=', 'p.id_pelatihan')
            ->leftJoin('kejuruan as k', 'p.id_kejuruan', '=', 'k.id_kejuruan')
            ->where('sr.nomor_sertifikat', $nomor)
            ->select(
                'sr.nomor_sertifikat',
                'sr.tanggal_terbit',
                'sr.status',
                's.nama as nama_siswa',
                's.nomor_induk',
                'p.nama_pelatihan',
                'p.kode_pelatihan',
                'k.nama_kejuruan'
            )
            ->first();

        if (! $item) {
            return response()->json(['message' => 'Nomor sertifikat tidak ditemukan.'], 404);
        }

        return response()->json(['data' => $item]);
    }
}
