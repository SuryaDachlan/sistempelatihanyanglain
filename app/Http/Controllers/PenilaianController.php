<?php

namespace App\Http\Controllers;

use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\Penilaian;
use App\Models\PenilaianKuk;
use App\Models\Siswa;
use App\Support\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PenilaianController extends Controller
{
    public function showUnit(Pelatihan $pelatihan, Kurikulum $kurikulum)
    {
        abort_if((int) $kurikulum->id_pelatihan !== (int) $pelatihan->id_pelatihan, 404, 'Unit kompetensi tidak ditemukan pada pelatihan ini.');

        $pelatihan->load([
            'kejuruan',
            'jadwals.instruktur',
        ]);
        $kurikulum->load('unitKompetensi.elemenKompetensis.kriteriaKerjas');

        $siswas = $pelatihan->siswas()
            ->with(['penilaians' => fn ($query) => $query->where('id_kurikulum', $kurikulum->id_kurikulum)])
            ->orderBy('nama')
            ->get();

        $penilaianBySiswa = [];
        $kompeten = 0;
        $belumKompeten = 0;
        $belumDinilai = 0;

        foreach ($siswas as $siswa) {
            $nilai = $siswa->penilaians->first();
            $penilaianBySiswa[$siswa->id_siswa] = $nilai;

            if ($nilai === null) {
                $belumDinilai++;
            } elseif ($nilai->isKompeten()) {
                $kompeten++;
            } else {
                $belumKompeten++;
            }
        }

        $summary = [
            'total' => $siswas->count(),
            'kompeten' => $kompeten,
            'belum_kompeten' => $belumKompeten,
            'belum_dinilai' => $belumDinilai,
        ];

        $user = auth()->user();
        $isTimMode = $user !== null && $pelatihan->hasActiveTimAssignment($user);
        $isInstrukturDua = ! $isTimMode && $user !== null && $pelatihan->isInstrukturDua($user);
        $canGrade = $user !== null && $user->can('grade-siswa', $pelatihan) && $pelatihan->canGradeBy($user);
        $canManageBarang = $user !== null && $user->can('kelola-barang', $pelatihan) && ! $user->isSuperAdmin() && ($isTimMode || ! $user->isManajemen());

        $unitBarangs = $pelatihan->barangs()
            ->with(['kurikulum.unitKompetensi'])
            ->where('id_kurikulum', $kurikulum->id_kurikulum)
            ->orderByDesc('id_bahan')
            ->get();

        [$elemenList, $kriteriaList] = $this->buildUnitKukStructure($kurikulum);
        $penilaianKukByKey = $this->loadPenilaianKukMap($pelatihan->id_pelatihan, $kurikulum->id_kurikulum);

        return view('pelatihans.unit_penilaian', compact(
            'pelatihan',
            'kurikulum',
            'siswas',
            'penilaianBySiswa',
            'summary',
            'canGrade',
            'isInstrukturDua',
            'unitBarangs',
            'canManageBarang',
            'elemenList',
            'kriteriaList',
            'penilaianKukByKey'
        ));
    }

    public function storeUnitPenilaian(Request $request, Pelatihan $pelatihan, Kurikulum $kurikulum, AuditLogger $auditLogger): RedirectResponse
    {
        abort_if((int) $kurikulum->id_pelatihan !== (int) $pelatihan->id_pelatihan, 404, 'Unit kompetensi tidak ditemukan pada pelatihan ini.');

        $unitUrl = route('pelatihans.units.show', [$pelatihan, $kurikulum]);

        if ($rejection = $this->authorizeGrading($pelatihan, $unitUrl)) {
            return $rejection;
        }

        $rawStatus = $request->input('status', $request->input('status_kompetensi'));
        if ($rawStatus !== null) {
            $request->merge(['status' => $rawStatus]);
        }

        $validated = $this->withValidationRedirect($unitUrl, fn () => $request->validate([
            'id_siswa' => [
                'required',
                Rule::exists('siswa', 'id_siswa')->where('id_pelatihan', $pelatihan->id_pelatihan),
            ],
            'status' => [
                'required',
                Rule::in(['K', 'BK', 'Kompeten', 'Belum Kompeten']),
            ],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]));

        $siswa = Siswa::whereKey($validated['id_siswa'])
            ->where('id_pelatihan', $pelatihan->id_pelatihan)
            ->firstOrFail();

        $predikat = Penilaian::normalizePredikat($validated['status']);

        $this->persistPenilaian(
            $pelatihan,
            $siswa,
            $kurikulum->id_kurikulum,
            $predikat,
            $validated['catatan'] ?? null,
            $auditLogger
        );

        $kodeStatus = $predikat === Penilaian::STATUS_KOMPETEN ? 'K' : 'BK';

        return redirect()
            ->to($unitUrl)
            ->with('success', 'Status kompetensi siswa '.$siswa->nama.' berhasil disimpan ('.$kodeStatus.' — '.$predikat.').');
    }

    public function storeUnitPenilaianKuk(Request $request, Pelatihan $pelatihan, Kurikulum $kurikulum, AuditLogger $auditLogger): RedirectResponse
    {
        abort_if((int) $kurikulum->id_pelatihan !== (int) $pelatihan->id_pelatihan, 404, 'Unit kompetensi tidak ditemukan pada pelatihan ini.');

        $fromRoom = $request->input('redirect_context') === 'pelatihan'
            || self::normalizePelatihanTab(is_string($request->input('tab')) ? $request->input('tab') : null) === 'siswa';

        if (! $fromRoom) {
            $refererPath = (string) parse_url((string) $request->headers->get('referer', ''), PHP_URL_PATH);
            if ($refererPath !== '' && preg_match('#/pelatihans/\d+$#', $refererPath) === 1) {
                $fromRoom = true;
            }
        }

        $targetUrl = $fromRoom
            ? route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'siswa', 'unit' => $kurikulum->id_kurikulum])
            : route('pelatihans.units.show', [$pelatihan, $kurikulum]);

        if ($rejection = $this->authorizeGrading($pelatihan, $targetUrl)) {
            return $rejection;
        }

        $kurikulum->load('unitKompetensi.elemenKompetensis.kriteriaKerjas');
        [, $kriteriaList] = self::buildUnitKukStructure($kurikulum);
        $validKriteriaIds = $kriteriaList->pluck('id_kriteria')->map(fn ($id): int => (int) $id)->all();

        if ($validKriteriaIds === []) {
            throw ValidationException::withMessages([
                'penilaian' => 'Unit kompetensi ini belum memiliki Kriteria Unjuk Kerja (KUK).',
            ])->redirectTo($targetUrl);
        }

        $validated = $this->withValidationRedirect($targetUrl, fn () => $request->validate([
            'penilaian' => ['required', 'array'],
            'penilaian.*' => ['required', 'array'],
            'penilaian.*.*' => ['required', 'array'],
            'penilaian.*.*.percobaan_1' => ['nullable', Rule::in(['', 'K', 'BK'])],
            'penilaian.*.*.percobaan_2' => ['nullable', Rule::in(['', 'K', 'BK'])],
            'penilaian.*.*.percobaan_3' => ['nullable', Rule::in(['', 'K', 'BK'])],
        ]));

        $validSiswaIds = $pelatihan->siswas()
            ->pluck('id_siswa')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $touchedSiswaIds = [];

        foreach ($validated['penilaian'] as $rawSiswaId => $kriteriaEntries) {
            $siswaId = (int) $rawSiswaId;
            if (! in_array($siswaId, $validSiswaIds, true)) {
                throw ValidationException::withMessages([
                    'penilaian' => 'Terdapat peserta yang bukan merupakan siswa pelatihan ini.',
                ])->redirectTo($targetUrl);
            }

            foreach ($kriteriaEntries as $rawKriteriaId => $attempts) {
                $kriteriaId = (int) $rawKriteriaId;
                if (! in_array($kriteriaId, $validKriteriaIds, true)) {
                    throw ValidationException::withMessages([
                        'penilaian' => 'Terdapat Kriteria Unjuk Kerja (KUK) yang bukan milik unit ini.',
                    ])->redirectTo($targetUrl);
                }
            }

            $touchedSiswaIds[] = $siswaId;
        }

        $touchedSiswaIds = array_values(array_unique($touchedSiswaIds));
        $normalizeAttempt = fn (mixed $val): ?string => ($val === 'K' || $val === 'BK') ? $val : null;

        DB::transaction(function () use (
            $pelatihan,
            $kurikulum,
            $validated,
            $touchedSiswaIds,
            $validKriteriaIds,
            $normalizeAttempt,
            $auditLogger
        ): void {
            foreach ($validated['penilaian'] as $rawSiswaId => $kriteriaEntries) {
                $siswaId = (int) $rawSiswaId;
                foreach ($kriteriaEntries as $rawKriteriaId => $attempts) {
                    $kriteriaId = (int) $rawKriteriaId;

                    PenilaianKuk::updateOrCreate(
                        [
                            'id_kurikulum' => $kurikulum->id_kurikulum,
                            'id_siswa' => $siswaId,
                            'id_kriteria' => $kriteriaId,
                        ],
                        [
                            'id_pelatihan' => $pelatihan->id_pelatihan,
                            'percobaan_1' => $normalizeAttempt($attempts['percobaan_1'] ?? null),
                            'percobaan_2' => $normalizeAttempt($attempts['percobaan_2'] ?? null),
                            'percobaan_3' => $normalizeAttempt($attempts['percobaan_3'] ?? null),
                            'dinilai_oleh' => auth()->id(),
                        ]
                    );
                }
            }

            $siswas = Siswa::whereIn('id_siswa', $touchedSiswaIds)
                ->where('id_pelatihan', $pelatihan->id_pelatihan)
                ->get();

            $existingNotes = Penilaian::where('id_kurikulum', $kurikulum->id_kurikulum)
                ->whereIn('id_siswa', $touchedSiswaIds)
                ->pluck('catatan', 'id_siswa');

            foreach ($siswas as $siswa) {
                $kukRows = PenilaianKuk::where('id_kurikulum', $kurikulum->id_kurikulum)
                    ->where('id_siswa', $siswa->id_siswa)
                    ->whereIn('id_kriteria', $validKriteriaIds)
                    ->get()
                    ->keyBy('id_kriteria');

                $kompetenCount = 0;
                foreach ($validKriteriaIds as $kriteriaId) {
                    $row = $kukRows->get($kriteriaId);
                    if ($row !== null && $row->isKompeten()) {
                        $kompetenCount++;
                    }
                }

                $predikat = ($kompetenCount === count($validKriteriaIds))
                    ? Penilaian::STATUS_KOMPETEN
                    : Penilaian::STATUS_BELUM_KOMPETEN;

                $this->persistPenilaian(
                    $pelatihan,
                    $siswa,
                    $kurikulum->id_kurikulum,
                    $predikat,
                    $existingNotes->get($siswa->id_siswa),
                    $auditLogger
                );
            }

            $auditLogger->logIfActiveMode('penilaian_kuk.disimpan', $kurikulum, [
                'pelatihan_id' => $pelatihan->id_pelatihan,
                'jumlah_peserta' => count($touchedSiswaIds),
            ]);
        });

        $response = redirect()
            ->to($targetUrl)
            ->with('success', 'Matriks penilaian KUK dan status hasil akhir kompetensi unit berhasil disimpan.');

        if ($fromRoom) {
            $response->with('active_kuk_unit_id', $kurikulum->id_kurikulum);
        }

        return $response;
    }

    public function exportUnitPenilaianPdf(Pelatihan $pelatihan, Kurikulum $kurikulum)
    {
        $user = auth()->user();
        abort_if($user === null || ! $user->status_aktif, 403);
        abort_if((int) $kurikulum->id_pelatihan !== (int) $pelatihan->id_pelatihan, 404, 'Unit kompetensi tidak ditemukan pada pelatihan ini.');

        $pelatihan->load(['penanggungJawab', 'jadwals.instruktur']);
        $kurikulum->load('unitKompetensi.elemenKompetensis.kriteriaKerjas');

        $siswas = $pelatihan->siswas()
            ->with(['penilaians' => fn ($query) => $query->where('id_kurikulum', $kurikulum->id_kurikulum)])
            ->orderBy('nama')
            ->get();

        $penilaianBySiswa = [];
        foreach ($siswas as $siswa) {
            $penilaianBySiswa[$siswa->id_siswa] = $siswa->penilaians->first();
        }

        [$elemenList, $kriteriaList] = $this->buildUnitKukStructure($kurikulum);
        $penilaianKukByKey = $this->loadPenilaianKukMap($pelatihan->id_pelatihan, $kurikulum->id_kurikulum);

        $unitInstruction = $pelatihan->jadwals
            ->first(fn ($jadwal): bool => (int) $jadwal->id_kurikulum === (int) $kurikulum->id_kurikulum && $jadwal->instruktur !== null);
        $signer = $unitInstruction?->instruktur
            ?? $pelatihan->instrukturList()->first()
            ?? $pelatihan->penanggungJawab;

        $now = Carbon::now();
        $tanggalCetak = $now->format('d').' '.$this->indonesianMonthName($now).' '.$now->format('Y');

        $unitCode = $kurikulum->unitKompetensi?->kode_unit ?: ($kurikulum->kode_materi ?: 'UNIT-'.$kurikulum->id_kurikulum);
        $unitTitle = $kurikulum->unitKompetensi?->judul_unit ?? $kurikulum->nama_materi ?? '-';

        $rawPelatihanCode = (string) ($pelatihan->kode_pelatihan ?: 'pelatihan-'.$pelatihan->id_pelatihan);
        $safePelatihanCode = preg_replace('/[^A-Za-z0-9\-_]/', '-', $rawPelatihanCode) ?: 'pelatihan-'.$pelatihan->id_pelatihan;
        $safeUnitCode = preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) $unitCode) ?: 'unit-'.$kurikulum->id_kurikulum;
        $fileName = 'penilaian-'.$safePelatihanCode.'-'.$safeUnitCode.'.pdf';

        $pdf = Pdf::loadView('pelatihans.penilaian_pdf', [
            'pelatihan' => $pelatihan,
            'kurikulum' => $kurikulum,
            'unitCode' => $unitCode,
            'unitTitle' => $unitTitle,
            'siswas' => $siswas,
            'penilaianBySiswa' => $penilaianBySiswa,
            'elemenList' => $elemenList,
            'kriteriaList' => $kriteriaList,
            'penilaianKukByKey' => $penilaianKukByKey,
            'signerNama' => $signer?->nama_lengkap ?? '',
            'signerNip' => $signer?->nip ? 'NIP. '.$signer->nip : 'NIP. -',
            'tanggalCetak' => $tanggalCetak,
        ])->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    public static function buildUnitKukStructure(Kurikulum $kurikulum): array
    {
        $elemenList = collect();
        $kriteriaList = collect();

        $elemens = $kurikulum->unitKompetensi?->elemenKompetensis ?? collect();

        foreach ($elemens->values() as $ekIndex => $elemen) {
            $ekNumber = $ekIndex + 1;
            $kuks = collect();

            foreach ($elemen->kriteriaKerjas->values() as $kukIndex => $kriteria) {
                $kukItem = [
                    'id_kriteria' => (int) $kriteria->id_kriteria,
                    'kode' => $ekNumber.'.'.($kukIndex + 1),
                    'deskripsi' => (string) $kriteria->deskripsi,
                ];
                $kuks->push($kukItem);
                $kriteriaList->push($kukItem);
            }

            if ($kuks->isNotEmpty()) {
                $elemenList->push([
                    'id_elemen' => (int) $elemen->id_elemen,
                    'kode' => 'EK '.$ekNumber,
                    'nama_elemen' => (string) $elemen->nama_elemen,
                    'kuks' => $kuks,
                ]);
            }
        }

        return [$elemenList, $kriteriaList];
    }

    public static function loadPenilaianKukMap(int $pelatihanId, int $kurikulumId): array
    {
        $records = PenilaianKuk::where('id_pelatihan', $pelatihanId)
            ->where('id_kurikulum', $kurikulumId)
            ->get();

        $map = [];
        foreach ($records as $record) {
            $map[(int) $record->id_siswa][(int) $record->id_kriteria] = $record;
        }

        return $map;
    }

    private function indonesianMonthName(Carbon $date): string
    {
        return match ((int) $date->format('n')) {
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
            default => $date->format('F'),
        };
    }

    /**
     * Add student/participant to Pelatihan
     */
    private function validatedSiswaData(Request $request, string $redirectUrl, ?int $ignoreSiswaId = null): array
    {
        if (! $request->filled('telepon') && $request->filled('no_hp')) {
            $request->merge(['telepon' => $request->input('no_hp')]);
        }

        if (! $request->filled('instansi_asal')) {
            if ($request->filled('asal_instansi')) {
                $request->merge(['instansi_asal' => $request->input('asal_instansi')]);
            } elseif ($request->filled('asal_sekolah')) {
                $request->merge(['instansi_asal' => $request->input('asal_sekolah')]);
            }
        }

        $uniqueRule = Rule::unique('siswa', 'nomor_induk');
        if ($ignoreSiswaId !== null) {
            $uniqueRule = $uniqueRule->ignore($ignoreSiswaId, 'id_siswa');
        }

        return $this->withValidationRedirect($redirectUrl, fn () => $request->validate([
            'nomor_induk' => ['required', 'string', 'max:50', $uniqueRule],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'instansi_asal' => ['nullable', 'string', 'max:255'],
        ]));
    }

    private function siswaTabRedirect(Request $request, string $redirectUrl, string $message): RedirectResponse
    {
        $response = redirect()->to($redirectUrl)->with('success', $message);

        if ($request->boolean('manage_siswa')) {
            $response->with('manage_siswa', true);
        }

        return $response;
    }

    private function authorizeSiswaManagement(Pelatihan $pelatihan): void
    {
        $user = auth()->user();
        $canManage = $user !== null && Gate::allows('kelola-siswa', $pelatihan);
        $canGrade = $user !== null && Gate::allows('grade-siswa', $pelatihan);

        abort_unless($canManage || $canGrade, 403, 'Akses Ditolak: Anda tidak memiliki kewenangan untuk mengelola peserta pelatihan ini.');
    }

    public function storeSiswa(Request $request, Pelatihan $pelatihan, AuditLogger $auditLogger)
    {
        $this->authorizeSiswaManagement($pelatihan);

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'siswa'));
        $validated = $this->validatedSiswaData($request, $redirectUrl);

        $siswa = $pelatihan->siswas()->create($validated);

        $auditLogger->logIfActiveMode('siswa.didaftarkan', $siswa);

        return $this->siswaTabRedirect($request, $redirectUrl, 'Peserta pelatihan berhasil didaftarkan.');
    }

    public function updateSiswa(Request $request, Siswa $siswa, AuditLogger $auditLogger)
    {
        if ($siswa->pelatihan === null) {
            abort(403, 'Akses Ditolak: Pelatihan siswa tidak ditemukan.');
        }

        $pelatihan = $siswa->pelatihan;
        $this->authorizeSiswaManagement($pelatihan);

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'siswa'));
        $validated = $this->validatedSiswaData($request, $redirectUrl, $siswa->id_siswa);

        $siswa->update($validated);
        Penilaian::where('id_siswa', $siswa->id_siswa)->update(['nama_peserta' => $validated['nama']]);

        $auditLogger->logIfActiveMode('siswa.diubah', $siswa);

        return $this->siswaTabRedirect($request, $redirectUrl, 'Data siswa berhasil diperbarui.');
    }

    public function destroySiswa(Request $request, Siswa $siswa, AuditLogger $auditLogger)
    {
        if ($siswa->pelatihan === null) {
            abort(403, 'Akses Ditolak: Pelatihan siswa tidak ditemukan.');
        }

        $pelatihan = $siswa->pelatihan;
        $this->authorizeSiswaManagement($pelatihan);

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'siswa'));

        $auditLogger->logIfActiveMode('siswa.dihapus', $siswa);

        $siswa->delete();

        return $this->siswaTabRedirect($request, $redirectUrl, 'Data siswa berhasil dihapus.');
    }

    /**
     * Instruktur gives grade to student.
     */
    public function storeOrUpdate(Request $request, Siswa $siswa, AuditLogger $auditLogger)
    {
        $pelatihan = $siswa->pelatihan;
        abort_if($pelatihan === null, 404, 'Pelatihan tidak ditemukan.');

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'siswa'));

        if ($rejection = $this->authorizeGrading($pelatihan, $redirectUrl)) {
            return $rejection;
        }

        $rawStatus = $request->input('status', $request->input('status_kompetensi'));
        $request->merge(['status_kompetensi' => $rawStatus]);

        $validated = $this->withValidationRedirect($redirectUrl, fn () => $request->validate([
            'kurikulum_id' => [
                'required',
                Rule::exists('kurikulum', 'id_kurikulum')->where('id_pelatihan', $siswa->id_pelatihan),
            ],
            'status_kompetensi' => [
                'required',
                Rule::in(['K', 'BK', 'Kompeten', 'Belum Kompeten']),
            ],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]));

        $predikat = Penilaian::normalizePredikat($validated['status_kompetensi']);

        $this->persistPenilaian(
            $pelatihan,
            $siswa,
            (int) $validated['kurikulum_id'],
            $predikat,
            $validated['catatan'] ?? null,
            $auditLogger
        );

        $kodeStatus = $predikat === Penilaian::STATUS_KOMPETEN ? 'K' : 'BK';

        return $this->siswaTabRedirect(
            $request,
            $redirectUrl,
            'Status kompetensi siswa '.$siswa->nama.' berhasil disimpan oleh Instruktur ('.$kodeStatus.' — '.$predikat.').'
        );
    }

    private function authorizeGrading(Pelatihan $pelatihan, ?string $redirectUrl = null): ?RedirectResponse
    {
        Gate::authorize('grade-siswa', $pelatihan);

        $user = auth()->user();

        if ($user !== null && $pelatihan->hasActiveTimAssignment($user)) {
            return null;
        }

        $pelatihan->loadMissing('jadwals.instruktur');

        if ($pelatihan->isInstrukturDua($user)) {
            $response = $redirectUrl !== null ? redirect()->to($redirectUrl) : back();

            return $response->with('error', 'Akses Ditolak: Anda terdaftar sebagai Instruktur 2 (Mode Lihat). Input dan perubahan nilai hanya dapat dilakukan oleh Instruktur 1.');
        }

        if (! $pelatihan->canGradeBy($user)) {
            abort(403, 'Akses Ditolak: Hanya Instruktur 1 pada pelatihan ini yang berhak memberikan atau mengubah penilaian siswa.');
        }

        return null;
    }

    private function persistPenilaian(
        Pelatihan $pelatihan,
        Siswa $siswa,
        int $kurikulumId,
        string $predikat,
        ?string $catatan,
        AuditLogger $auditLogger
    ): Penilaian {
        $penilaian = Penilaian::updateOrCreate(
            [
                'id_siswa' => $siswa->id_siswa,
                'id_kurikulum' => $kurikulumId,
            ],
            [
                'id_pelatihan' => $pelatihan->id_pelatihan,
                'nama_peserta' => $siswa->nama,
                'id_instruktur' => auth()->id(),
                'nilai_teori' => 0,
                'nilai_praktek' => 0,
                'nilai_sikap' => 0,
                'nilai_akhir' => 0,
                'predikat' => $predikat,
                'catatan' => $catatan,
            ]
        );

        $auditLogger->logIfActiveMode('penilaian.disimpan', $penilaian);

        return $penilaian;
    }
}
