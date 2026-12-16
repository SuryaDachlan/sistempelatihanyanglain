<?php

namespace App\Http\Controllers;

use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\UnitKompetensi;
use App\Models\User;
use App\Support\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class KurikulumController extends Controller
{
    /**
     * Otorisasi melalui Gate/AccessResolver: role utama atau penugasan aktif.
     */
    protected function checkTimPermission(Pelatihan $pelatihan): void
    {
        Gate::authorize('kelola-kurikulum', $pelatihan);
    }

    public static function prepareKurikulumSummary(Pelatihan $pelatihan, ?Collection $instrukturByKurikulum = null): array
    {
        $groups = [
            Kurikulum::KELOMPOK_UNIT_KOMPETENSI => [],
            Kurikulum::KELOMPOK_NON_UNIT_KOMPETENSI => [],
            Kurikulum::KELOMPOK_OJT => [],
        ];

        $totals = [
            Kurikulum::KELOMPOK_UNIT_KOMPETENSI => ['t' => 0, 'p' => 0, 'total' => 0],
            Kurikulum::KELOMPOK_NON_UNIT_KOMPETENSI => ['t' => 0, 'p' => 0, 'total' => 0],
            Kurikulum::KELOMPOK_OJT => ['t' => 0, 'p' => 0, 'total' => 0],
            'grand' => ['t' => 0, 'p' => 0, 'total' => 0],
        ];

        foreach ($pelatihan->kurikulums as $kuri) {
            $kelompok = $kuri->effectiveKelompok();
            $teori = (int) ($kuri->teori_jam ?? 0);
            $praktek = (int) ($kuri->praktek_jam ?? 0);
            $total = (int) ($kuri->total_jam ?? ($teori + $praktek));
            $unitNama = $kuri->unitKompetensi?->nama_uk ?? $kuri->nama_materi ?? '-';
            $unitKode = $kuri->unitKompetensi?->kode_unit ?? $kuri->kode_materi ?? '-';

            $groups[$kelompok][] = [
                'model' => $kuri,
                'unit_nama' => $unitNama,
                'kode_unit' => $unitKode,
                'instruktur_nama' => $kuri->resolvedInstrukturName($instrukturByKurikulum),
                'teori_jam' => $teori,
                'praktek_jam' => $praktek,
                'total_jam' => $total,
            ];

            $totals[$kelompok]['t'] += $teori;
            $totals[$kelompok]['p'] += $praktek;
            $totals[$kelompok]['total'] += $total;

            $totals['grand']['t'] += $teori;
            $totals['grand']['p'] += $praktek;
            $totals['grand']['total'] += $total;
        }

        return [
            'groups' => $groups,
            'totals' => $totals,
        ];
    }

    private function validatedKurikulumData(Request $request, Pelatihan $pelatihan): array
    {
        if (! $request->filled('unit_kompetensi_id') && $request->filled('id_unit')) {
            $request->merge(['unit_kompetensi_id' => $request->input('id_unit')]);
        }

        if (! $request->has('teori_jam') && $request->has('jp_teori')) {
            $request->merge(['teori_jam' => $request->input('jp_teori')]);
        }

        if (! $request->has('praktek_jam') && $request->has('jp_praktik')) {
            $request->merge(['praktek_jam' => $request->input('jp_praktik')]);
        }

        if (! $request->has('total_jam') && $request->has('total_jp')) {
            $request->merge(['total_jam' => $request->input('total_jp')]);
        }

        $kelompok = $request->input('kelompok');
        if (! is_string($kelompok) || $kelompok === '') {
            $kelompok = Kurikulum::KELOMPOK_UNIT_KOMPETENSI;
            $request->merge(['kelompok' => $kelompok]);
        }

        $unitRule = $pelatihan->id_skkni !== null
            ? Rule::exists('unit_kompetensi', 'id_uk')->where('id_skkni', $pelatihan->id_skkni)
            : 'exists:unit_kompetensi,id_uk';

        if ($kelompok === Kurikulum::KELOMPOK_UNIT_KOMPETENSI && $request->filled('unit_kompetensi_id')) {
            $selectedUnit = UnitKompetensi::find($request->input('unit_kompetensi_id'));
            if ($selectedUnit !== null) {
                if (! $request->filled('kode_materi') && ! $request->exists('kode_materi')) {
                    $request->merge(['kode_materi' => $selectedUnit->kode_unit ?? '-']);
                }
                if (! $request->filled('nama_materi') && ! $request->exists('nama_materi')) {
                    $request->merge(['nama_materi' => $selectedUnit->nama_uk]);
                }
            }
        }

        $validated = $request->validate([
            'kelompok' => ['required', Rule::in(Kurikulum::KELOMPOKS)],
            'unit_kompetensi_id' => ['nullable', $unitRule],
            'kode_materi' => ['required', 'string', 'max:50'],
            'nama_materi' => ['required', 'string', 'max:255'],
            'id_instruktur' => [
                'nullable',
                Rule::exists('users', 'id_user')
                    ->where('status_aktif', true)
                    ->whereNot('role', 'Super Admin'),
            ],
            'id_instruktur_2' => [
                'nullable',
                Rule::exists('users', 'id_user')
                    ->where('status_aktif', true)
                    ->whereNot('role', 'Super Admin'),
            ],
            'nama_instruktur' => ['nullable', 'string', 'max:255'],
            'nama_instruktur_2' => ['nullable', 'string', 'max:255'],
            'teori_jam' => ['nullable', 'integer', 'min:0'],
            'praktek_jam' => ['nullable', 'integer', 'min:0'],
            'total_jam' => ['nullable', 'integer', 'min:0'],
            'pokok_bahasan' => ['nullable', 'string'],
        ]);

        $teori = (int) ($validated['teori_jam'] ?? 0);
        $praktek = (int) ($validated['praktek_jam'] ?? 0);
        $total = ($teori + $praktek > 0)
            ? ($teori + $praktek)
            : (int) ($validated['total_jam'] ?? 0);

        $namaInstruktur = trim((string) ($validated['nama_instruktur'] ?? ''));
        $instrukturId = isset($validated['id_instruktur']) && $validated['id_instruktur'] !== ''
            ? (int) $validated['id_instruktur']
            : null;
        if ($namaInstruktur === '' && $instrukturId !== null) {
            $namaInstruktur = (string) (User::whereKey($instrukturId)->value('nama_lengkap') ?? '');
        }

        $namaInstruktur2 = trim((string) ($validated['nama_instruktur_2'] ?? ''));
        $instrukturId2 = isset($validated['id_instruktur_2']) && $validated['id_instruktur_2'] !== ''
            ? (int) $validated['id_instruktur_2']
            : null;
        if ($namaInstruktur2 === '' && $instrukturId2 !== null) {
            $namaInstruktur2 = (string) (User::whereKey($instrukturId2)->value('nama_lengkap') ?? '');
        }

        $unitId = $validated['kelompok'] === Kurikulum::KELOMPOK_UNIT_KOMPETENSI
            ? ($validated['unit_kompetensi_id'] ?? null)
            : null;

        return [
            'id_uk' => $unitId,
            'kelompok' => $validated['kelompok'],
            'id_instruktur' => $instrukturId,
            'id_instruktur_2' => $instrukturId2,
            'nama_instruktur' => $namaInstruktur !== '' ? $namaInstruktur : null,
            'nama_instruktur_2' => $namaInstruktur2 !== '' ? $namaInstruktur2 : null,
            'kode_materi' => $validated['kode_materi'],
            'nama_materi' => $validated['nama_materi'],
            'teori_jam' => $teori,
            'praktek_jam' => $praktek,
            'total_jam' => $total,
            'uraian_materi' => $validated['pokok_bahasan'] ?? '',
        ];
    }

    public function updateInfo(Request $request, Pelatihan $pelatihan, AuditLogger $auditLogger)
    {
        $this->checkTimPermission($pelatihan);

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'kurikulum'));

        $validated = $this->withValidationRedirect($redirectUrl, fn () => $request->validate([
            'kualifikasi_jenjang' => ['nullable', 'string', 'max:150'],
            'tahap' => ['nullable', 'string', 'max:100'],
            'jenis_pendanaan' => ['nullable', Rule::in(['APBD', 'APBN', 'Mandiri'])],
            'tahun_anggaran' => ['nullable', 'string', 'max:20'],
        ]));

        $pelatihan->update([
            'kualifikasi_jenjang' => trim((string) ($validated['kualifikasi_jenjang'] ?? '')) !== ''
                ? trim((string) $validated['kualifikasi_jenjang'])
                : '-',
            'tahap' => $validated['tahap'] ?? null,
            'jenis_pendanaan' => $validated['jenis_pendanaan'] ?? null,
            'tahun_anggaran' => $validated['tahun_anggaran'] ?? null,
        ]);

        $auditLogger->logIfActiveMode('pelatihan.kurikulum-info-diubah', $pelatihan);

        return redirect()->to($redirectUrl)->with('success', 'Informasi dokumen kurikulum berhasil diperbarui.');
    }

    public function store(Request $request, Pelatihan $pelatihan, AuditLogger $auditLogger)
    {
        $this->checkTimPermission($pelatihan);

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'kurikulum'));
        $payload = $this->withValidationRedirect($redirectUrl, fn () => $this->validatedKurikulumData($request, $pelatihan));
        $payload['created_by'] = auth()->id();

        $kurikulum = $pelatihan->kurikulums()->create($payload);

        $auditLogger->logIfActiveMode('kurikulum.dibuat', $kurikulum);

        return redirect()->to($redirectUrl)->with('success', 'Materi kurikulum berhasil dirumuskan dan ditambahkan oleh pengelola pelatihan.');
    }

    public function update(Request $request, Kurikulum $kurikulum, AuditLogger $auditLogger)
    {
        $pelatihan = $kurikulum->pelatihan;
        abort_if($pelatihan === null, 404, 'Pelatihan tidak ditemukan.');

        $this->checkTimPermission($pelatihan);

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'kurikulum'));
        $payload = $this->withValidationRedirect($redirectUrl, fn () => $this->validatedKurikulumData($request, $pelatihan));

        $kurikulum->update($payload);

        $auditLogger->logIfActiveMode('kurikulum.diubah', $kurikulum);

        return redirect()->to($redirectUrl)->with('success', 'Kurikulum berhasil diperbarui oleh pengelola pelatihan.');
    }

    public function destroy(Request $request, Kurikulum $kurikulum, AuditLogger $auditLogger)
    {
        $pelatihan = $kurikulum->pelatihan;
        abort_if($pelatihan === null, 404, 'Pelatihan tidak ditemukan.');

        $this->checkTimPermission($pelatihan);

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'kurikulum'));

        $auditLogger->logIfActiveMode('kurikulum.dihapus', $kurikulum);

        $kurikulum->delete();

        return redirect()->to($redirectUrl)->with('success', 'Materi kurikulum berhasil dihapus.');
    }

    public function exportPdf(Pelatihan $pelatihan)
    {
        $user = auth()->user();
        abort_if($user === null || ! $user->status_aktif, 403);

        $pelatihan->load([
            'kejuruan',
            'skkni',
            'penanggungJawab',
            'kurikulums.unitKompetensi',
            'kurikulums.instruktur',
            'jadwals.instruktur',
        ]);

        if ($pelatihan->kurikulums->isEmpty()) {
            return redirect()
                ->to($this->pelatihanTabUrl($pelatihan, 'kurikulum'))
                ->with('error', 'Belum ada data kurikulum untuk diunduh.');
        }

        $instrukturByKurikulum = $pelatihan->jadwals
            ->filter(fn ($jadwal): bool => $jadwal->id_kurikulum !== null && $jadwal->instruktur !== null)
            ->groupBy('id_kurikulum')
            ->map(fn ($jadwals): string => $jadwals->pluck('instruktur.nama_lengkap')->unique()->implode(', '));

        $summary = self::prepareKurikulumSummary($pelatihan, $instrukturByKurikulum);

        $now = Carbon::now();
        $tanggalCetak = $now->format('d').' '.$this->indonesianMonthName($now).' '.$now->format('Y');
        $tahunLabel = $pelatihan->tahun_anggaran ?: ($pelatihan->tanggal_mulai?->format('Y') ?? $now->format('Y'));
        $pendanaanParts = array_filter([
            $pelatihan->jenis_pendanaan,
            $pelatihan->tahun_anggaran,
        ]);
        $pendanaanLabel = $pendanaanParts !== [] ? implode(' ', $pendanaanParts) : '-';

        $pjNama = $pelatihan->penanggungJawab?->nama_lengkap ?? '-';
        $pjNip = $pelatihan->penanggungJawab?->nip ? 'NIP. '.$pelatihan->penanggungJawab->nip : 'NIP. -';

        $rawCode = (string) ($pelatihan->kode_pelatihan ?: 'pelatihan-'.$pelatihan->id_pelatihan);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '-', $rawCode) ?: 'pelatihan-'.$pelatihan->id_pelatihan;
        $fileName = 'kurikulum-'.$safeCode.'.pdf';

        $pdf = Pdf::loadView('pelatihans.kurikulum_pdf', [
            'pelatihan' => $pelatihan,
            'groups' => $summary['groups'],
            'totals' => $summary['totals'],
            'kejuruanNama' => $pelatihan->kejuruan?->nama_kejuruan ?? '-',
            'kualifikasiJenjang' => $pelatihan->kualifikasi_jenjang ?: '-',
            'tahapLabel' => $pelatihan->tahap,
            'pendanaanLabel' => $pendanaanLabel,
            'tahunLabel' => $tahunLabel,
            'tanggalCetak' => $tanggalCetak,
            'pjNama' => $pjNama,
            'pjNip' => $pjNip,
        ])->setPaper('a4', 'portrait');

        return $pdf->download($fileName);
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
}
