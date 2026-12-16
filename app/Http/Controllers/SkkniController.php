<?php

namespace App\Http\Controllers;

use App\Models\Kejuruan;
use App\Models\Skkni;
use App\Models\UnitKompetensi;
use App\Support\UnitKompetensiTemplateParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SkkniController extends Controller
{
    private function userIsSuperAdmin($user = null): bool
    {
        $user = $user ?? Auth::user();

        return $user !== null && Gate::forUser($user)->allows('manage-skkni');
    }

    public function index(Request $request)
    {
        $query = Skkni::with(['kejuruan', 'creator', 'approver', 'unitKompetensis']);

        if ($request->filled('kejuruan_id')) {
            $query->where('id_kejuruan', $request->kejuruan_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $this->escapeLike((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nomor_skkni', 'like', "%{$search}%")
                    ->orWhere('tentang', 'like', "%{$search}%");
            });
        }

        $skknis = $query->latest()->paginate(10);
        $kejuruans = Kejuruan::orderBy('nama_kejuruan')->get();

        return view('skknis.index', compact('skknis', 'kejuruans'));
    }

    public function manajemenAll(Request $request)
    {
        $user = Auth::user();

        if ($user === null || (! $user->isManajemen() && ! $user->isSuperAdmin())) {
            abort(403, 'Akses Ditolak: Halaman ini hanya untuk role Manajemen dan Super Admin.');
        }

        $allowedStatuses = ['berlaku', 'tidak berlaku', 'draft'];

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in($allowedStatuses)],
        ]);

        $query = Skkni::with(['kejuruan'])
            ->withCount('unitKompetensis');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['search'])) {
            $search = $this->escapeLike($validated['search']);
            $query->where(function ($q) use ($search) {
                $q->where('nomor_skkni', 'like', "%{$search}%")
                    ->orWhere('tentang', 'like', "%{$search}%");
            });
        }

        $skknis = $query->orderByDesc('tahun')
            ->latest('id_skkni')
            ->paginate(15)
            ->withQueryString();

        $statusCounts = Skkni::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusSummary = [
            'total' => (int) $statusCounts->sum(),
            'berlaku' => (int) ($statusCounts['berlaku'] ?? 0),
            'tidak berlaku' => (int) ($statusCounts['tidak berlaku'] ?? 0),
            'draft' => (int) ($statusCounts['draft'] ?? 0),
        ];

        return view('skknis.manajemen_all', compact('skknis', 'statusSummary', 'allowedStatuses'));
    }

    public function show(Skkni $skkni)
    {
        $skkni->load(['kejuruan', 'creator', 'approver', 'unitKompetensis']);
        $kejuruans = Kejuruan::orderBy('nama_kejuruan')->get();

        return view('skknis.show', compact('skkni', 'kejuruans'));
    }

    /**
     * Halaman isi unit kompetensi: elemen kompetensi & kriteria unjuk kerja.
     */
    public function showUnitKompetensi(UnitKompetensi $unitKompetensi)
    {
        $unitKompetensi->load([
            'skkni',
            'elemenKompetensis.kriteriaKerjas',
        ]);

        return view('skknis.units.show', compact('unitKompetensi'));
    }

    /**
     * Unduh contoh template Excel untuk impor elemen kompetensi.
     */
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

    /**
     * Hanya Superadmin yang dapat menambahkan SKKNI.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        if (! $this->userIsSuperAdmin($user)) {
            abort(403, 'Akses Ditolak: Hanya Superadmin yang berhak menambahkan SKKNI.');
        }

        $validated = $request->validate([
            'kejuruan_id' => ['required', 'exists:kejuruan,id_kejuruan'],
            'nomor_skkni' => ['required', 'string', 'max:100'],
            'judul' => ['required', 'string', 'max:255'],
            'tahun' => ['required', 'integer', 'min:1990', 'max:'.(date('Y') + 5)],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $skkni = Skkni::create([
            'id_kejuruan' => $validated['kejuruan_id'],
            'nomor_skkni' => $validated['nomor_skkni'],
            'tentang' => $validated['judul'],
            'tahun' => $validated['tahun'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'masih_berlaku' => 'Berlaku',
            'status' => 'berlaku',
            'created_by' => $user->id_user,
            'approved_by' => $user->id_user,
        ]);

        return redirect()
            ->route('skknis.show', $skkni)
            ->with('success', 'SKKNI berhasil ditambahkan dan berlaku.');
    }

    /**
     * ONLY Superadmin can edit SKKNI.
     */
    public function update(Request $request, Skkni $skkni)
    {
        $user = Auth::user();

        if (! $this->userIsSuperAdmin($user)) {
            abort(403, 'Akses Ditolak: Sesuai aturan sistem, HANYA Superadmin yang berhak mengedit SKKNI.');
        }

        $validated = $request->validate([
            'kejuruan_id' => ['required', 'exists:kejuruan,id_kejuruan'],
            'nomor_skkni' => ['required', 'string', 'max:100'],
            'judul' => ['required', 'string', 'max:255'],
            'tahun' => ['required', 'integer', 'min:1990', 'max:'.(date('Y') + 5)],
            'status' => ['required', 'in:draft,berlaku,tidak berlaku'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $data = [
            'id_kejuruan' => $validated['kejuruan_id'],
            'nomor_skkni' => $validated['nomor_skkni'],
            'tentang' => $validated['judul'],
            'tahun' => $validated['tahun'],
            'status' => $validated['status'],
            'deskripsi' => $validated['deskripsi'] ?? null,
        ];

        if ($validated['status'] === 'berlaku' && $skkni->status !== 'berlaku') {
            $data['approved_by'] = Auth::id();
            $data['masih_berlaku'] = 'Berlaku';
        }

        if ($validated['status'] !== 'berlaku') {
            $data['masih_berlaku'] = 'Tidak Berlaku';
        }

        $skkni->update($data);

        return redirect()->route('skknis.show', $skkni)->with('success', 'SKKNI berhasil diperbarui oleh Super Admin.');
    }

    /**
     * ONLY Superadmin can delete SKKNI.
     */
    public function destroy(Skkni $skkni)
    {
        if (! $this->userIsSuperAdmin()) {
            abort(403, 'Akses Ditolak: Hanya Superadmin yang berhak menghapus SKKNI.');
        }

        $skkni->delete();

        return redirect()->route('skknis.index')->with('success', 'SKKNI berhasil dihapus.');
    }

    /**
     * Add Unit Kompetensi (hanya Superadmin).
     *
     * Bila admin mengunggah template (xlsx/csv), baris elemen kompetensi &
     * kriteria unjuk kerja ikut dibuat. Tanpa template, unit dibuat seperti
     * sebelumnya (tabel elemen dibiarkan kosong).
     */
    public function storeUnitKompetensi(Request $request, Skkni $skkni)
    {
        if (! $this->userIsSuperAdmin()) {
            abort(403, 'Akses Ditolak: Hanya Superadmin yang berhak menambahkan Unit Kompetensi.');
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

        if ($template !== null) {
            return redirect()
                ->route('skknis.units.show', $unitKompetensi)
                ->with('success', 'Unit kompetensi beserta tabel elemen & kriteria berhasil dibuat dari template.');
        }

        return back()->with('success', 'Unit Kompetensi berhasil ditambahkan ke SKKNI.');
    }

    /**
     * ONLY Superadmin can edit Unit Kompetensi.
     * Hanya kode unit & judul unit (yang tampil di tabel).
     */
    public function updateUnitKompetensi(Request $request, UnitKompetensi $unitKompetensi)
    {
        if (! $this->userIsSuperAdmin()) {
            abort(403, 'Akses Ditolak: HANYA Superadmin yang berhak mengedit Unit Kompetensi.');
        }

        $validated = $request->validate([
            'kode_unit' => ['required', 'string', 'max:50'],
            'judul_unit' => ['required', 'string', 'max:255'],
        ]);

        $unitKompetensi->update([
            'kode_unit' => $validated['kode_unit'],
            'nama_uk' => $validated['judul_unit'],
        ]);

        return back()->with('success', 'Unit Kompetensi berhasil diperbarui oleh Super Admin.');
    }

    /**
     * Form edit tabel elemen kompetensi & kriteria unjuk kerja.
     * Satu tombol edit untuk mengubah keduanya sekaligus.
     */
    public function editElemenKompetensi(UnitKompetensi $unitKompetensi)
    {
        if (! $this->userIsSuperAdmin()) {
            abort(403, 'Akses Ditolak: HANYA Superadmin yang berhak mengedit Elemen Kompetensi.');
        }

        $unitKompetensi->load(['skkni', 'elemenKompetensis.kriteriaKerjas']);

        $elemen = $unitKompetensi->elemenKompetensis->values()->map(function ($item, $index) {
            $kriterias = $item->kriteriaKerjas->values();

            return [
                'nama_elemen' => $item->nama_elemen,
                'urutan' => $item->urutan ?: $index + 1,
                'kriteria' => $kriterias->map(function ($kriteria, $kriteriaIndex) {
                    return [
                        'deskripsi' => $kriteria->deskripsi,
                        'urutan' => $kriteria->urutan ?: $kriteriaIndex + 1,
                    ];
                })->all(),
            ];
        })->all();

        return view('skknis.units.elemen', compact('unitKompetensi', 'elemen'));
    }

    /**
     * Simpan perubahan tabel elemen & kriteria (ganti seluruh isi unit).
     */
    public function updateElemenKompetensi(Request $request, UnitKompetensi $unitKompetensi)
    {
        if (! $this->userIsSuperAdmin()) {
            abort(403, 'Akses Ditolak: HANYA Superadmin yang berhak mengedit Elemen Kompetensi.');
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

        DB::transaction(function () use ($unitKompetensi, $elemen) {
            // Ganti seluruh isi tabel: hapus elemen lama (kriteria ikut terhapus via cascade).
            $unitKompetensi->elemenKompetensis()->delete();

            foreach ($elemen as $elemenIndex => $elemenData) {
                $elemenModel = $unitKompetensi->elemenKompetensis()->create([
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

        return redirect()
            ->route('skknis.units.show', $unitKompetensi)
            ->with('success', 'Tabel elemen kompetensi & kriteria unjuk kerja berhasil diperbarui.');
    }

    /**
     * ONLY Superadmin can delete Unit Kompetensi
     */
    public function destroyUnitKompetensi(UnitKompetensi $unitKompetensi)
    {
        if (! $this->userIsSuperAdmin()) {
            abort(403, 'Akses Ditolak: HANYA Superadmin yang berhak menghapus Unit Kompetensi.');
        }

        $skkniId = $unitKompetensi->id_skkni;
        $unitKompetensi->delete();

        $redirect = $skkniId
            ? redirect()->route('skknis.show', $skkniId)
            : redirect()->route('skknis.index');

        return $redirect->with('success', 'Unit Kompetensi berhasil dihapus.');
    }
}
