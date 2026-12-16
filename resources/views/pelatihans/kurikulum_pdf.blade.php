<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kurikulum Pelatihan Berbasis Kompetensi - {{ $pelatihan->kode_pelatihan }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #000000;
            margin-bottom: 10px;
        }
        .kop-table td {
            padding-bottom: 6px;
            line-height: 1.3;
            vertical-align: middle;
        }
        .kop-logo-cell {
            width: 68px;
            text-align: center;
        }
        .kop-logo-cell img {
            width: 56px;
            height: auto;
        }
        .kop-text-cell {
            text-align: center;
        }
        .kop-prov,
        .kop-dinas {
            font-size: 10.5pt;
            font-weight: bold;
            letter-spacing: 0.3px;
        }
        .kop-upt {
            font-size: 12.5pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .kop-alamat {
            font-size: 8.5pt;
        }
        .doc-title {
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            margin: 8px 0 10px 0;
            letter-spacing: 0.4px;
            text-decoration: underline;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .info-table td {
            padding: 2px 3px;
            font-size: 9pt;
            vertical-align: top;
        }
        .info-label {
            width: 215px;
            font-weight: bold;
            white-space: nowrap;
        }
        .info-colon {
            width: 10px;
            text-align: center;
            font-weight: bold;
        }
        .kuri-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .kuri-table th,
        .kuri-table td {
            border: 1px solid #000000;
            padding: 4px 5px;
            font-size: 8.5pt;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .kuri-table th {
            text-align: center;
            font-weight: bold;
            background-color: #F8FAFC;
        }
        .group-row td {
            font-weight: bold;
            background-color: #F1F5F9;
        }
        .subtotal-row td {
            font-weight: bold;
            background-color: #F8FAFC;
        }
        .grand-row td {
            font-weight: bold;
            background-color: #E2E8F0;
        }
        .cell-center {
            text-align: center;
        }
        .cell-right {
            text-align: right;
        }
        .sig-wrapper {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .sig-wrapper td.sig-spacer {
            width: 55%;
        }
        .sig-wrapper td.sig-box {
            width: 45%;
            text-align: center;
            font-size: 9pt;
            line-height: 1.35;
        }
        .sig-space {
            height: 52px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    @php
        $logoCandidates = [
            public_path('images/logo-jatim.png'),
            public_path('images/logo-pemprov-jatim.png'),
            public_path('images/logo-blk.png'),
        ];
        $logoPath = null;
        foreach ($logoCandidates as $candidate) {
            if (is_string($candidate) && file_exists($candidate)) {
                $logoPath = $candidate;
                break;
            }
        }
    @endphp

    <table class="kop-table">
        <tr>
            @if($logoPath !== null)
                <td class="kop-logo-cell">
                    <img src="{{ $logoPath }}" alt="Logo Pemerintah Provinsi Jawa Timur">
                </td>
            @endif
            <td class="kop-text-cell">
                <div class="kop-prov">PEMERINTAH PROVINSI JAWA TIMUR</div>
                <div class="kop-dinas">DINAS TENAGA KERJA DAN TRANSMIGRASI</div>
                <div class="kop-upt">UPT. BALAI LATIHAN KERJA SURABAYA</div>
                <div class="kop-alamat">Jl. Dukuh Menanggal III/29 Gayungan</div>
                <div class="kop-alamat">SURABAYA</div>
            </td>
        </tr>
    </table>

    <div class="doc-title">KURIKULUM PELATIHAN BERBASIS KOMPETENSI</div>

    <table class="info-table">
        <tr>
            <td class="info-label">NAMA PELATIHAN / KODE PROGRAM</td>
            <td class="info-colon">:</td>
            <td>{{ $pelatihan->nama_pelatihan }} / {{ $pelatihan->kode_pelatihan }}</td>
        </tr>
        <tr>
            <td class="info-label">KUALIFIKASI / JENJANG PELATIHAN</td>
            <td class="info-colon">:</td>
            <td>{{ $kualifikasiJenjang }}</td>
        </tr>
        <tr>
            <td class="info-label">KEJURUAN</td>
            <td class="info-colon">:</td>
            <td>{{ $kejuruanNama }}</td>
        </tr>
        <tr>
            <td class="info-label">JUMLAH JAM</td>
            <td class="info-colon">:</td>
            <td>{{ $totals['grand']['total'] }} JP @ 45 menit</td>
        </tr>
        @if(! empty($tahapLabel))
            <tr>
                <td class="info-label">TAHAP</td>
                <td class="info-colon">:</td>
                <td>{{ $tahapLabel }}</td>
            </tr>
        @endif
        <tr>
            <td class="info-label">PENDANAAN</td>
            <td class="info-colon">:</td>
            <td>{{ $pendanaanLabel }}</td>
        </tr>
        <tr>
            <td class="info-label">TAHUN</td>
            <td class="info-colon">:</td>
            <td>{{ $tahunLabel }}</td>
        </tr>
    </table>

    <table class="kuri-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 6%;">NO.</th>
                <th rowspan="2" style="width: 31%;">UNIT KOMPETENSI</th>
                <th rowspan="2" style="width: 17%;">KODE UNIT</th>
                <th rowspan="2" style="width: 22%;">NAMA INSTRUKTUR</th>
                <th colspan="3" style="width: 24%;">PERKIRAAN WAKTU PELATIHAN (JP)</th>
            </tr>
            <tr>
                <th style="width: 8%;">T</th>
                <th style="width: 8%;">P</th>
                <th style="width: 8%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @php
                $sections = [
                    ['key' => \App\Models\Kurikulum::KELOMPOK_UNIT_KOMPETENSI, 'roman' => 'I', 'heading' => 'I. KELOMPOK UNIT KOMPETENSI', 'subtotal' => 'Jumlah I'],
                    ['key' => \App\Models\Kurikulum::KELOMPOK_NON_UNIT_KOMPETENSI, 'roman' => 'II', 'heading' => 'II. KELOMPOK NON UNIT KOMPETENSI', 'subtotal' => 'Jumlah II'],
                    ['key' => \App\Models\Kurikulum::KELOMPOK_OJT, 'roman' => 'III', 'heading' => 'III. ON THE JOB TRAINING (OJT)', 'subtotal' => 'Jumlah III'],
                ];
                $activeSections = array_values(array_filter($sections, fn (array $section): bool => ! empty($groups[$section['key']] ?? [])));
                $activeRomans = array_column($activeSections, 'roman');
                $grandTotalLabel = match (true) {
                    $activeRomans === ['I', 'II', 'III'] => 'Jumlah I s/d III',
                    $activeRomans === ['I', 'II'] => 'Jumlah I s/d II',
                    $activeRomans === ['II', 'III'] => 'Jumlah II s/d III',
                    default => 'Jumlah Total',
                };
            @endphp
            @foreach($activeSections as $section)
                @php
                    $rows = $groups[$section['key']] ?? [];
                    $sub = $totals[$section['key']] ?? ['t' => 0, 'p' => 0, 'total' => 0];
                @endphp
                <tr class="group-row">
                    <td colspan="7">{{ $section['heading'] }}</td>
                </tr>
                @foreach($rows as $row)
                    <tr>
                        <td class="cell-center">{{ $loop->iteration }}</td>
                        <td>{{ $row['unit_nama'] }}</td>
                        <td class="cell-center">{{ $row['kode_unit'] }}</td>
                        <td>{{ $row['instruktur_nama'] }}</td>
                        <td class="cell-center">{{ $row['teori_jam'] }}</td>
                        <td class="cell-center">{{ $row['praktek_jam'] }}</td>
                        <td class="cell-center">{{ $row['total_jam'] }}</td>
                    </tr>
                @endforeach
                <tr class="subtotal-row">
                    <td colspan="4" class="cell-right">{{ $section['subtotal'] }}</td>
                    <td class="cell-center">{{ $sub['t'] }}</td>
                    <td class="cell-center">{{ $sub['p'] }}</td>
                    <td class="cell-center">{{ $sub['total'] }}</td>
                </tr>
            @endforeach
            <tr class="grand-row">
                <td colspan="4" class="cell-right">{{ $grandTotalLabel }}</td>
                <td class="cell-center">{{ $totals['grand']['t'] }}</td>
                <td class="cell-center">{{ $totals['grand']['p'] }}</td>
                <td class="cell-center">{{ $totals['grand']['total'] }}</td>
            </tr>
        </tbody>
    </table>

    <table class="sig-wrapper">
        <tr>
            <td class="sig-spacer"></td>
            <td class="sig-box">
                <div>Surabaya, {{ $tanggalCetak }}</div>
                <div>Penanggung Jawab Pelatihan</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $pjNama }}</div>
                <div>{{ $pjNip }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
