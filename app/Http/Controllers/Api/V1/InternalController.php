<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Skkni;
use App\Models\UnitKompetensi;
use App\Models\User;
use App\Support\UnitKompetensiTemplateParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InternalController extends Controller
{
    private function resolveMode(Request $request): array
    {
        $user = $request->user();
        $assignments = AuthController::userAssignments($user->id_user);
        $assignmentHeader = $request->header('X-Active-Assignment');

        $activeAssignment = null;
        if (is_numeric($assignmentHeader) && $user->role !== 'Super Admin') {
            $activeAssignment = $assignments->firstWhere('id', (int) $assignmentHeader);
        }

        $activeKey = $activeAssignment ? $activeAssignment->sub_role : $user->role;

        $capabilitiesMap = [
            'Super Admin' => ['manage-users', 'manage-kejuruan', 'assign-kajur', 'manage-skkni'],
            'Instruktur' => ['grade-siswa', 'laporan-mengajar'],
            'Manajemen' => ['view-kejuruan', 'view-pelatihan'],
            'ketua_kejuruan' => ['create-pelatihan', 'update-status-pelatihan', 'assign-pj'],
            'pj' => ['edit-pelatihan-detail', 'set-kasi-kaupt', 'add-siswa', 'assign-tim'],
            'tim' => ['manage-kurikulum', 'add-siswa', 'set-jadwal', 'manage-bahan', 'assign-instruktur'],
        ];

        return [
            'mode_type' => $activeAssignment ? 'sub_role' : 'main',
            'active_role' => $activeKey,
            'active_assignment' => $activeAssignment,
            'available_assignments' => $assignments,
            'capabilities' => $capabilitiesMap[$activeKey] ?? [],
        ];
    }

    private function hasCapability(array $mode, string $capability): bool
    {
        return in_array($capability, $mode['capabilities'], true);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $mode = $this->resolveMode($request);

        $pelatihanByStatus = DB::table('pelatihan')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get();

        $recentPelatihans = DB::table('pelatihan as p')
            ->leftJoin('kejuruan as k', 'p.id_kejuruan', '=', 'k.id_kejuruan')
            ->leftJoin('users as pj', 'p.id_penanggung_jawab', '=', 'pj.id_user')
            ->select(
                'p.id_pelatihan',
                'p.kode_pelatihan',
                'p.nama_pelatihan',
                'p.status',
                'p.tanggal_mulai',
                'p.tanggal_selesai',
                'k.nama_kejuruan',
                'pj.nama_lengkap as penanggung_jawab'
            )
            ->orderByDesc('p.id_pelatihan')
            ->limit(6)
            ->get()
            ->map(function ($row) {
                $row->siswa_count = DB::table('siswa')->where('id_pelatihan', $row->id_pelatihan)->count();
                $row->kurikulum_count = DB::table('kurikulum')->where('id_pelatihan', $row->id_pelatihan)->count();

                return $row;
            });

        $recentPenugasan = DB::table('penugasan as pg')
            ->leftJoin('users as u', 'pg.user_id', '=', 'u.id_user')
            ->leftJoin('pelatihan as p', 'pg.pelatihan_id', '=', 'p.id_pelatihan')
            ->leftJoin('kejuruan as k', 'pg.kejuruan_id', '=', 'k.id_kejuruan')
            ->select('pg.id', 'pg.sub_role', 'pg.status', 'u.nama_lengkap as user_nama', 'p.nama_pelatihan', 'k.nama_kejuruan')
            ->orderByDesc('pg.id')
            ->limit(6)
            ->get();

        $recentAuditLogs = DB::table('audit_logs as al')
            ->leftJoin('users as u', 'al.user_id', '=', 'u.id_user')
            ->select('al.id', 'al.action', 'al.subject_type', 'al.subject_id', 'al.created_at', 'u.nama_lengkap as user_nama')
            ->orderByDesc('al.id')
            ->limit(6)
            ->get();

        return response()->json([
            'user' => $request->user(),
            'mode' => $mode,
            'stats' => [
                'users' => DB::table('users')->where('status_aktif', true)->count(),
                'kejuruans' => DB::table('kejuruan')->count(),
                'skknis' => DB::table('skkni')->count(),
                'unit_kompetensi' => DB::table('unit_kompetensi')->count(),
                'pelatihans' => DB::table('pelatihan')->count(),
                'kurikulum' => DB::table('kurikulum')->count(),
                'jadwal' => DB::table('jadwal_pelatihan')->count(),
                'penggunaan_bahan' => DB::table('penggunaan_bahan')->count(),
                'siswa' => DB::table('siswa')->count(),
                'penilaian' => DB::table('penilaian_kuk')->count(),
                'penugasan' => DB::table('penugasan')->where('status', 'aktif')->count(),
                'audit_logs' => DB::table('audit_logs')->count(),
            ],
            'pelatihan_by_status' => $pelatihanByStatus,
            'recent_pelatihans' => $recentPelatihans,
            'recent_penugasan' => $recentPenugasan,
            'recent_audit_logs' => $recentAuditLogs,
            'kejuruans' => $this->kejuruans()->getData()->data,
            'pelatihans' => $this->pelatihans()->getData()->data,
            'skknis' => $this->skknis()->getData()->data,
            'users_aktif' => User::query()->where('status_aktif', true)->orderBy('nama_lengkap')->get(),
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $statusFilter = $request->query('status', 'aktif');
        $search = $request->query('q', '');

        $query = User::query()->orderBy('id_user');

        if ($statusFilter === 'nonaktif') {
            $query->where('status_aktif', false);
        } else {
            $query->where('status_aktif', true);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return response()->json(['data' => $query->get()]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-users')) {
            return response()->json(['message' => 'Hanya Super Admin yang dapat menambah user.'], 403);
        }

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:100', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255'],
            'nip' => ['nullable', 'string', 'max:50'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:Super Admin,Instruktur,Manajemen'],
            'kejuruan_id' => ['nullable', 'integer', 'exists:kejuruan,id_kejuruan'],
            'status_aktif' => ['boolean'],
        ]);

        $username = $validated['username'] ?: $validated['nama_lengkap'];
        if (User::query()->where('username', $username)->exists()) {
            return response()->json(['message' => 'Username (Nama Lengkap) sudah digunakan.'], 422);
        }

        $created = User::query()->create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'username' => $username,
            'email' => $validated['email'] ?? null,
            'nip' => $validated['nip'] ?? null,
            'telepon' => $validated['telepon'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'kejuruan_id' => $validated['kejuruan_id'] ?? null,
            'status_aktif' => $validated['status_aktif'] ?? true,
        ]);

        return response()->json(['data' => $created, 'message' => 'User berhasil ditambahkan.'], 201);
    }

    public function updateUser(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-users')) {
            return response()->json(['message' => 'Hanya Super Admin yang dapat mengedit user.'], 403);
        }

        $target = User::query()->find($id);
        if (! $target) {
            return response()->json(['message' => 'User tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:100', "unique:users,username,{$id},id_user"],
            'email' => ['nullable', 'email', 'max:255'],
            'nip' => ['nullable', 'string', 'max:50'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'role' => ['required', 'in:Super Admin,Instruktur,Manajemen'],
            'kejuruan_id' => ['nullable', 'integer', 'exists:kejuruan,id_kejuruan'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $target->nama_lengkap = $validated['nama_lengkap'];
        $target->username = $validated['username'] ?: $validated['nama_lengkap'];
        $target->email = $validated['email'] ?? null;
        $target->nip = $validated['nip'] ?? null;
        $target->telepon = $validated['telepon'] ?? null;
        $target->role = $validated['role'];
        $target->kejuruan_id = $validated['kejuruan_id'] ?? null;
        if (! empty($validated['password'])) {
            $target->password = Hash::make($validated['password']);
        }
        $target->save();

        return response()->json(['data' => $target, 'message' => 'Data user berhasil diperbarui.']);
    }

    public function deactivateUser(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-users')) {
            return response()->json(['message' => 'Hanya Super Admin yang dapat menonaktifkan user.'], 403);
        }

        $target = User::query()->find($id);
        if (! $target) {
            return response()->json(['message' => 'User tidak ditemukan.'], 404);
        }

        if ($target->role === 'Super Admin') {
            return response()->json(['message' => 'Akun Super Admin tidak boleh dinonaktifkan.'], 422);
        }

        $target->status_aktif = false;
        $target->save();

        // Nonaktifkan seluruh penugasan user tersebut agar tidak bisa dipakai di kejuruan/pelatihan manapun.
        DB::table('penugasan')->where('user_id', $id)->update(['status' => 'nonaktif', 'updated_at' => now()]);
        DB::table('personal_access_tokens')->where('tokenable_id', $id)->delete();

        return response()->json(['message' => 'User dinonaktifkan permanen dan dikeluarkan dari daftar aktif.']);
    }

    public function activateUser(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-users')) {
            return response()->json(['message' => 'Hanya Super Admin yang dapat mengaktifkan user.'], 403);
        }

        $target = User::query()->find($id);
        if (! $target) {
            return response()->json(['message' => 'User tidak ditemukan.'], 404);
        }

        $target->status_aktif = true;
        $target->save();

        return response()->json(['data' => $target, 'message' => 'User berhasil diaktifkan kembali.']);
    }

    public function kejuruans(): JsonResponse
    {
        $items = DB::table('kejuruan as k')
            ->leftJoin('users as u', 'k.id_ketua_kejuruan', '=', 'u.id_user')
            ->select('k.*', 'u.nama_lengkap as ketua_kejuruan')
            ->orderBy('k.nama_kejuruan')
            ->get()
            ->map(function ($row) {
                $row->pelatihan_count = DB::table('pelatihan')->where('id_kejuruan', $row->id_kejuruan)->count();
                $row->skkni_count = DB::table('skkni')->where('id_kejuruan', $row->id_kejuruan)->count();

                return $row;
            });

        return response()->json(['data' => $items]);
    }

    public function storeKejuruan(Request $request): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-kejuruan')) {
            return response()->json(['message' => 'Hanya Super Admin yang dapat menambah kejuruan & Kajur.'], 403);
        }

        $validated = $request->validate([
            'kode_kejuruan' => ['required', 'string', 'max:50'],
            'nama_kejuruan' => ['required', 'string', 'max:255'],
            'id_ketua_kejuruan' => ['nullable', 'integer', 'exists:users,id_user'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $id = DB::table('kejuruan')->insertGetId([
            'kode_kejuruan' => $validated['kode_kejuruan'],
            'nama_kejuruan' => $validated['nama_kejuruan'],
            'id_ketua_kejuruan' => $validated['id_ketua_kejuruan'] ?? null,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (! empty($validated['id_ketua_kejuruan'])) {
            DB::table('penugasan')->insert([
                'user_id' => $validated['id_ketua_kejuruan'],
                'sub_role' => 'ketua_kejuruan',
                'kejuruan_id' => $id,
                'ditunjuk_oleh' => $request->user()->id_user,
                'status' => 'aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json(['id' => $id, 'message' => 'Kejuruan & Kajur berhasil ditambahkan.'], 201);
    }

    public function skknis(): JsonResponse
    {
        $items = DB::table('skkni as s')
            ->leftJoin('kejuruan as k', 's.id_kejuruan', '=', 'k.id_kejuruan')
            ->select('s.*', 'k.nama_kejuruan')
            ->orderByDesc('s.id_skkni')
            ->get()
            ->map(function ($row) {
                $row->units = DB::table('unit_kompetensi')
                    ->where('id_skkni', $row->id_skkni)
                    ->orderBy('kode_unit')
                    ->get();
                $row->unit_count = $row->units->count();

                return $row;
            });

        return response()->json(['data' => $items]);
    }

    public function storeSkkni(Request $request): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-skkni')) {
            return response()->json(['message' => 'Hanya Super Admin yang dapat mendaftarkan SKKNI.'], 403);
        }

        $validated = $request->validate([
            'nomor_skkni' => ['required', 'string', 'max:100'],
            'tahun' => ['required', 'integer'],
            'tentang' => ['required', 'string', 'max:255'],
            'id_kejuruan' => ['required', 'integer', 'exists:kejuruan,id_kejuruan'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $id = DB::table('skkni')->insertGetId([
            'nomor_skkni' => $validated['nomor_skkni'],
            'tahun' => $validated['tahun'],
            'tentang' => $validated['tentang'],
            'id_kejuruan' => $validated['id_kejuruan'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'masih_berlaku' => true,
            'status' => 'aktif',
            'created_by' => $request->user()->id_user,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $id, 'message' => 'SKKNI berhasil didaftarkan.'], 201);
    }

    public function updateSkkni(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-skkni')) {
            return response()->json(['message' => 'Hanya Super Admin yang dapat mengedit SKKNI.'], 403);
        }

        $validated = $request->validate([
            'nomor_skkni' => ['required', 'string', 'max:100'],
            'tahun' => ['required', 'integer'],
            'tentang' => ['required', 'string', 'max:255'],
            'id_kejuruan' => ['required', 'integer', 'exists:kejuruan,id_kejuruan'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        DB::table('skkni')->where('id_skkni', $id)->update(array_merge($validated, ['updated_at' => now()]));

        return response()->json(['message' => 'SKKNI berhasil diperbarui.']);
    }

    public function showSkkni(int $id): JsonResponse
    {
        $skkni = DB::table('skkni as s')
            ->leftJoin('kejuruan as k', 's.id_kejuruan', '=', 'k.id_kejuruan')
            ->select('s.*', 'k.nama_kejuruan')
            ->where('s.id_skkni', $id)
            ->first();

        if (! $skkni) {
            return response()->json(['message' => 'SKKNI tidak ditemukan.'], 404);
        }

        $skkni->units = DB::table('unit_kompetensi as u')
            ->where('u.id_skkni', $id)
            ->orderBy('u.kode_unit')
            ->get()
            ->map(function ($u) {
                $u->elemen_count = DB::table('elemen_kompetensi')->where('id_uk', $u->id_uk)->count();
                $u->kriteria_count = DB::table('kriteria_kerja as kk')
                    ->join('elemen_kompetensi as ek', 'kk.id_elemen', '=', 'ek.id_elemen')
                    ->where('ek.id_uk', $u->id_uk)
                    ->count();

                return $u;
            });

        $skkni->unit_count = $skkni->units->count();

        return response()->json(['data' => $skkni]);
    }

    public function downloadUnitTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Unit Kompetensi');

        $sheet->setCellValue('A1', 'Kode Unit');
        $sheet->setCellValue('B1', 'J.620100.001.01');
        $sheet->setCellValue('A2', 'Judul Unit');
        $sheet->setCellValue('B2', 'Menggunakan Struktur Data');

        $sheet->setCellValue('A3', 'Nomor');
        $sheet->setCellValue('B3', 'Elemen Kompetensi');
        $sheet->setCellValue('C3', 'Nomor');
        $sheet->setCellValue('D3', 'Kriteria Unjuk Kerja');

        $sheet->setCellValue('A4', '1');
        $sheet->setCellValue('B4', 'Mengidentifikasi struktur data yang dibutuhkan');
        $sheet->setCellValue('C4', '1');
        $sheet->setCellValue('D4', 'Kebutuhan struktur data diidentifikasi sesuai spesifikasi program.');
        $sheet->setCellValue('C5', '2');
        $sheet->setCellValue('D5', 'Struktur data dipilih sesuai kebutuhan pengolahan data.');
        $sheet->setCellValue('A6', '2');
        $sheet->setCellValue('B6', 'Menerapkan struktur data pada program');
        $sheet->setCellValue('C6', '1');
        $sheet->setCellValue('D6', 'Struktur data diterapkan pada kode program tanpa kesalahan.');

        $sheet->getStyle('A3:D3')->getFont()->setBold(true);
        $sheet->getStyle('A3:D3')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('E2E8F0');
        $sheet->getStyle('A3:D6')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A3:D6')->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle('B4:D6')->getAlignment()->setWrapText(true);
        $sheet->getStyle('A1:A2')->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setWidth(10);
        $sheet->getColumnDimension('B')->setWidth(45);
        $sheet->getColumnDimension('C')->setWidth(10);
        $sheet->getColumnDimension('D')->setWidth(60);
        $sheet->getRowDimension(4)->setRowHeight(30);
        $sheet->getRowDimension(6)->setRowHeight(30);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template-unit-kompetensi.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function storeUnitKompetensi(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-skkni')) {
            return response()->json(['message' => 'Hanya Super Admin yang berhak menambahkan Unit Kompetensi.'], 403);
        }

        $skkni = Skkni::query()->find($id);
        if (! $skkni) {
            return response()->json(['message' => 'SKKNI tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'kode_unit' => ['nullable', 'string', 'max:50'],
            'judul_unit' => ['nullable', 'string', 'max:255'],
            'template' => ['nullable', 'file', 'max:5120', 'extensions:xlsx,csv,txt'],
        ]);

        $template = $request->file('template');

        $parsed = [
            'kode_unit' => null,
            'judul_unit' => null,
            'elemen' => [],
        ];

        if ($template !== null) {
            $parsed = app(UnitKompetensiTemplateParser::class)->parse(
                $template->getRealPath(),
                strtolower($template->getClientOriginalExtension() ?: 'xlsx')
            );

            if ($parsed['elemen'] === []) {
                throw ValidationException::withMessages([
                    'template' => UnitKompetensiTemplateParser::EMPTY_TABLE_MESSAGE,
                ]);
            }
        }

        $kodeUnit = $parsed['kode_unit'] ?: ($validated['kode_unit'] ?? null);
        $judulUnit = $parsed['judul_unit'] ?: ($validated['judul_unit'] ?? null);

        $errors = [];
        if (blank($kodeUnit)) {
            $errors['kode_unit'] = 'Kode unit wajib diisi atau dicantumkan pada template.';
        }
        if (blank($judulUnit)) {
            $errors['judul_unit'] = 'Judul unit wajib diisi atau dicantumkan pada template.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $unitKompetensi = DB::transaction(function () use ($skkni, $kodeUnit, $judulUnit, $parsed) {
            $unit = $skkni->unitKompetensis()->create([
                'kode_unit' => $kodeUnit,
                'nama_uk' => $judulUnit,
                'jenis_standar' => 'SKKNI',
                'jenis_kompetensi' => 'Unit Kompetensi',
                'deskripsi' => null,
            ]);

            foreach ($parsed['elemen'] as $elemenData) {
                $elemen = $unit->elemenKompetensis()->create([
                    'nama_elemen' => $elemenData['nama'],
                    'urutan' => $elemenData['urutan'],
                ]);

                foreach ($elemenData['kriteria'] as $kriteriaData) {
                    $elemen->kriteriaKerjas()->create([
                        'deskripsi' => $kriteriaData['deskripsi'],
                        'urutan' => $kriteriaData['urutan'],
                    ]);
                }
            }

            return $unit;
        });

        $unitKompetensi->load(['elemenKompetensis.kriteriaKerjas']);

        return response()->json([
            'data' => $unitKompetensi,
            'from_template' => $template !== null,
            'message' => $template !== null
                ? 'Unit kompetensi beserta tabel elemen & kriteria berhasil dibuat dari template.'
                : 'Unit Kompetensi berhasil ditambahkan ke SKKNI.',
        ], 201);
    }

    public function updateUnitKompetensi(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-skkni')) {
            return response()->json(['message' => 'Hanya Super Admin yang berhak mengedit Unit Kompetensi.'], 403);
        }

        $unit = UnitKompetensi::query()->find($id);
        if (! $unit) {
            return response()->json(['message' => 'Unit Kompetensi tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'kode_unit' => ['required', 'string', 'max:50'],
            'judul_unit' => ['required', 'string', 'max:255'],
        ]);

        $unit->update([
            'kode_unit' => $validated['kode_unit'],
            'nama_uk' => $validated['judul_unit'],
        ]);

        return response()->json([
            'data' => $unit,
            'message' => 'Unit Kompetensi berhasil diperbarui.',
        ]);
    }

    public function destroyUnitKompetensi(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-skkni')) {
            return response()->json(['message' => 'Hanya Super Admin yang berhak menghapus Unit Kompetensi.'], 403);
        }

        $unit = UnitKompetensi::query()->find($id);
        if (! $unit) {
            return response()->json(['message' => 'Unit Kompetensi tidak ditemukan.'], 404);
        }

        $unit->delete();

        return response()->json(['message' => 'Unit Kompetensi berhasil dihapus.']);
    }

    public function showUnitKompetensi(int $id): JsonResponse
    {
        $unit = UnitKompetensi::with([
            'skkni.kejuruan',
            'elemenKompetensis' => fn ($q) => $q->orderBy('urutan')->orderBy('id_elemen'),
            'elemenKompetensis.kriteriaKerjas' => fn ($q) => $q->orderBy('urutan')->orderBy('id_kriteria'),
        ])->find($id);

        if (! $unit) {
            return response()->json(['message' => 'Unit Kompetensi tidak ditemukan.'], 404);
        }

        return response()->json(['data' => $unit]);
    }

    public function updateElemenKompetensi(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-skkni')) {
            return response()->json(['message' => 'Hanya Super Admin yang berhak mengedit Elemen Kompetensi & KUK.'], 403);
        }

        $unit = UnitKompetensi::query()->find($id);
        if (! $unit) {
            return response()->json(['message' => 'Unit Kompetensi tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'elemen' => ['nullable', 'array'],
            'elemen.*.nama_elemen' => ['nullable', 'string', 'max:255'],
            'elemen.*.urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'elemen.*.kriteria' => ['nullable', 'array'],
            'elemen.*.kriteria.*.deskripsi' => ['nullable', 'string'],
            'elemen.*.kriteria.*.urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $elemen = collect($validated['elemen'] ?? [])
            ->filter(fn ($item) => filled($item['nama_elemen'] ?? null))
            ->values();

        DB::transaction(function () use ($unit, $elemen) {
            $unit->elemenKompetensis()->delete();

            foreach ($elemen as $elemenIndex => $elemenData) {
                $elemenModel = $unit->elemenKompetensis()->create([
                    'nama_elemen' => $elemenData['nama_elemen'],
                    'urutan' => $elemenData['urutan'] ?? $elemenIndex + 1,
                ]);

                $kriterias = collect($elemenData['kriteria'] ?? [])
                    ->filter(fn ($kriteria) => filled($kriteria['deskripsi'] ?? null))
                    ->values();

                foreach ($kriterias as $kriteriaIndex => $kriteriaData) {
                    $elemenModel->kriteriaKerjas()->create([
                        'deskripsi' => $kriteriaData['deskripsi'],
                        'urutan' => $kriteriaData['urutan'] ?? $kriteriaIndex + 1,
                    ]);
                }
            }
        });

        $unit->load([
            'skkni.kejuruan',
            'elemenKompetensis' => fn ($q) => $q->orderBy('urutan')->orderBy('id_elemen'),
            'elemenKompetensis.kriteriaKerjas' => fn ($q) => $q->orderBy('urutan')->orderBy('id_kriteria'),
        ]);

        return response()->json([
            'data' => $unit,
            'message' => 'Tabel elemen kompetensi & kriteria unjuk kerja berhasil diperbarui.',
        ]);
    }

    public function pelatihans(): JsonResponse
    {
        $items = DB::table('pelatihan as p')
            ->leftJoin('kejuruan as k', 'p.id_kejuruan', '=', 'k.id_kejuruan')
            ->leftJoin('skkni as s', 'p.id_skkni', '=', 's.id_skkni')
            ->leftJoin('users as pj', 'p.id_penanggung_jawab', '=', 'pj.id_user')
            ->leftJoin('users as kasi', 'p.id_kasi_ps', '=', 'kasi.id_user')
            ->leftJoin('users as kaupt', 'p.id_kepala_upt', '=', 'kaupt.id_user')
            ->select(
                'p.*',
                'k.nama_kejuruan',
                'k.kode_kejuruan',
                's.nomor_skkni',
                's.tentang as judul_skkni',
                'pj.nama_lengkap as penanggung_jawab',
                'kasi.nama_lengkap as kasi_nama',
                'kaupt.nama_lengkap as kepala_upt_nama'
            )
            ->orderByDesc('p.id_pelatihan')
            ->get()
            ->map(function ($row) {
                $row->siswa_count = DB::table('siswa')->where('id_pelatihan', $row->id_pelatihan)->count();
                $row->kurikulum_count = DB::table('kurikulum')->where('id_pelatihan', $row->id_pelatihan)->count();
                $row->jadwal_count = DB::table('jadwal_pelatihan')->where('id_pelatihan', $row->id_pelatihan)->count();
                $row->bahan_count = DB::table('penggunaan_bahan')->where('id_pelatihan', $row->id_pelatihan)->count();

                return $row;
            });

        return response()->json(['data' => $items]);
    }

    public function storePelatihan(Request $request): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'create-pelatihan')) {
            return response()->json(['message' => 'Hanya Ketua Kejuruan (Kajur) yang dapat membuat pelatihan.'], 403);
        }

        $validated = $request->validate([
            'kode_pelatihan' => ['required', 'string', 'max:100'],
            'nama_pelatihan' => ['required', 'string', 'max:255'],
            'id_kejuruan' => ['required', 'integer', 'exists:kejuruan,id_kejuruan'],
            'id_skkni' => ['nullable', 'integer', 'exists:skkni,id_skkni'],
            'id_penanggung_jawab' => ['nullable', 'integer', 'exists:users,id_user'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['in:Draft,Berjalan,Selesai'],
        ]);

        $id = DB::table('pelatihan')->insertGetId([
            'kode_pelatihan' => $validated['kode_pelatihan'],
            'nama_pelatihan' => $validated['nama_pelatihan'],
            'id_kejuruan' => $validated['id_kejuruan'],
            'id_skkni' => $validated['id_skkni'] ?? null,
            'id_penanggung_jawab' => $validated['id_penanggung_jawab'] ?? null,
            'tanggal_mulai' => $validated['tanggal_mulai'] ?? null,
            'tanggal_selesai' => $validated['tanggal_selesai'] ?? null,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'status' => $validated['status'] ?? 'Draft',
            'created_by' => $request->user()->id_user,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (! empty($validated['id_penanggung_jawab'])) {
            DB::table('penugasan')->insert([
                'user_id' => $validated['id_penanggung_jawab'],
                'sub_role' => 'pj',
                'pelatihan_id' => $id,
                'ditunjuk_oleh' => $request->user()->id_user,
                'status' => 'aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json(['id' => $id, 'message' => 'Pelatihan berhasil dibuat.'], 201);
    }

    public function updatePelatihanStatus(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'update-status-pelatihan')) {
            return response()->json(['message' => 'Hanya Kajur yang dapat mengubah status pelatihan.'], 403);
        }

        $validated = $request->validate(['status' => ['required', 'in:Draft,Berjalan,Selesai']]);
        DB::table('pelatihan')->where('id_pelatihan', $id)->update(['status' => $validated['status'], 'updated_at' => now()]);

        return response()->json(['message' => 'Status pelatihan diperbarui.']);
    }

    public function updatePelatihanDetail(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'edit-pelatihan-detail')) {
            return response()->json(['message' => 'Hanya PJ yang dapat mengedit detail & Kasi/KA UPT pelatihan.'], 403);
        }

        $validated = $request->validate([
            'nama_pelatihan' => ['sometimes', 'string', 'max:255'],
            'id_kasi_ps' => ['nullable', 'integer', 'exists:users,id_user'],
            'id_kepala_upt' => ['nullable', 'integer', 'exists:users,id_user'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        DB::table('pelatihan')->where('id_pelatihan', $id)->update(array_merge($validated, ['updated_at' => now()]));

        return response()->json(['message' => 'Detail pelatihan & Kasi/KA UPT diperbarui.']);
    }

    public function assignRoleOnPelatihan(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id_user'],
            'sub_role' => ['required', 'in:pj,tim'],
        ]);

        if ($validated['sub_role'] === 'pj' && ! $this->hasCapability($mode, 'assign-pj')) {
            return response()->json(['message' => 'Hanya Kajur yang dapat menunjuk PJ.'], 403);
        }
        if ($validated['sub_role'] === 'tim' && ! $this->hasCapability($mode, 'assign-tim')) {
            return response()->json(['message' => 'Hanya PJ yang dapat menunjuk Tim.'], 403);
        }

        DB::table('penugasan')->insert([
            'user_id' => $validated['user_id'],
            'sub_role' => $validated['sub_role'],
            'pelatihan_id' => $id,
            'ditunjuk_oleh' => $request->user()->id_user,
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($validated['sub_role'] === 'pj') {
            DB::table('pelatihan')->where('id_pelatihan', $id)->update(['id_penanggung_jawab' => $validated['user_id']]);
        }

        return response()->json(['message' => 'Penugasan berhasil ditambahkan.'], 201);
    }

    public function storeSiswa(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'add-siswa')) {
            return response()->json(['message' => 'Hanya PJ atau Tim yang dapat menambahkan siswa.'], 403);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nomor_induk' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'instansi_asal' => ['nullable', 'string', 'max:255'],
        ]);

        $siswaId = DB::table('siswa')->insertGetId(array_merge($validated, [
            'id_pelatihan' => $id,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return response()->json(['id' => $siswaId, 'message' => 'Siswa berhasil ditambahkan.'], 201);
    }

    public function storeKurikulum(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-kurikulum')) {
            return response()->json(['message' => 'Hanya Tim yang dapat menambah kurikulum.'], 403);
        }

        $validated = $request->validate([
            'id_uk' => ['nullable', 'integer', 'exists:unit_kompetensi,id_uk'],
            'kelompok' => ['required', 'in:unit_kompetensi,non_unit_kompetensi,ojt'],
            'kode_materi' => ['nullable', 'string', 'max:100'],
            'nama_materi' => ['required', 'string', 'max:255'],
            'teori_jam' => ['required', 'integer', 'min:0'],
            'praktek_jam' => ['required', 'integer', 'min:0'],
            'id_instruktur' => ['nullable', 'integer', 'exists:users,id_user'],
            'uraian_materi' => ['nullable', 'string'],
        ]);

        $instrukturName = null;
        if (! empty($validated['id_instruktur'])) {
            $instrukturName = DB::table('users')->where('id_user', $validated['id_instruktur'])->value('nama_lengkap');
        }

        $kurId = DB::table('kurikulum')->insertGetId([
            'id_pelatihan' => $id,
            'id_uk' => $validated['id_uk'] ?? null,
            'kelompok' => $validated['kelompok'],
            'kode_materi' => $validated['kode_materi'] ?? null,
            'nama_materi' => $validated['nama_materi'],
            'teori_jam' => $validated['teori_jam'],
            'praktek_jam' => $validated['praktek_jam'],
            'total_jam' => $validated['teori_jam'] + $validated['praktek_jam'],
            'id_instruktur' => $validated['id_instruktur'] ?? null,
            'nama_instruktur' => $instrukturName,
            'uraian_materi' => $validated['uraian_materi'] ?? null,
            'created_by' => $request->user()->id_user,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $kurId, 'message' => 'Kurikulum & Instruktur berhasil ditambahkan.'], 201);
    }

    public function storeJadwal(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'set-jadwal')) {
            return response()->json(['message' => 'Hanya Tim yang dapat mengatur jadwal pelatihan.'], 403);
        }

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'jp_mulai' => ['required', 'integer', 'min:1', 'max:12'],
            'jp_selesai' => ['required', 'integer', 'min:1', 'max:12'],
            'topik' => ['required', 'string', 'max:255'],
            'ruangan' => ['nullable', 'string', 'max:100'],
            'metode' => ['nullable', 'string', 'max:50'],
            'id_kurikulum' => ['nullable', 'integer', 'exists:kurikulum,id_kurikulum'],
            'id_instruktur' => ['nullable', 'integer', 'exists:users,id_user'],
        ]);

        $jadwalId = DB::table('jadwal_pelatihan')->insertGetId([
            'id_pelatihan' => $id,
            'tanggal' => $validated['tanggal'],
            'jp_mulai' => $validated['jp_mulai'],
            'jp_selesai' => $validated['jp_selesai'],
            'jumlah_jp' => max(1, ($validated['jp_selesai'] - $validated['jp_mulai']) + 1),
            'topik' => $validated['topik'],
            'ruangan' => $validated['ruangan'] ?? 'Ruang Kelas',
            'metode' => $validated['metode'] ?? 'Teori',
            'id_kurikulum' => $validated['id_kurikulum'] ?? null,
            'id_instruktur' => $validated['id_instruktur'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $jadwalId, 'message' => 'Jadwal pelatihan berhasil ditambahkan.'], 201);
    }

    public function storeBahan(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'manage-bahan')) {
            return response()->json(['message' => 'Hanya Tim yang dapat menambah bahan pelatihan.'], 403);
        }

        $validated = $request->validate([
            'nama_bahan_baku' => ['required', 'string', 'max:255'],
            'jumlah_pakai' => ['required', 'integer', 'min:1'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'spesifikasi' => ['nullable', 'string', 'max:255'],
        ]);

        $bahanId = DB::table('penggunaan_bahan')->insertGetId([
            'id_pelatihan' => $id,
            'nama_bahan_baku' => $validated['nama_bahan_baku'],
            'jumlah_pakai' => $validated['jumlah_pakai'],
            'satuan' => $validated['satuan'] ?? 'pcs',
            'kategori' => $validated['kategori'] ?? 'Bahan Habis Pakai',
            'spesifikasi' => $validated['spesifikasi'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $bahanId, 'message' => 'Bahan pelatihan berhasil ditambahkan.'], 201);
    }

    public function updateLaporanMengajar(Request $request, int $kurikulumId): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'laporan-mengajar')) {
            return response()->json(['message' => 'Hanya Instruktur yang dapat mengedit laporan mengajar.'], 403);
        }

        $validated = $request->validate([
            'uraian_materi' => ['required', 'string'],
        ]);

        DB::table('kurikulum')->where('id_kurikulum', $kurikulumId)->update([
            'uraian_materi' => $validated['uraian_materi'],
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Laporan mengajar (uraian materi) berhasil disimpan.']);
    }

    public function getPenilaianKuk(Request $request, int $id): JsonResponse
    {
        $ukId = $request->query('id_uk');
        $siswaId = $request->query('id_siswa');

        $elemens = DB::table('elemen_kompetensi')
            ->where('id_uk', $ukId)
            ->orderBy('urutan')
            ->orderBy('id_elemen')
            ->get()
            ->map(function ($el) use ($id, $siswaId) {
                $el->kriterias = DB::table('kriteria_kerja as kk')
                    ->where('kk.id_elemen', $el->id_elemen)
                    ->orderBy('kk.urutan')
                    ->orderBy('kk.id_kriteria')
                    ->get()
                    ->map(function ($kk) use ($id, $siswaId) {
                        $nilai = DB::table('penilaian_kuk')
                            ->where('id_pelatihan', $id)
                            ->where('id_siswa', $siswaId)
                            ->where('id_kriteria', $kk->id_kriteria)
                            ->first();
                        $kk->percobaan_1 = $nilai->percobaan_1 ?? '';
                        $kk->percobaan_2 = $nilai->percobaan_2 ?? '';
                        $kk->percobaan_3 = $nilai->percobaan_3 ?? '';

                        return $kk;
                    });

                return $el;
            });

        return response()->json(['data' => $elemens]);
    }

    public function savePenilaianKuk(Request $request, int $id): JsonResponse
    {
        $mode = $this->resolveMode($request);
        if (! $this->hasCapability($mode, 'grade-siswa')) {
            return response()->json(['message' => 'Hanya Instruktur yang dapat memberikan penilaian KUK siswa.'], 403);
        }

        $validated = $request->validate([
            'id_kurikulum' => ['required', 'integer'],
            'id_siswa' => ['required', 'integer'],
            'id_kriteria' => ['required', 'integer'],
            'percobaan_1' => ['nullable', 'in:K,BK'],
            'percobaan_2' => ['nullable', 'in:K,BK'],
            'percobaan_3' => ['nullable', 'in:K,BK'],
        ]);

        DB::table('penilaian_kuk')->updateOrInsert(
            [
                'id_pelatihan' => $id,
                'id_siswa' => $validated['id_siswa'],
                'id_kriteria' => $validated['id_kriteria'],
            ],
            [
                'id_kurikulum' => $validated['id_kurikulum'],
                'percobaan_1' => $validated['percobaan_1'] ?? null,
                'percobaan_2' => $validated['percobaan_2'] ?? null,
                'percobaan_3' => $validated['percobaan_3'] ?? null,
                'dinilai_oleh' => $request->user()->id_user,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json(['message' => 'Penilaian KUK berhasil disimpan.']);
    }

    public function pelatihanWorkspace(int $id): JsonResponse
    {
        $pelatihan = DB::table('pelatihan as p')
            ->leftJoin('kejuruan as k', 'p.id_kejuruan', '=', 'k.id_kejuruan')
            ->leftJoin('skkni as s', 'p.id_skkni', '=', 's.id_skkni')
            ->leftJoin('users as pj', 'p.id_penanggung_jawab', '=', 'pj.id_user')
            ->leftJoin('users as kasi', 'p.id_kasi_ps', '=', 'kasi.id_user')
            ->leftJoin('users as kaupt', 'p.id_kepala_upt', '=', 'kaupt.id_user')
            ->where('p.id_pelatihan', $id)
            ->select(
                'p.*',
                'k.nama_kejuruan',
                's.nomor_skkni',
                's.tentang as judul_skkni',
                'pj.nama_lengkap as penanggung_jawab',
                'kasi.nama_lengkap as kasi_nama',
                'kaupt.nama_lengkap as kepala_upt_nama'
            )
            ->first();

        if (! $pelatihan) {
            return response()->json(['message' => 'Pelatihan tidak ditemukan.'], 404);
        }

        return response()->json([
            'data' => [
                'pelatihan' => $pelatihan,
                'kurikulum' => DB::table('kurikulum as kur')
                    ->leftJoin('unit_kompetensi as uk', 'kur.id_uk', '=', 'uk.id_uk')
                    ->where('kur.id_pelatihan', $id)
                    ->select('kur.*', 'uk.kode_unit', 'uk.nama_uk')
                    ->get(),
                'jadwal' => DB::table('jadwal_pelatihan as j')
                    ->leftJoin('users as u', 'j.id_instruktur', '=', 'u.id_user')
                    ->where('j.id_pelatihan', $id)
                    ->select('j.*', 'u.nama_lengkap as instruktur_nama')
                    ->orderBy('j.tanggal')
                    ->get(),
                'bahan' => DB::table('penggunaan_bahan')->where('id_pelatihan', $id)->get(),
                'siswa' => DB::table('siswa')->where('id_pelatihan', $id)->get(),
                'penugasan' => DB::table('penugasan as pg')
                    ->leftJoin('users as u', 'pg.user_id', '=', 'u.id_user')
                    ->where('pg.pelatihan_id', $id)
                    ->select('pg.*', 'u.nama_lengkap as user_nama')
                    ->get(),
            ],
        ]);
    }

    public function siswa(): JsonResponse
    {
        $items = DB::table('siswa as s')
            ->leftJoin('pelatihan as p', 's.id_pelatihan', '=', 'p.id_pelatihan')
            ->select('s.*', 'p.nama_pelatihan', 'p.kode_pelatihan')
            ->orderByDesc('s.id_siswa')
            ->get();

        return response()->json(['data' => $items]);
    }

    public function penugasan(): JsonResponse
    {
        $items = DB::table('penugasan as pg')
            ->leftJoin('users as u', 'pg.user_id', '=', 'u.id_user')
            ->leftJoin('pelatihan as p', 'pg.pelatihan_id', '=', 'p.id_pelatihan')
            ->leftJoin('kejuruan as k', 'pg.kejuruan_id', '=', 'k.id_kejuruan')
            ->select('pg.*', 'u.nama_lengkap as user_nama', 'u.role as user_role', 'p.nama_pelatihan', 'k.nama_kejuruan')
            ->orderByDesc('pg.id')
            ->get();

        return response()->json(['data' => $items]);
    }

    public function auditLogs(): JsonResponse
    {
        $items = DB::table('audit_logs as al')
            ->leftJoin('users as u', 'al.user_id', '=', 'u.id_user')
            ->select('al.*', 'u.nama_lengkap as user_nama')
            ->orderByDesc('al.id')
            ->limit(100)
            ->get();

        return response()->json(['data' => $items]);
    }
}
