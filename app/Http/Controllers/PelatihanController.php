<?php

namespace App\Http\Controllers;

use App\Models\Kejuruan;
use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\UnitKompetensi;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\JadwalSlotService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PelatihanController extends Controller
{
    private function canManagePelatihan(User $user): bool
    {
        return Gate::forUser($user)->allows('create-pelatihan');
    }

    /**
     * Penunjukan Penanggung Jawab adalah wewenang Ketua Kejuruan,
     * baik role utama maupun mode penugasan ketua_kejuruan.
     */
    private function canAssignPenanggungJawab(User $user, mixed $context = null): bool
    {
        return Gate::forUser($user)->allows('tunjuk-pj', $context);
    }

    /**
     * Pastikan penugasan PJ mengikuti penunjukan di pelatihan.
     */
    private function syncPjPenugasan(Pelatihan $pelatihan, int $userId): void
    {
        $attributes = [
            'user_id' => $userId,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->getKey(),
            'kejuruan_id' => null,
        ];

        // Satu pelatihan hanya memiliki satu PJ aktif: penugasan lama
        // tidak boleh terus memberi akses setelah PJ diganti.
        Penugasan::where('pelatihan_id', $pelatihan->getKey())
            ->where('sub_role', 'pj')
            ->where('status', Penugasan::STATUS_AKTIF)
            ->where('user_id', '!=', $userId)
            ->update(['status' => Penugasan::STATUS_NONAKTIF]);

        $penugasan = Penugasan::firstOrNew($attributes);
        $penugasan->ditunjuk_oleh = Auth::id();
        $penugasan->status = Penugasan::STATUS_AKTIF;
        $penugasan->save();
    }

    public function index(Request $request)
    {
        $query = Pelatihan::with(['kejuruan', 'skkni', 'penanggungJawab']);

        if ($request->filled('kejuruan_id')) {
            $query->where('id_kejuruan', $request->kejuruan_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $this->escapeLike((string) $request->search);
            $query->where(function ($q) use ($search): void {
                $q->where('nama_pelatihan', 'like', "%{$search}%")
                    ->orWhere('kode_pelatihan', 'like', "%{$search}%");
            });
        }

        $pelatihans = $query->withCount(['kurikulums', 'jadwals', 'barangs', 'siswas'])
            ->latest()
            ->paginate(10);

        $kejuruans = Kejuruan::orderBy('nama_kejuruan')->get();

        return view('pelatihans.index', compact('pelatihans', 'kejuruans'));
    }

    public function create()
    {
        Gate::authorize('create-pelatihan');

        $kejuruans = Kejuruan::orderBy('nama_kejuruan')->get();
        $pjUsers = User::dapatDipilih()->orderBy('username')->get();

        return view('pelatihans.create', compact('kejuruans', 'pjUsers'));
    }

    public function store(Request $request, AuditLogger $auditLogger)
    {
        Gate::authorize('create-pelatihan');

        $validated = $request->validate([
            'kejuruan_id' => ['required', 'exists:kejuruan,id_kejuruan'],
            'kode_pelatihan' => ['required', 'string', 'max:50', 'unique:pelatihan,kode_pelatihan'],
            'nama_pelatihan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', 'in:draft,berjalan,selesai,dibatalkan'],
            'penanggung_jawab_id' => [
                'nullable',
                Rule::exists('users', 'id_user')
                    ->where('status_aktif', true)
                    ->whereNot('role', 'Super Admin'),
            ],
        ]);

        $user = Auth::user();
        $canAssignPj = $this->canAssignPenanggungJawab(
            $user,
            Kejuruan::findOrFail($validated['kejuruan_id']),
        );
        $pjId = $canAssignPj ? ($validated['penanggung_jawab_id'] ?? null) : null;

        $pelatihan = Pelatihan::create([
            'id_kejuruan' => $validated['kejuruan_id'],
            'kode_pelatihan' => $validated['kode_pelatihan'],
            'nama_pelatihan' => $validated['nama_pelatihan'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'status' => $validated['status'],
            'id_penanggung_jawab' => $pjId,
            'created_by' => $user->id_user,
        ]);

        if ($pjId !== null) {
            $this->syncPjPenugasan($pelatihan, $pjId);
        }

        $auditLogger->logIfActiveMode('pelatihan.dibuat', $pelatihan);

        return redirect()->route('pelatihans.show', $pelatihan)
            ->with('success', 'Pelatihan baru berhasil dibuat oleh Ketua Kejuruan. Anda kini dapat menunjuk Penanggung Jawab.');
    }

    public function show(Pelatihan $pelatihan, Request $request)
    {
        $pelatihan->load([
            'kejuruan',
            'skkni.unitKompetensis',
            'penanggungJawab',
            'kepalaUpt',
            'kasiPs',
            'creator',
            'kurikulums.unitKompetensi.elemenKompetensis.kriteriaKerjas',
            'kurikulums.instruktur',
            'kurikulums.instrukturDua',
            'kurikulums.creator',
            'jadwals.kurikulum.unitKompetensi',
            'jadwals.instruktur',
            'barangs.kurikulum.unitKompetensi',
            'siswas.penilaians.kurikulum',
        ]);

        $instructors = User::dapatDipilih()
            ->whereIn('role', ['Instruktur', 'Ketua Kejuruan', 'Penanggung Jawab'])
            ->orderBy('nama_lengkap')
            ->get();
        $pjUsers = User::dapatDipilih()->orderBy('username')->get();
        $unitKompetensis = $pelatihan->skkni
            ? $pelatihan->skkni->unitKompetensis()->with('skkni')->orderBy('kode_unit')->get()
            : UnitKompetensi::with('skkni')
                ->orderBy('id_skkni')
                ->orderBy('kode_unit')
                ->get();

        $activeTab = self::normalizePelatihanTab((string) $request->input('tab', 'overview')) ?? 'overview';
        $instrukturList = $pelatihan->instrukturList();

        [$laporanMengajar, $laporanSummary] = $this->buildLaporanMengajar($pelatihan->jadwals);
        $jadwalSlots = JadwalSlotService::frontendConfig();
        $metodeOptions = JadwalSlotService::METODE_OPTIONS;
        $barangSummary = [
            'total' => $pelatihan->barangs->count(),
            'diajukan' => $pelatihan->barangs->filter(fn ($b): bool => $b->status === 'diajukan')->count(),
            'disetujui' => $pelatihan->barangs->filter(fn ($b): bool => $b->status === 'disetujui')->count(),
            'tersedia' => $pelatihan->barangs->filter(fn ($b): bool => $b->status === 'tersedia')->count(),
        ];

        $instrukturByKurikulum = $pelatihan->jadwals
            ->filter(fn ($jadwal): bool => $jadwal->id_kurikulum !== null && $jadwal->instruktur !== null)
            ->groupBy('id_kurikulum')
            ->map(fn ($jadwals): string => $jadwals->pluck('instruktur.nama_lengkap')->unique()->implode(', '));

        $kurikulumData = KurikulumController::prepareKurikulumSummary($pelatihan, $instrukturByKurikulum);

        $kukKurikulums = $pelatihan->kurikulums
            ->filter(fn (Kurikulum $k): bool => $k->effectiveKelompok() === Kurikulum::KELOMPOK_UNIT_KOMPETENSI)
            ->values();

        $kukUnitData = [];
        foreach ($kukKurikulums as $kukKurikulum) {
            [$elemenList, $kriteriaList] = PenilaianController::buildUnitKukStructure($kukKurikulum);
            $kukUnitData[$kukKurikulum->id_kurikulum] = [
                'elemenList' => $elemenList,
                'kriteriaList' => $kriteriaList,
                'penilaianKukByKey' => PenilaianController::loadPenilaianKukMap($pelatihan->id_pelatihan, $kukKurikulum->id_kurikulum),
            ];
        }

        $penilaianByKurikulumSiswa = [];
        foreach ($pelatihan->siswas as $siswa) {
            foreach ($siswa->penilaians as $nilai) {
                $penilaianByKurikulumSiswa[(int) $nilai->id_kurikulum][(int) $siswa->id_siswa] = $nilai;
            }
        }

        $requestedUnit = $request->input('unit')
            ?? session('active_kuk_unit_id')
            ?? old('active_kuk_unit_id');
        $activeKukUnitId = is_numeric($requestedUnit)
            && $kukKurikulums->contains(fn (Kurikulum $k): bool => (int) $k->id_kurikulum === (int) $requestedUnit)
            ? (int) $requestedUnit
            : null;

        $penugasans = $pelatihan->penugasans()
            ->with(['user', 'penunjuk'])
            ->orderBy('sub_role')
            ->get();
        $kejuruans = Kejuruan::orderBy('nama_kejuruan')->get();
        $pejabatSaatIni = array_filter([$pelatihan->id_kepala_upt, $pelatihan->id_kasi_ps]);
        $manajemens = User::dapatDipilih()
            ->where(function ($query) use ($pejabatSaatIni): void {
                $query->where('role', 'Manajemen')
                    ->orWhereIn('id_user', $pejabatSaatIni);
            })->orderBy('nama_lengkap')->get();
        $currentUser = Auth::user();
        $canGradePelatihan = $currentUser ? $pelatihan->canGradeBy($currentUser) : false;
        $isInstrukturDua = $currentUser
            ? (! $pelatihan->hasActiveTimAssignment($currentUser) && $pelatihan->isInstrukturDua($currentUser))
            : false;

        return view('pelatihans.show', compact(
            'pelatihan',
            'instructors',
            'pjUsers',
            'unitKompetensis',
            'activeTab',
            'instrukturList',
            'instrukturByKurikulum',
            'kurikulumData',
            'kukKurikulums',
            'kukUnitData',
            'penilaianByKurikulumSiswa',
            'activeKukUnitId',
            'kejuruans',
            'manajemens',
            'penugasans',
            'canGradePelatihan',
            'isInstrukturDua',
            'laporanMengajar',
            'laporanSummary',
            'jadwalSlots',
            'metodeOptions',
            'barangSummary'
        ));
    }

    public function update(Request $request, Pelatihan $pelatihan, AuditLogger $auditLogger)
    {
        Gate::authorize('edit-identitas-pelatihan', $pelatihan);

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'overview'));

        $validated = $this->withValidationRedirect($redirectUrl, fn () => $request->validate([
            'kejuruan_id' => ['required', 'exists:kejuruan,id_kejuruan'],
            'nama_pelatihan' => ['required', 'string', 'max:255'],
            'kualifikasi_jenjang' => ['nullable', 'string', 'max:150'],
            'tahap' => ['nullable', 'string', 'max:100'],
            'jenis_pendanaan' => ['nullable', Rule::in(['APBD', 'APBN', 'Mandiri'])],
            'tahun_anggaran' => ['nullable', 'string', 'max:20'],
            'kepala_upt_id' => [
                'nullable',
                Rule::exists('users', 'id_user')
                    ->where('status_aktif', true)
                    ->whereNot('role', 'Super Admin'),
            ],
            'kepala_kasi_id' => [
                'nullable',
                Rule::exists('users', 'id_user')
                    ->where('status_aktif', true)
                    ->whereNot('role', 'Super Admin'),
            ],
            'penanggung_jawab_id' => [
                'nullable',
                Rule::exists('users', 'id_user')
                    ->where('status_aktif', true)
                    ->whereNot('role', 'Super Admin'),
            ],
        ]));

        // Hanya field yang tampil di kartu Identitas Pelatihan yang diubah.
        $data = [
            'id_kejuruan' => $validated['kejuruan_id'],
            'nama_pelatihan' => $validated['nama_pelatihan'],
            'id_kepala_upt' => $validated['kepala_upt_id'] ?? null,
            'id_kasi_ps' => $validated['kepala_kasi_id'] ?? null,
        ];

        foreach (['kualifikasi_jenjang', 'tahap', 'jenis_pendanaan', 'tahun_anggaran'] as $headerField) {
            if ($request->has($headerField)) {
                $data[$headerField] = $validated[$headerField] ?? null;
            }
        }

        // Penunjukan PJ tetap wewenang Ketua Kejuruan; Super Admin tidak dapat mengubahnya.
        if ($this->canAssignPenanggungJawab(Auth::user(), $pelatihan) && $request->has('penanggung_jawab_id')) {
            $pjId = $validated['penanggung_jawab_id'];

            if ($pjId !== null) {
                $data['id_penanggung_jawab'] = $pjId;
            }
        }

        $pelatihan->update($data);

        if (isset($data['id_penanggung_jawab'])) {
            $this->syncPjPenugasan($pelatihan, (int) $data['id_penanggung_jawab']);
        }

        $auditLogger->logIfActiveMode('pelatihan.identitas-diubah', $pelatihan);

        return redirect()->to($redirectUrl)->with('success', 'Data pelatihan berhasil diperbarui.');
    }

    /**
     * Ketua Kejuruan designates the Penanggung Jawab for this pelatihan.
     */
    public function assignPenanggungJawab(Request $request, Pelatihan $pelatihan, AuditLogger $auditLogger)
    {
        Gate::authorize('tunjuk-pj', $pelatihan);

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'overview'));

        $validated = $this->withValidationRedirect($redirectUrl, fn () => $request->validate([
            'penanggung_jawab_id' => [
                'required',
                Rule::exists('users', 'id_user')
                    ->where('status_aktif', true)
                    ->whereNot('role', 'Super Admin'),
            ],
        ]));

        $pelatihan->update([
            'id_penanggung_jawab' => $validated['penanggung_jawab_id'],
        ]);

        $this->syncPjPenugasan($pelatihan, (int) $validated['penanggung_jawab_id']);

        $pj = User::findOrFail($validated['penanggung_jawab_id']);

        $auditLogger->logIfActiveMode('pelatihan.pj-ditunjuk', $pelatihan, [
            'penanggung_jawab_id' => $pj->id_user,
        ]);

        return redirect()->to($redirectUrl)->with('success', 'Penanggung Jawab ('.$pj->nama_lengkap.') berhasil ditunjuk untuk pelatihan ini.');
    }

    public function destroy(Pelatihan $pelatihan, AuditLogger $auditLogger)
    {
        Gate::authorize('delete-pelatihan', $pelatihan);

        $auditLogger->logIfActiveMode('pelatihan.dihapus', $pelatihan);

        $pelatihan->delete();

        return redirect()->route('pelatihans.index')->with('success', 'Pelatihan berhasil dihapus.');
    }

    private function buildLaporanMengajar($jadwals): array
    {
        $grouped = $jadwals
            ->filter(fn ($jadwal): bool => $jadwal->tanggal !== null)
            ->groupBy(fn ($jadwal): string => $jadwal->tanggal->format('Y-m-d'))
            ->sortKeys();

        $rows = [];
        $summary = [
            'total_hari' => 0,
            'total_sesi' => 0,
            'total_jp' => 0,
            'total_menit' => 0,
        ];

        foreach ($grouped as $dateKey => $dayJadwals) {
            $totalJp = 0;
            $totalMenit = 0;

            foreach ($dayJadwals as $jadwal) {
                $totalJp += $jadwal->effectiveJp();
                $totalMenit += $jadwal->effectiveDurationMinutes();
            }

            $dateObj = Carbon::parse($dateKey);

            $unitKompetensis = $dayJadwals->map(function ($jadwal): string {
                $uk = $jadwal->kurikulum?->unitKompetensi;
                if ($uk !== null) {
                    return trim(($uk->kode_unit ? $uk->kode_unit.' - ' : '').$uk->nama_uk);
                }

                if ($jadwal->kurikulum !== null) {
                    return trim(($jadwal->kurikulum->kode_materi ? $jadwal->kurikulum->kode_materi.' - ' : '').($jadwal->kurikulum->nama_materi ?? ''));
                }

                return '';
            })->filter()->unique()->values()->all();

            $uraians = $dayJadwals->map(function ($jadwal): string {
                $topik = trim((string) $jadwal->topik);

                return $topik !== '' ? $topik : trim((string) ($jadwal->kurikulum?->uraian_materi ?? ''));
            })->filter()->unique()->values()->all();

            $instrukturs = $dayJadwals->map(fn ($jadwal): ?string => $jadwal->instruktur?->nama_lengkap)
                ->filter()
                ->unique()
                ->values()
                ->all();

            $rows[] = [
                'tanggal' => $dateKey,
                'tanggal_label' => $dateObj->format('d M Y'),
                'hari' => $this->formatHariIndonesia($dateObj),
                'total_jp' => $totalJp,
                'total_menit' => $totalMenit,
                'unit_kompetensis' => $unitKompetensis,
                'uraians' => $uraians,
                'instrukturs' => $instrukturs,
                'sesi_count' => $dayJadwals->count(),
            ];

            $summary['total_hari']++;
            $summary['total_sesi'] += $dayJadwals->count();
            $summary['total_jp'] += $totalJp;
            $summary['total_menit'] += $totalMenit;
        }

        return [$rows, $summary];
    }

    private function formatHariIndonesia(Carbon $date): string
    {
        return match ($date->dayOfWeekIso) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
            default => $date->format('l'),
        };
    }
}
