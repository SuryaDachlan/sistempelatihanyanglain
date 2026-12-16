<?php

namespace App\Http\Controllers;

use App\Models\BarangPelatihan;
use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Support\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BarangController extends Controller
{
    protected function checkTimPermission(Pelatihan $pelatihan): void
    {
        Gate::authorize('kelola-barang', $pelatihan);
    }

    protected function buildPayload(array $validated, ?Kurikulum $kurikulum = null, bool $includeKurikulum = false): array
    {
        $payload = [
            'nama_bahan_baku' => $validated['nama_barang'],
            'kategori' => $validated['kategori'],
            'jumlah_pakai' => $validated['jumlah'],
            'satuan' => $validated['satuan'],
            'spesifikasi' => $validated['spesifikasi'] ?? null,
            'status' => $validated['status'],
            'keterangan' => $validated['keterangan'] ?? null,
        ];

        if ($includeKurikulum) {
            $payload['id_kurikulum'] = $kurikulum?->id_kurikulum;
            $payload['id_uk'] = $kurikulum?->id_uk;
        }

        return $payload;
    }

    private function resolveKurikulumForPelatihan(Pelatihan $pelatihan, mixed $kurikulumId): ?Kurikulum
    {
        if ($kurikulumId === null || $kurikulumId === '') {
            return null;
        }

        $kurikulum = Kurikulum::whereKey((int) $kurikulumId)
            ->where('id_pelatihan', $pelatihan->id_pelatihan)
            ->first();

        abort_if($kurikulum === null, 404, 'Unit kompetensi tidak ditemukan pada pelatihan ini.');

        return $kurikulum;
    }

    private function resolveBarangRedirectUrl(Request $request, Pelatihan $pelatihan, ?BarangPelatihan $barang = null): string
    {
        $context = $request->input('redirect_context');
        if ($context === 'pelatihan') {
            return $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'barang'));
        }

        $refererPath = (string) parse_url((string) $request->headers->get('referer', ''), PHP_URL_PATH);
        $refererUnitId = null;
        if ($refererPath !== '' && preg_match('#/pelatihans/\d+/unit/(\d+)$#', $refererPath, $matches) === 1) {
            $refererUnitId = (int) $matches[1];
        }

        if ($context === 'unit' || $refererUnitId !== null) {
            $unitId = $request->input('redirect_kurikulum_id')
                ?? $refererUnitId
                ?? $request->input('id_kurikulum')
                ?? $barang?->id_kurikulum;

            if ($unitId !== null && $unitId !== '' && ctype_digit((string) $unitId)) {
                $targetUnit = Kurikulum::whereKey((int) $unitId)
                    ->where('id_pelatihan', $pelatihan->id_pelatihan)
                    ->first();

                if ($targetUnit !== null) {
                    return route('pelatihans.units.show', [$pelatihan, $targetUnit]);
                }
            }
        }

        return $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'barang'));
    }

    public function store(Request $request, Pelatihan $pelatihan, AuditLogger $auditLogger)
    {
        $this->checkTimPermission($pelatihan);

        $redirectUrl = $this->resolveBarangRedirectUrl($request, $pelatihan);

        $validated = $this->withValidationRedirect($redirectUrl, fn () => $request->validate([
            'id_kurikulum' => ['nullable', 'integer'],
            'nama_barang' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'in:alat,bahan_habis_pakai,atk,sarana'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'satuan' => ['required', 'string', 'max:50'],
            'spesifikasi' => ['nullable', 'string'],
            'status' => ['required', 'in:diajukan,disetujui,tersedia'],
            'keterangan' => ['nullable', 'string'],
        ]));

        $kurikulum = $this->resolveKurikulumForPelatihan($pelatihan, $validated['id_kurikulum'] ?? null);

        $payload = $this->buildPayload($validated, $kurikulum, $kurikulum !== null);

        $barang = $pelatihan->barangs()->create($payload);

        $auditLogger->logIfActiveMode('barang.dibuat', $barang);

        return redirect()->to($redirectUrl)->with('success', 'Barang/logistik berhasil dicatat ke dalam list penggunaan barang oleh pengelola pelatihan.');
    }

    public function update(Request $request, BarangPelatihan $barang, AuditLogger $auditLogger)
    {
        $pelatihan = $barang->pelatihan;
        abort_if($pelatihan === null, 404, 'Pelatihan tidak ditemukan.');

        $this->checkTimPermission($pelatihan);

        $redirectUrl = $this->resolveBarangRedirectUrl($request, $pelatihan, $barang);

        $validated = $this->withValidationRedirect($redirectUrl, fn () => $request->validate([
            'id_kurikulum' => ['nullable', 'integer'],
            'nama_barang' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'in:alat,bahan_habis_pakai,atk,sarana'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'satuan' => ['required', 'string', 'max:50'],
            'spesifikasi' => ['nullable', 'string'],
            'status' => ['required', 'in:diajukan,disetujui,tersedia'],
            'keterangan' => ['nullable', 'string'],
        ]));

        $hasKurikulumInput = $request->has('id_kurikulum');
        $kurikulum = $hasKurikulumInput
            ? $this->resolveKurikulumForPelatihan($pelatihan, $validated['id_kurikulum'] ?? null)
            : null;

        $payload = $this->buildPayload($validated, $kurikulum, $hasKurikulumInput);

        $barang->update($payload);

        $auditLogger->logIfActiveMode('barang.diubah', $barang);

        return redirect()->to($redirectUrl)->with('success', 'Data penggunaan barang berhasil diperbarui oleh pengelola pelatihan.');
    }

    public function destroy(Request $request, BarangPelatihan $barang, AuditLogger $auditLogger)
    {
        $pelatihan = $barang->pelatihan;
        abort_if($pelatihan === null, 404, 'Pelatihan tidak ditemukan.');

        $this->checkTimPermission($pelatihan);

        $redirectUrl = $this->resolveBarangRedirectUrl($request, $pelatihan, $barang);

        $auditLogger->logIfActiveMode('barang.dihapus', $barang);

        $barang->delete();

        return redirect()->to($redirectUrl)->with('success', 'Barang berhasil dihapus dari daftar kebutuhan pelatihan.');
    }

    public function exportCsv(Pelatihan $pelatihan): StreamedResponse
    {
        $user = auth()->user();
        abort_if($user === null || ! $user->status_aktif, 403);

        $barangs = $pelatihan->barangs()
            ->with(['kurikulum.unitKompetensi'])
            ->orderBy('id_kurikulum')
            ->orderBy('id_bahan')
            ->get();

        $rawCode = (string) ($pelatihan->kode_pelatihan ?: 'pelatihan-'.$pelatihan->id_pelatihan);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '-', $rawCode) ?: 'pelatihan-'.$pelatihan->id_pelatihan;
        $fileName = 'barang-'.$safeCode.'.csv';

        return response()->streamDownload(function () use ($pelatihan, $barangs) {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Kode Pelatihan',
                'Nama Pelatihan',
                'Kode Unit',
                'Unit Kompetensi (Matkul)',
                'Nama Barang',
                'Jumlah',
                'Satuan',
                'Keterangan',
            ]);

            foreach ($barangs as $barang) {
                $kodeUnit = $barang->kurikulum?->unitKompetensi?->kode_unit
                    ?? $barang->kurikulum?->kode_materi
                    ?? '-';
                $namaUnit = $barang->kurikulum?->unitKompetensi?->judul_unit
                    ?? $barang->kurikulum?->nama_materi
                    ?? 'Umum / Tanpa Unit';

                fputcsv($handle, [
                    $this->sanitizeCsvCell($pelatihan->kode_pelatihan ?? '-'),
                    $this->sanitizeCsvCell($pelatihan->nama_pelatihan ?? '-'),
                    $this->sanitizeCsvCell($kodeUnit),
                    $this->sanitizeCsvCell($namaUnit),
                    $this->sanitizeCsvCell($barang->nama_bahan_baku),
                    (string) ($barang->jumlah_pakai ?? 0),
                    $this->sanitizeCsvCell($barang->satuan ?? '-'),
                    $this->sanitizeCsvCell($barang->keterangan ?? $barang->spesifikasi ?? '-'),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Pelatihan $pelatihan)
    {
        $user = auth()->user();
        abort_if($user === null || ! $user->status_aktif, 403);

        $pelatihan->load([
            'kejuruan',
            'kurikulums.unitKompetensi',
            'jadwals.instruktur',
        ]);

        $allBarangs = $pelatihan->barangs()
            ->with(['kurikulum.unitKompetensi'])
            ->orderBy('id_kurikulum')
            ->orderBy('id_bahan')
            ->get();

        $pages = [];
        $barangsByKurikulum = $allBarangs->groupBy(fn (BarangPelatihan $barang): string => (string) ($barang->id_kurikulum ?? 'none'));

        foreach ($pelatihan->kurikulums as $kurikulum) {
            $unitBarangs = $barangsByKurikulum->get((string) $kurikulum->id_kurikulum, collect());
            if ($unitBarangs->isEmpty()) {
                continue;
            }

            $unitCode = $kurikulum->unitKompetensi?->kode_unit ?: ($kurikulum->kode_materi ?: '');
            $unitName = $kurikulum->unitKompetensi?->judul_unit ?? $kurikulum->nama_materi ?? '-';
            $unitLabel = trim(($unitCode !== '' ? $unitCode.' - ' : '').$unitName);

            $pages[] = [
                'unit_label' => $unitLabel,
                'barangs' => $unitBarangs,
                'instruktur_nama' => $this->resolveUnitInstructorName($pelatihan, $kurikulum->id_kurikulum),
            ];
        }

        $tanpaUnit = $barangsByKurikulum->get('none', collect());
        if ($tanpaUnit->isNotEmpty()) {
            $pages[] = [
                'unit_label' => 'Umum / Tanpa Unit Kompetensi',
                'barangs' => $tanpaUnit,
                'instruktur_nama' => $this->resolveUnitInstructorName($pelatihan, null),
            ];
        }

        if ($pages === []) {
            $pages[] = [
                'unit_label' => 'Umum / Tanpa Unit Kompetensi',
                'barangs' => collect(),
                'instruktur_nama' => $this->resolveUnitInstructorName($pelatihan, null),
            ];
        }

        $rawCode = (string) ($pelatihan->kode_pelatihan ?: 'pelatihan-'.$pelatihan->id_pelatihan);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '-', $rawCode) ?: 'pelatihan-'.$pelatihan->id_pelatihan;

        return $this->renderBarangPdf($pelatihan, $pages, 'daftar-bahan-'.$safeCode.'.pdf');
    }

    public function exportUnitPdf(Pelatihan $pelatihan, Kurikulum $kurikulum)
    {
        $user = auth()->user();
        abort_if($user === null || ! $user->status_aktif, 403);
        abort_if((int) $kurikulum->id_pelatihan !== (int) $pelatihan->id_pelatihan, 404, 'Unit kompetensi tidak ditemukan pada pelatihan ini.');

        $pelatihan->load(['kejuruan', 'jadwals.instruktur']);
        $kurikulum->load('unitKompetensi');

        $unitBarangs = $pelatihan->barangs()
            ->where('id_kurikulum', $kurikulum->id_kurikulum)
            ->orderBy('id_bahan')
            ->get();

        $unitCode = $kurikulum->unitKompetensi?->kode_unit ?: ($kurikulum->kode_materi ?: '');
        $unitName = $kurikulum->unitKompetensi?->judul_unit ?? $kurikulum->nama_materi ?? '-';
        $unitLabel = trim(($unitCode !== '' ? $unitCode.' - ' : '').$unitName);

        $pages = [
            [
                'unit_label' => $unitLabel,
                'barangs' => $unitBarangs,
                'instruktur_nama' => $this->resolveUnitInstructorName($pelatihan, $kurikulum->id_kurikulum),
            ],
        ];

        $rawCode = (string) ($pelatihan->kode_pelatihan ?: 'pelatihan-'.$pelatihan->id_pelatihan);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '-', $rawCode) ?: 'pelatihan-'.$pelatihan->id_pelatihan;
        $rawUnit = (string) ($unitCode ?: 'unit-'.$kurikulum->id_kurikulum);
        $safeUnit = preg_replace('/[^A-Za-z0-9\-_]/', '-', $rawUnit) ?: 'unit-'.$kurikulum->id_kurikulum;

        return $this->renderBarangPdf($pelatihan, $pages, 'daftar-bahan-'.$safeCode.'-'.$safeUnit.'.pdf');
    }

    private function renderBarangPdf(Pelatihan $pelatihan, array $pages, string $fileName)
    {
        $now = Carbon::now();
        $tanggalCetak = $now->format('d').' '.$this->indonesianMonthName($now).' '.$now->format('Y');

        $pdf = Pdf::loadView('pelatihans.barang_pdf', [
            'pelatihan' => $pelatihan,
            'kejuruanNama' => strtoupper((string) ($pelatihan->kejuruan?->nama_kejuruan ?? '-')),
            'pages' => $pages,
            'tanggalCetak' => $tanggalCetak,
        ])->setPaper('a4', 'portrait');

        return $pdf->download($fileName);
    }

    private function resolveUnitInstructorName(Pelatihan $pelatihan, ?int $kurikulumId): string
    {
        if ($kurikulumId !== null) {
            $match = $pelatihan->jadwals
                ->first(fn ($jadwal): bool => (int) $jadwal->id_kurikulum === $kurikulumId && $jadwal->instruktur !== null);

            if ($match && $match->instruktur) {
                return $match->instruktur->nama_lengkap;
            }
        }

        $first = $pelatihan->instrukturList()->first();

        return $first ? $first->nama_lengkap : '';
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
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
