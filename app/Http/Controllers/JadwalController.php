<?php

namespace App\Http\Controllers;

use App\Models\JadwalPelajaran;
use App\Models\Pelatihan;
use App\Support\AuditLogger;
use App\Support\JadwalSlotService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JadwalController extends Controller
{
    private const KASI_PS_DEFAULT_NAMA = 'Yudo Sembodo H.L., S.Kom., M.Kom.';

    private const KASI_PS_DEFAULT_NIP = '19820923 200701 1 009';

    protected function checkTimPermission(Pelatihan $pelatihan): void
    {
        Gate::authorize('kelola-jadwal', $pelatihan);
    }

    public function exportCsv(Pelatihan $pelatihan): StreamedResponse
    {
        $user = auth()->user();
        abort_if($user === null || ! $user->status_aktif, 403);

        $jadwals = $pelatihan->jadwals()
            ->with(['kurikulum.unitKompetensi', 'instruktur'])
            ->orderBy('tanggal')
            ->orderBy('jp_mulai')
            ->orderBy('waktu_mulai')
            ->get();

        $rawCode = (string) ($pelatihan->kode_pelatihan ?: 'pelatihan-'.$pelatihan->id_pelatihan);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '-', $rawCode) ?: 'pelatihan-'.$pelatihan->id_pelatihan;
        $fileName = 'jadwal-'.$safeCode.'.csv';

        return response()->streamDownload(function () use ($jadwals) {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Tanggal',
                'Hari',
                'Slot JP',
                'Jam Mulai',
                'Jam Selesai',
                'Durasi (Menit)',
                'Kode Unit',
                'Unit Kompetensi / Materi',
                'Metode Sesi',
                'Instruktur',
            ]);

            foreach ($jadwals as $jadwal) {
                $tanggal = $jadwal->tanggal ? $jadwal->tanggal->format('Y-m-d') : '-';
                $hari = $jadwal->tanggal ? $this->indonesianDayName($jadwal->tanggal) : '-';
                $slotLabel = ($jadwal->jp_mulai !== null && $jadwal->jp_selesai !== null)
                    ? ((int) $jadwal->jp_mulai === (int) $jadwal->jp_selesai
                        ? 'JP '.(int) $jadwal->jp_mulai
                        : 'JP '.(int) $jadwal->jp_mulai.' - JP '.(int) $jadwal->jp_selesai)
                    : $jadwal->slotLabel();
                $kodeUnit = $jadwal->kurikulum?->unitKompetensi?->kode_unit
                    ?? $jadwal->kurikulum?->kode_materi
                    ?? '-';
                $materi = $jadwal->kurikulum?->nama_materi ?? $jadwal->topik ?? '-';

                fputcsv($handle, [
                    $this->sanitizeCsvCell($tanggal),
                    $this->sanitizeCsvCell($hari),
                    $this->sanitizeCsvCell($slotLabel),
                    $this->sanitizeCsvCell(substr((string) $jadwal->waktu_mulai, 0, 5)),
                    $this->sanitizeCsvCell(substr((string) $jadwal->waktu_selesai, 0, 5)),
                    (string) $jadwal->effectiveDurationMinutes(),
                    $this->sanitizeCsvCell($kodeUnit),
                    $this->sanitizeCsvCell($materi),
                    $this->sanitizeCsvCell($jadwal->metode ?? '-'),
                    $this->sanitizeCsvCell($jadwal->instruktur?->nama_lengkap ?? 'Belum Ditentukan'),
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
            'skkni',
            'kasiPs',
            'penanggungJawab',
            'kurikulums',
            'pembiayaans',
        ])->loadCount('siswas');

        $jadwals = $pelatihan->jadwals()
            ->with(['kurikulum.unitKompetensi', 'instruktur'])
            ->orderBy('tanggal')
            ->orderBy('jp_mulai')
            ->orderBy('waktu_mulai')
            ->get();

        $header = $this->buildPdfCommonHeader($pelatihan, $jadwals);

        $instructorInitials = $this->buildInstructorInitials($jadwals);
        $weeks = $this->buildWeeklyPdfPages($pelatihan, $jadwals, $instructorInitials);

        $rawCode = (string) ($pelatihan->kode_pelatihan ?: 'pelatihan-'.$pelatihan->id_pelatihan);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '-', $rawCode) ?: 'pelatihan-'.$pelatihan->id_pelatihan;
        $fileName = 'jadwal-'.$safeCode.'.pdf';

        $pdf = Pdf::loadView('pelatihans.jadwal_pdf', [
            'pelatihan' => $pelatihan,
            'header' => $header,
            'weeks' => $weeks,
            'morningSlots' => [
                1 => '08.00 - 08.45',
                2 => '08.45 - 09.30',
                3 => '09.30 - 10.15',
                4 => '10.15 - 11.00',
                5 => '11.00 - 11.45',
            ],
            'afternoonSlots' => [
                6 => '12.45 - 13.30',
                7 => '13.30 - 14.15',
                8 => '14.15 - 15.00',
                9 => '15.00 - 15.45',
                10 => '15.45 - 16.30',
            ],
        ])->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    public function exportLaporanMengajarPdf(Pelatihan $pelatihan)
    {
        $user = auth()->user();
        abort_if($user === null || ! $user->status_aktif, 403);

        $pelatihan->load([
            'kejuruan',
            'skkni',
            'kasiPs',
            'penanggungJawab',
            'kurikulums',
            'pembiayaans',
        ])->loadCount('siswas');

        $jadwals = $pelatihan->jadwals()
            ->with(['kurikulum.unitKompetensi.elemenKompetensis', 'instruktur'])
            ->orderBy('tanggal')
            ->orderBy('jp_mulai')
            ->orderBy('waktu_mulai')
            ->get();

        $header = $this->buildPdfCommonHeader($pelatihan, $jadwals);
        $weeks = $this->buildLaporanMengajarWeeklyPages($pelatihan, $jadwals);

        $rawCode = (string) ($pelatihan->kode_pelatihan ?: 'pelatihan-'.$pelatihan->id_pelatihan);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '-', $rawCode) ?: 'pelatihan-'.$pelatihan->id_pelatihan;
        $fileName = 'laporan-mengajar-'.$safeCode.'.pdf';

        $pdf = Pdf::loadView('pelatihans.laporan_mengajar_pdf', [
            'pelatihan' => $pelatihan,
            'header' => $header,
            'weeks' => $weeks,
        ])->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    public function exportMatrikPdf(Pelatihan $pelatihan)
    {
        $user = auth()->user();
        abort_if($user === null || ! $user->status_aktif, 403);

        $pelatihan->load([
            'kejuruan',
            'skkni',
            'kasiPs',
            'penanggungJawab',
            'kurikulums.unitKompetensi',
            'pembiayaans',
        ])->loadCount('siswas');

        $jadwals = $pelatihan->jadwals()
            ->with(['kurikulum.unitKompetensi', 'instruktur'])
            ->orderBy('tanggal')
            ->orderBy('jp_mulai')
            ->orderBy('waktu_mulai')
            ->get();

        $header = $this->buildPdfCommonHeader($pelatihan, $jadwals);
        $months = $this->buildMatrikMonthlyPages($pelatihan, $jadwals);

        $rawCode = (string) ($pelatihan->kode_pelatihan ?: 'pelatihan-'.$pelatihan->id_pelatihan);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '-', $rawCode) ?: 'pelatihan-'.$pelatihan->id_pelatihan;
        $fileName = 'matrik-pelatihan-'.$safeCode.'.pdf';

        $pdf = Pdf::loadView('pelatihans.matrik_pdf', [
            'pelatihan' => $pelatihan,
            'header' => $header,
            'months' => $months,
        ])->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    private function buildPdfCommonHeader(Pelatihan $pelatihan, $jadwals): array
    {
        $kurikulumJam = (int) $pelatihan->kurikulums->sum('total_jam');
        $jadwalJam = (int) $jadwals->sum(fn (JadwalPelajaran $jadwal): int => $jadwal->effectiveJp());
        $totalJam = $kurikulumJam > 0 ? $kurikulumJam : $jadwalJam;

        $pendanaanList = $pelatihan->pembiayaans
            ->pluck('sumber_dana')
            ->filter(fn ($val): bool => trim((string) $val) !== '')
            ->unique()
            ->values();

        $pendanaanFallback = $pelatihan->getAttribute('pendanaan') ?? $pelatihan->getAttribute('sumber_dana');
        $pendanaan = $pendanaanList->isNotEmpty()
            ? $pendanaanList->implode(', ')
            : ($pendanaanFallback ?: '-');

        $now = Carbon::now();
        $kasiUser = $pelatihan->kasiPs;
        $isPlaceholderManajemen = $kasiUser !== null && in_array($kasiUser->username, ['Aryo', 'Satya', 'Surya'], true);
        $kasiNama = ($kasiUser !== null && ! $isPlaceholderManajemen)
            ? $kasiUser->nama_lengkap
            : self::KASI_PS_DEFAULT_NAMA;
        $kasiNip = ($kasiUser !== null && ! $isPlaceholderManajemen && ! empty($kasiUser->nip))
            ? 'NIP. '.$kasiUser->nip
            : 'NIP. '.self::KASI_PS_DEFAULT_NIP;

        return [
            'kejuruan' => $pelatihan->kejuruan?->nama_kejuruan ?? '-',
            'jurusan' => $pelatihan->nama_pelatihan ?? '-',
            'nama_program' => trim(($pelatihan->nama_pelatihan ?? '-').($pelatihan->kode_pelatihan ? ' / '.$pelatihan->kode_pelatihan : '')),
            'kualifikasi' => $pelatihan->getAttribute('kualifikasi') ?: ($pelatihan->skkni?->nomor_skkni ?: '-'),
            'total_jp_numeric' => $totalJam,
            'jumlah_jam' => $totalJam > 0 ? $totalJam.' JP' : '-',
            'jumlah_jam_matrik' => ($totalJam > 0 ? $totalJam : 0).' JP @ 45 menit',
            'jumlah_siswa' => ($pelatihan->siswas_count ?? 0).' ORANG',
            'pendanaan' => $pendanaan,
            'kasi_nama' => $kasiNama,
            'kasi_nip' => $kasiNip,
            'pj_nama' => $pelatihan->penanggungJawab?->nama_lengkap ?? '-',
            'pj_nip' => $pelatihan->penanggungJawab?->nip ? 'NIP. '.$pelatihan->penanggungJawab->nip : 'NIP. -',
            'tanggal_ttd' => $now->format('d').' '.$this->indonesianMonthName($now).' '.$now->format('Y'),
        ];
    }

    private function buildLaporanMengajarWeeklyPages(Pelatihan $pelatihan, $jadwals): array
    {
        $groupedByWeek = [];

        foreach ($jadwals as $jadwal) {
            if ($jadwal->tanggal === null) {
                continue;
            }

            $weekStart = $jadwal->tanggal->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
            $groupedByWeek[$weekStart][] = $jadwal;
        }

        if ($groupedByWeek === []) {
            $baseDate = $pelatihan->tanggal_mulai
                ? $pelatihan->tanggal_mulai->copy()
                : Carbon::now();
            $weekStart = $baseDate->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
            $groupedByWeek[$weekStart] = [];
        }

        ksort($groupedByWeek);

        $pages = [];
        $weekNumber = 1;
        $dayHeaders = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU'];

        foreach ($groupedByWeek as $weekStartStr => $weekJadwals) {
            $monday = Carbon::parse($weekStartStr);
            $saturday = $monday->copy()->addDays(5);

            $startMonth = $this->indonesianMonthName($monday);
            $endMonth = $this->indonesianMonthName($saturday);
            $bulanLabel = $startMonth === $endMonth ? $startMonth : $startMonth.' - '.$endMonth;
            $tanggalRange = $monday->format('d-m-Y').' s/d '.$saturday->format('d-m-Y');
            $tanggalTtd = $saturday->format('d').' '.$this->indonesianMonthName($saturday).' '.$saturday->format('Y');

            $jadwalsByDay = [];
            for ($d = 0; $d < 6; $d++) {
                $jadwalsByDay[$d] = [];
            }

            foreach ($weekJadwals as $jadwal) {
                $dayOffset = (int) $monday->diffInDays($jadwal->tanggal->copy()->startOfDay(), false);
                if ($dayOffset >= 0 && $dayOffset <= 5) {
                    $jadwalsByDay[$dayOffset][] = $jadwal;
                }
            }

            $rows = [];

            for ($d = 0; $d < 6; $d++) {
                $dayDate = $monday->copy()->addDays($d);
                $dayList = $jadwalsByDay[$d];
                $hariTanggal = $dayHeaders[$d].', '.$dayDate->format('d').' '.strtoupper($this->indonesianMonthName($dayDate)).' '.$dayDate->format('Y');

                if (count($dayList) === 0) {
                    $rows[] = [
                        'no' => $d + 1,
                        'hari_tanggal' => $hariTanggal,
                        'jam' => '-',
                        'jml_jam' => '-',
                        'rincian_jp' => null,
                        'mata_latihan' => [],
                        'uraian' => [],
                        'instruktur' => '-',
                        'ket' => '',
                        'has_jadwal' => false,
                    ];

                    continue;
                }

                $minMulai = null;
                $maxSelesai = null;
                $hardJp = 0;
                $softJp = 0;
                $mataLatihan = [];
                $uraianTopik = [];
                $uraianElemen = [];
                $instrukturs = [];
                $metodes = [];

                foreach ($dayList as $jadwal) {
                    $mulaiStr = substr((string) $jadwal->waktu_mulai, 0, 5);
                    $selesaiStr = substr((string) $jadwal->waktu_selesai, 0, 5);

                    if ($mulaiStr !== '' && ($minMulai === null || $mulaiStr < $minMulai)) {
                        $minMulai = $mulaiStr;
                    }
                    if ($selesaiStr !== '' && ($maxSelesai === null || $selesaiStr > $maxSelesai)) {
                        $maxSelesai = $selesaiStr;
                    }

                    $jp = $jadwal->effectiveJp();
                    if ($jadwal->isSoftSkill()) {
                        $softJp += $jp;
                    } else {
                        $hardJp += $jp;
                    }

                    if ($jadwal->kurikulum?->unitKompetensi) {
                        $uk = $jadwal->kurikulum->unitKompetensi;
                        $labelUk = trim(($uk->kode_unit ? $uk->kode_unit.' ' : '').($uk->judul_unit ?? $jadwal->kurikulum->nama_materi ?? ''));
                        if ($labelUk !== '') {
                            $mataLatihan[$labelUk] = $labelUk;
                        }
                        foreach ($uk->elemenKompetensis as $elemen) {
                            $namaElemen = trim((string) $elemen->nama_elemen);
                            if ($namaElemen !== '') {
                                $uraianElemen[$namaElemen] = $namaElemen;
                            }
                        }
                    } elseif ($jadwal->kurikulum) {
                        $labelKuri = trim(($jadwal->kurikulum->kode_materi ? $jadwal->kurikulum->kode_materi.' ' : '').($jadwal->kurikulum->nama_materi ?? ''));
                        if ($labelKuri !== '') {
                            $mataLatihan[$labelKuri] = $labelKuri;
                        }
                    } elseif ($jadwal->isSoftSkill()) {
                        $mataLatihan['Soft Skill'] = 'Soft Skill';
                    }

                    $topikStr = trim((string) $jadwal->topik);
                    if ($topikStr !== '') {
                        $uraianTopik[$topikStr] = $topikStr;
                    }

                    if ($jadwal->instruktur?->nama_lengkap) {
                        $namaInst = trim($jadwal->instruktur->nama_lengkap);
                        $instrukturs[$namaInst] = $namaInst;
                    }

                    $metodeStr = trim((string) $jadwal->metode);
                    if ($metodeStr !== '') {
                        $metodes[$metodeStr] = $metodeStr;
                    }
                }

                $totalDayJp = $hardJp + $softJp;
                $jamLabel = ($minMulai !== null && $maxSelesai !== null)
                    ? str_replace(':', '.', $minMulai).' - '.str_replace(':', '.', $maxSelesai)
                    : '-';

                $rows[] = [
                    'no' => $d + 1,
                    'hari_tanggal' => $hariTanggal,
                    'jam' => $jamLabel,
                    'jml_jam' => $totalDayJp.' JP',
                    'rincian_jp' => null,
                    'mata_latihan' => array_values($mataLatihan),
                    'uraian' => $uraianTopik !== [] ? array_values($uraianTopik) : array_values($uraianElemen),
                    'instruktur' => $instrukturs !== [] ? implode(' / ', $instrukturs) : '-',
                    'ket' => '',
                    'has_jadwal' => true,
                ];
            }

            $pages[] = [
                'minggu_ke' => $weekNumber.' ('.ucfirst($this->terbilangSingkat($weekNumber)).')',
                'bulan' => $bulanLabel,
                'tanggal_range' => $tanggalRange,
                'tanggal_ttd' => $tanggalTtd,
                'rows' => $rows,
            ];

            $weekNumber++;
        }

        return $pages;
    }

    private function buildMatrikMonthlyPages(Pelatihan $pelatihan, $jadwals): array
    {
        $rowDefs = [];
        $scheduledByRow = [];
        $softSkillInstructors = [];
        $softSkillTotalJp = 0;
        $nonKuriInstructors = [];
        $nonKuriTotalJp = 0;

        foreach ($pelatihan->kurikulums as $kurikulum) {
            $rowKey = 'kuri_'.$kurikulum->id_kurikulum;
            $kode = $kurikulum->unitKompetensi?->kode_unit
                ?: ($kurikulum->kode_materi ?: 'MTR-'.$kurikulum->id_kurikulum);
            $nama = $kurikulum->unitKompetensi?->judul_unit
                ?? $kurikulum->nama_materi
                ?? '-';

            $rowDefs[$rowKey] = [
                'key' => $rowKey,
                'kode' => $kode,
                'nama' => $nama,
                'instrukturs' => [],
                'initial_target' => (int) ($kurikulum->total_jam ?? 0),
                'scheduled_fallback' => 0,
            ];
        }

        foreach ($jadwals as $jadwal) {
            $jp = $jadwal->effectiveJp();
            $instName = $jadwal->instruktur?->nama_lengkap ? trim($jadwal->instruktur->nama_lengkap) : null;

            if ($jadwal->isSoftSkill()) {
                $softSkillTotalJp += $jp;
                if ($instName !== null) {
                    $softSkillInstructors[$instName] = $instName;
                }
                $rowKey = 'soft_skill';
            } elseif ($jadwal->id_kurikulum !== null && isset($rowDefs['kuri_'.$jadwal->id_kurikulum])) {
                $rowKey = 'kuri_'.$jadwal->id_kurikulum;
                $rowDefs[$rowKey]['scheduled_fallback'] += $jp;
                if ($instName !== null) {
                    $rowDefs[$rowKey]['instrukturs'][$instName] = $instName;
                }
            } else {
                $nonKuriTotalJp += $jp;
                if ($instName !== null) {
                    $nonKuriInstructors[$instName] = $instName;
                }
                $rowKey = 'non_kuri_hard';
            }

            if ($jadwal->tanggal !== null) {
                $monthKey = $jadwal->tanggal->format('Y-m');
                $dayNum = (int) $jadwal->tanggal->format('j');
                $scheduledByRow[$monthKey][$rowKey][$dayNum] = ($scheduledByRow[$monthKey][$rowKey][$dayNum] ?? 0) + $jp;
            }
        }

        if ($nonKuriTotalJp > 0) {
            $rowDefs['non_kuri_hard'] = [
                'key' => 'non_kuri_hard',
                'kode' => 'NON-UNIT',
                'nama' => 'Materi Non-Unit / Umum',
                'instrukturs' => $nonKuriInstructors,
                'initial_target' => $nonKuriTotalJp,
                'scheduled_fallback' => $nonKuriTotalJp,
            ];
        }

        if ($softSkillTotalJp > 0) {
            $rowDefs['soft_skill'] = [
                'key' => 'soft_skill',
                'kode' => 'Soft Skill',
                'nama' => 'Pengembangan Soft Skill',
                'instrukturs' => $softSkillInstructors,
                'initial_target' => $softSkillTotalJp,
                'scheduled_fallback' => $softSkillTotalJp,
            ];
        }

        foreach ($rowDefs as $rowKey => $def) {
            if ($def['initial_target'] <= 0) {
                $rowDefs[$rowKey]['initial_target'] = $def['scheduled_fallback'];
            }
            $rowDefs[$rowKey]['instruktur_label'] = $def['instrukturs'] !== []
                ? implode(', ', $def['instrukturs'])
                : '-';
        }

        $monthKeys = array_keys($scheduledByRow);
        foreach ($jadwals as $jadwal) {
            if ($jadwal->tanggal !== null) {
                $mk = $jadwal->tanggal->format('Y-m');
                if (! in_array($mk, $monthKeys, true)) {
                    $monthKeys[] = $mk;
                }
            }
        }

        if ($monthKeys === []) {
            $baseDate = $pelatihan->tanggal_mulai
                ? $pelatihan->tanggal_mulai->copy()
                : Carbon::now();
            $monthKeys[] = $baseDate->format('Y-m');
        }

        sort($monthKeys);

        $remainingTarget = [];
        $legendUnits = [];
        foreach ($rowDefs as $rowKey => $def) {
            $remainingTarget[$rowKey] = $def['initial_target'];
            $legendUnits[$def['kode']] = $def['nama'];
        }

        $pages = [];

        foreach ($monthKeys as $monthKey) {
            $monthStart = Carbon::createFromFormat('Y-m-d', $monthKey.'-01');
            $daysInMonth = (int) $monthStart->daysInMonth;

            $dailyTotals = [];
            $daysMeta = [];
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $dailyTotals[$day] = 0;
            }

            foreach ($rowDefs as $rowKey => $def) {
                for ($day = 1; $day <= $daysInMonth; $day++) {
                    $jpVal = $scheduledByRow[$monthKey][$rowKey][$day] ?? 0;
                    $dailyTotals[$day] += $jpVal;
                }
            }

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $dayDate = Carbon::createFromFormat('Y-m-d', $monthKey.'-'.str_pad((string) $day, 2, '0', STR_PAD_LEFT));
                $daysMeta[$day] = [
                    'day' => $day,
                    'is_shaded' => $dayDate->dayOfWeekIso === 7 || $dailyTotals[$day] === 0,
                ];
            }

            $rows = [];
            $totalTarget = 0;
            $totalRealisasi = 0;
            $totalSisa = 0;
            $rowNumber = 1;

            foreach ($rowDefs as $rowKey => $def) {
                $target = $remainingTarget[$rowKey];
                $cells = [];
                $realisasi = 0;

                for ($day = 1; $day <= $daysInMonth; $day++) {
                    $jpVal = $scheduledByRow[$monthKey][$rowKey][$day] ?? 0;
                    $cells[$day] = $jpVal;
                    $realisasi += $jpVal;
                }

                $sisa = max(0, $target - $realisasi);
                $remainingTarget[$rowKey] = $sisa;

                $rows[] = [
                    'no' => $rowNumber++,
                    'instruktur' => $def['instruktur_label'],
                    'kode' => $def['kode'],
                    'cells' => $cells,
                    'target' => $target,
                    'realisasi' => $realisasi,
                    'sisa' => $sisa,
                ];

                $totalTarget += $target;
                $totalRealisasi += $realisasi;
                $totalSisa += $sisa;
            }

            $pages[] = [
                'bulan' => strtoupper($this->indonesianMonthName($monthStart)),
                'tahun' => $monthStart->format('Y'),
                'days_in_month' => $daysInMonth,
                'days_meta' => $daysMeta,
                'rows' => $rows,
                'daily_totals' => $dailyTotals,
                'total_target' => $totalTarget,
                'total_realisasi' => $totalRealisasi,
                'total_sisa' => $totalSisa,
                'legend_units' => $legendUnits,
            ];
        }

        return $pages;
    }

    private function buildInstructorInitials($jadwals): array
    {
        $instructors = $jadwals
            ->pluck('instruktur')
            ->filter()
            ->unique('id_user')
            ->values();

        $initials = [];
        $used = [];

        foreach ($instructors as $instruktur) {
            $name = trim((string) $instruktur->nama_lengkap);
            $words = preg_split('/\s+/', $name) ?: [];
            $cleanWords = array_values(array_filter(array_map(
                fn (string $word): string => preg_replace('/[^A-Za-z]/', '', $word) ?? '',
                $words
            )));

            $candidate = '';
            if (count($cleanWords) >= 2) {
                foreach (array_slice($cleanWords, 0, 3) as $word) {
                    $candidate .= strtoupper($word[0]);
                }
            } elseif (count($cleanWords) === 1) {
                $candidate = strtoupper(substr($cleanWords[0], 0, 2));
            }

            if ($candidate === '') {
                $candidate = 'INS';
            }

            $final = $candidate;
            $suffix = 2;
            while (isset($used[$final])) {
                $final = $candidate.$suffix;
                $suffix++;
            }

            $used[$final] = true;
            $initials[$instruktur->id_user] = $final;
        }

        return $initials;
    }

    private function buildWeeklyPdfPages(Pelatihan $pelatihan, $jadwals, array $instructorInitials): array
    {
        $groupedByWeek = [];

        foreach ($jadwals as $jadwal) {
            if ($jadwal->tanggal === null) {
                continue;
            }

            $weekStart = $jadwal->tanggal->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
            $groupedByWeek[$weekStart][] = $jadwal;
        }

        if ($groupedByWeek === []) {
            $baseDate = $pelatihan->tanggal_mulai
                ? $pelatihan->tanggal_mulai->copy()
                : Carbon::now();
            $weekStart = $baseDate->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
            $groupedByWeek[$weekStart] = [];
        }

        ksort($groupedByWeek);

        $pages = [];
        $weekNumber = 1;
        $dayHeaders = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU'];

        foreach ($groupedByWeek as $weekStartStr => $weekJadwals) {
            $monday = Carbon::parse($weekStartStr);
            $saturday = $monday->copy()->addDays(5);

            $startMonth = $this->indonesianMonthName($monday);
            $endMonth = $this->indonesianMonthName($saturday);
            $bulanLabel = $startMonth === $endMonth ? $startMonth : $startMonth.' - '.$endMonth;
            $tanggalRange = $monday->format('d-m-Y').' s/d '.$saturday->format('d-m-Y');

            $jadwalsByDay = [];
            for ($d = 0; $d < 6; $d++) {
                $jadwalsByDay[$d] = [];
            }

            foreach ($weekJadwals as $jadwal) {
                $dayOffset = (int) $monday->diffInDays($jadwal->tanggal->copy()->startOfDay(), false);
                if ($dayOffset >= 0 && $dayOffset <= 5) {
                    $jadwalsByDay[$dayOffset][] = $jadwal;
                }
            }

            $days = [];
            $grid = [];
            $weekInstructors = [];
            $weekUnits = [];

            for ($d = 0; $d < 6; $d++) {
                $dayDate = $monday->copy()->addDays($d);
                $dayList = $jadwalsByDay[$d];
                $hasJadwal = count($dayList) > 0;

                $days[$d] = [
                    'hari' => $dayHeaders[$d],
                    'tanggal_short' => $dayDate->format('d').'-'.$this->indonesianShortMonth($dayDate).'-'.$dayDate->format('y'),
                    'has_jadwal' => $hasJadwal,
                ];

                for ($slot = 1; $slot <= 10; $slot++) {
                    $grid[$d][$slot] = [
                        'type' => 'empty',
                        'rowspan' => 1,
                    ];
                }

                foreach ($dayList as $jadwal) {
                    [$slotStart, $slotEnd] = $this->resolvePdfSlotRange($jadwal);

                    $segments = [];
                    if ($slotStart <= 5) {
                        $segments[] = [$slotStart, min(5, $slotEnd)];
                    }
                    if ($slotEnd >= 6) {
                        $segments[] = [max(6, $slotStart), $slotEnd];
                    }

                    $unitCode = $jadwal->kurikulum?->unitKompetensi?->kode_unit
                        ?: ($jadwal->kurikulum?->kode_materi ?: null);
                    $unitTitle = $jadwal->kurikulum?->unitKompetensi?->judul_unit
                        ?? $jadwal->kurikulum?->nama_materi
                        ?? null;
                    $pelajaranBase = $unitCode
                        ?: ($jadwal->kurikulum?->nama_materi ?: ($jadwal->topik ?: '-'));

                    $instInitial = '-';
                    if ($jadwal->instruktur) {
                        $instInitial = $instructorInitials[$jadwal->instruktur->id_user] ?? '-';
                        $weekInstructors[$instInitial] = $jadwal->instruktur->nama_lengkap;
                    }

                    if ($unitCode !== null) {
                        $weekUnits[$unitCode] = $unitTitle ?: $unitCode;
                    } elseif ($jadwal->kurikulum?->nama_materi) {
                        $fallbackCode = 'MTR-'.$jadwal->kurikulum->id_kurikulum;
                        $weekUnits[$fallbackCode] = $jadwal->kurikulum->nama_materi;
                    } elseif ($jadwal->topik) {
                        $weekUnits[$jadwal->topik] = $jadwal->topik;
                    }

                    foreach ($segments as [$segStart, $segEnd]) {
                        if ($grid[$d][$segStart]['type'] !== 'empty') {
                            continue;
                        }

                        $actualEnd = $segStart;
                        for ($s = $segStart + 1; $s <= $segEnd; $s++) {
                            if ($grid[$d][$s]['type'] !== 'empty') {
                                break;
                            }
                            $actualEnd = $s;
                        }

                        $rowspan = ($actualEnd - $segStart) + 1;
                        $grid[$d][$segStart] = [
                            'type' => 'session',
                            'rowspan' => $rowspan,
                            'pelajaran' => $pelajaranBase.' ('.$rowspan.' JP)',
                            'inst' => $instInitial,
                        ];

                        for ($s = $segStart + 1; $s <= $actualEnd; $s++) {
                            $grid[$d][$s] = [
                                'type' => 'skip',
                                'rowspan' => 1,
                            ];
                        }
                    }
                }
            }

            $pages[] = [
                'minggu_ke' => $weekNumber.' ('.$this->terbilangSingkat($weekNumber).')',
                'bulan' => $bulanLabel,
                'tanggal_range' => $tanggalRange,
                'days' => $days,
                'grid' => $grid,
                'instructors' => $weekInstructors,
                'units' => $weekUnits,
            ];

            $weekNumber++;
        }

        return $pages;
    }

    private function resolvePdfSlotRange(JadwalPelajaran $jadwal): array
    {
        if ($jadwal->jp_mulai !== null && $jadwal->jp_selesai !== null) {
            $start = max(1, min(10, (int) $jadwal->jp_mulai));
            $end = max($start, min(10, (int) $jadwal->jp_selesai));

            return [$start, $end];
        }

        $startTime = substr((string) $jadwal->waktu_mulai, 0, 5);
        $endTime = substr((string) $jadwal->waktu_selesai, 0, 5);

        $startSlot = 1;
        foreach (JadwalSlotService::SLOTS as $slotNum => $times) {
            if ($times['mulai'] >= $startTime) {
                $startSlot = $slotNum;
                break;
            }
            $startSlot = $slotNum;
        }

        $matchedEnd = null;
        foreach (JadwalSlotService::SLOTS as $slotNum => $times) {
            if ($times['selesai'] === $endTime) {
                $matchedEnd = $slotNum;
                break;
            }
        }

        if ($matchedEnd !== null && $matchedEnd >= $startSlot) {
            return [$startSlot, $matchedEnd];
        }

        $jpCount = max(1, $jadwal->effectiveJp());
        $endSlot = min(10, $startSlot + $jpCount - 1);

        return [$startSlot, $endSlot];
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

    private function indonesianShortMonth(Carbon $date): string
    {
        return match ((int) $date->format('n')) {
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Ags',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
            default => $date->format('M'),
        };
    }

    private function terbilangSingkat(int $number): string
    {
        $words = [
            1 => 'satu',
            2 => 'dua',
            3 => 'tiga',
            4 => 'empat',
            5 => 'lima',
            6 => 'enam',
            7 => 'tujuh',
            8 => 'delapan',
            9 => 'sembilan',
            10 => 'sepuluh',
            11 => 'sebelas',
            12 => 'dua belas',
        ];

        return $words[$number] ?? (string) $number;
    }

    protected function buildPayload(array $validated): array
    {
        if (isset($validated['jp_mulai'], $validated['jp_selesai'])) {
            $resolved = JadwalSlotService::resolveRange(
                (int) $validated['jp_mulai'],
                (int) $validated['jp_selesai']
            );

            return [
                'id_kurikulum' => $validated['kurikulum_id'] ?? null,
                'id_instruktur' => $validated['instruktur_id'] ?? null,
                'tanggal' => $validated['tanggal'],
                'jp_mulai' => $resolved['jp_mulai'],
                'jp_selesai' => $resolved['jp_selesai'],
                'jumlah_jp' => $resolved['jumlah_jp'],
                'durasi_menit' => $resolved['durasi_menit'],
                'waktu_mulai' => $resolved['waktu_mulai'],
                'waktu_selesai' => $resolved['waktu_selesai'],
                'sesi_jp' => $resolved['jumlah_jp'],
                'ruangan' => $validated['ruangan'],
                'topik' => $validated['topik'] ?? '',
                'metode' => $validated['metode'] ?? null,
            ];
        }

        $mulai = Carbon::parse($validated['jam_mulai']);
        $selesai = Carbon::parse($validated['jam_selesai']);
        $sesiJp = max((int) round(abs($selesai->diffInMinutes($mulai)) / 60), 1);

        return [
            'id_kurikulum' => $validated['kurikulum_id'] ?? null,
            'id_instruktur' => $validated['instruktur_id'] ?? null,
            'tanggal' => $validated['tanggal'],
            'jp_mulai' => null,
            'jp_selesai' => null,
            'jumlah_jp' => $sesiJp,
            'durasi_menit' => $sesiJp * JadwalSlotService::MINUTES_PER_JP,
            'waktu_mulai' => $mulai->format('H:i:s'),
            'waktu_selesai' => $selesai->format('H:i:s'),
            'sesi_jp' => $sesiJp,
            'ruangan' => $validated['ruangan'],
            'topik' => $validated['topik'] ?? '',
            'metode' => $validated['metode'] ?? null,
        ];
    }

    private function validatedJadwalData(Request $request, Pelatihan $pelatihan, ?int $excludeJadwalId = null): array
    {
        $usesSlots = $request->hasAny(['jp_mulai', 'jp_selesai']);

        $rules = [
            'kurikulum_id' => [
                'nullable',
                Rule::exists('kurikulum', 'id_kurikulum')->where('id_pelatihan', $pelatihan->id_pelatihan),
            ],
            'instruktur_id' => [
                'nullable',
                Rule::exists('users', 'id_user')
                    ->where('status_aktif', true)
                    ->whereNot('role', 'Super Admin'),
            ],
            'tanggal' => ['required', 'date'],
            'ruangan' => ['required', 'string', 'max:255'],
            'topik' => ['nullable', 'string', 'max:255'],
            'metode' => ['nullable', 'string', Rule::in(JadwalSlotService::METODE_OPTIONS)],
        ];

        if ($usesSlots) {
            $rules['jp_mulai'] = ['required', 'integer', 'min:1', 'max:10'];
            $rules['jp_selesai'] = ['required', 'integer', 'min:1', 'max:10', 'gte:jp_mulai'];
        } else {
            $rules['jam_mulai'] = ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'];
            $rules['jam_selesai'] = ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', 'after:jam_mulai'];
        }

        $validated = $request->validate($rules);

        if ($usesSlots) {
            $this->ensureNoSlotCollision(
                $pelatihan,
                (string) $validated['tanggal'],
                (int) $validated['jp_mulai'],
                (int) $validated['jp_selesai'],
                $excludeJadwalId
            );
        }

        return $validated;
    }

    private function ensureNoSlotCollision(
        Pelatihan $pelatihan,
        string $tanggal,
        int $jpMulai,
        int $jpSelesai,
        ?int $excludeJadwalId = null
    ): void {
        $query = $pelatihan->jadwals()
            ->whereDate('tanggal', $tanggal)
            ->whereNotNull('jp_mulai')
            ->whereNotNull('jp_selesai')
            ->where('jp_mulai', '<=', $jpSelesai)
            ->where('jp_selesai', '>=', $jpMulai);

        if ($excludeJadwalId !== null) {
            $query->where('id_jadwal', '!=', $excludeJadwalId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'jp_mulai' => 'Slot JP pada tanggal tersebut bertabrakan dengan jadwal sesi lain.',
            ]);
        }
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }

    private function indonesianDayName(Carbon $date): string
    {
        return match ($date->dayOfWeekIso) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            default => 'Minggu',
        };
    }

    public function store(Request $request, Pelatihan $pelatihan, AuditLogger $auditLogger)
    {
        $this->checkTimPermission($pelatihan);

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'jadwal'));
        $validated = $this->withValidationRedirect($redirectUrl, fn () => $this->validatedJadwalData($request, $pelatihan));

        $jadwal = $pelatihan->jadwals()->create($this->buildPayload($validated));

        $auditLogger->logIfActiveMode('jadwal.dibuat', $jadwal);

        return redirect()->to($redirectUrl)->with('success', 'Jadwal pelajaran berhasil dijadwalkan oleh pengelola pelatihan.');
    }

    public function update(Request $request, JadwalPelajaran $jadwal, AuditLogger $auditLogger)
    {
        $pelatihan = $jadwal->pelatihan;
        abort_if($pelatihan === null, 404, 'Pelatihan tidak ditemukan.');

        $this->checkTimPermission($pelatihan);

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'jadwal'));
        $validated = $this->withValidationRedirect($redirectUrl, fn () => $this->validatedJadwalData($request, $pelatihan, $jadwal->id_jadwal));

        $jadwal->update($this->buildPayload($validated));

        $auditLogger->logIfActiveMode('jadwal.diubah', $jadwal);

        return redirect()->to($redirectUrl)->with('success', 'Jadwal pelajaran berhasil diperbarui oleh pengelola pelatihan.');
    }

    public function destroy(Request $request, JadwalPelajaran $jadwal, AuditLogger $auditLogger)
    {
        $pelatihan = $jadwal->pelatihan;
        abort_if($pelatihan === null, 404, 'Pelatihan tidak ditemukan.');

        $this->checkTimPermission($pelatihan);

        $redirectUrl = $this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, 'jadwal'));

        $auditLogger->logIfActiveMode('jadwal.dihapus', $jadwal);

        $jadwal->delete();

        return redirect()->to($redirectUrl)->with('success', 'Jadwal pelajaran berhasil dihapus.');
    }
}
