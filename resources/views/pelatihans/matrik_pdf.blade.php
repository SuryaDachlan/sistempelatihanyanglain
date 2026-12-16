<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Matrik Pelaksanaan Pelatihan - {{ $pelatihan->kode_pelatihan }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm 9mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7.5pt;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .page-break {
            page-break-after: always;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #000000;
            margin-bottom: 4px;
        }
        .kop-table td {
            text-align: center;
            padding-bottom: 3px;
            line-height: 1.2;
        }
        .kop-prov,
        .kop-dinas {
            font-size: 9pt;
            font-weight: bold;
            letter-spacing: 0.3px;
        }
        .kop-upt {
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 0.4px;
        }
        .kop-alamat {
            font-size: 7.5pt;
        }
        .doc-title {
            text-align: center;
            font-size: 10pt;
            font-weight: bold;
            margin: 4px 0 5px 0;
            letter-spacing: 0.4px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }
        .info-table td {
            padding: 1px 2px;
            font-size: 7.5pt;
            vertical-align: top;
        }
        .info-label {
            width: 185px;
            font-weight: bold;
            white-space: nowrap;
        }
        .info-colon {
            width: 8px;
            text-align: center;
            font-weight: bold;
        }
        .matrik-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .matrik-table th,
        .matrik-table td {
            border: 1px solid #000000;
            padding: 2px 1.5px;
            font-size: 7pt;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .matrik-table th {
            text-align: center;
            font-weight: bold;
            background-color: #F8FAFC;
        }
        .cell-center {
            text-align: center;
        }
        .cell-left {
            text-align: left;
            padding-left: 3px;
        }
        .cell-shaded {
            background-color: #E2CFCB;
        }
        .total-row td {
            font-weight: bold;
            background-color: #F8FAFC;
        }
        .bottom-wrapper {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .bottom-left {
            width: 48%;
            vertical-align: top;
            padding-right: 10px;
        }
        .bottom-right {
            width: 52%;
            vertical-align: top;
        }
        .legend-title {
            font-size: 7.5pt;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 2px;
        }
        .legend-table {
            width: 100%;
            border-collapse: collapse;
        }
        .legend-table td {
            font-size: 7pt;
            padding: 1px 2px;
            vertical-align: top;
        }
        .legend-code {
            width: 72px;
            font-weight: bold;
            white-space: nowrap;
        }
        .legend-eq {
            width: 10px;
            text-align: center;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
        }
        .sig-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 7.5pt;
            line-height: 1.3;
        }
        .sig-space {
            height: 36px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .form-footer {
            margin-top: 6px;
            text-align: right;
            font-size: 7pt;
        }
    </style>
</head>
<body>
@foreach($months as $month)
    <div class="{{ $loop->last ? '' : 'page-break' }}">
        <table class="kop-table">
            <tr>
                <td>
                    <div class="kop-prov">PEMERINTAH PROVINSI JAWA TIMUR</div>
                    <div class="kop-dinas">DINAS TENAGA KERJA DAN TRANSMIGRASI</div>
                    <div class="kop-upt">UPT BALAI LATIHAN KERJA SURABAYA</div>
                    <div class="kop-alamat">Jl. Dukuh Menanggal III/29 Gayungan - Surabaya</div>
                </td>
            </tr>
        </table>

        <div class="doc-title">MATRIK / RENCANA PELAKSANAAN PELATIHAN</div>

        @if($loop->first)
            <table class="info-table">
                <tr>
                    <td class="info-label">NAMA PELATIHAN / KODE PROGRAM</td>
                    <td class="info-colon">:</td>
                    <td>{{ $header['nama_program'] }}</td>
                </tr>
                <tr>
                    <td class="info-label">KUALIFIKASI / JENJANG PELATIHAN</td>
                    <td class="info-colon">:</td>
                    <td>{{ $header['kualifikasi'] }}</td>
                </tr>
                <tr>
                    <td class="info-label">KEJURUAN / SUB KEJURUAN</td>
                    <td class="info-colon">:</td>
                    <td>{{ $header['kejuruan'] }}</td>
                </tr>
                <tr>
                    <td class="info-label">JUMLAH JAM</td>
                    <td class="info-colon">:</td>
                    <td>{{ $header['jumlah_jam_matrik'] }}</td>
                </tr>
                <tr>
                    <td class="info-label">JUMLAH SISWA</td>
                    <td class="info-colon">:</td>
                    <td>{{ $header['jumlah_siswa'] }}</td>
                </tr>
                <tr>
                    <td class="info-label">PENDANAAN</td>
                    <td class="info-colon">:</td>
                    <td>{{ $header['pendanaan'] }}</td>
                </tr>
            </table>
        @endif

        <table class="matrik-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 2.5%;">NO.</th>
                    <th rowspan="2" style="width: 11%;">NAMA INSTRUKTUR</th>
                    <th rowspan="2" style="width: 9%;">KODE PELATIHAN</th>
                    <th colspan="{{ $month['days_in_month'] }}">
                        BULAN : {{ $month['bulan'] }} &nbsp;&nbsp;&nbsp; Tahun : {{ $month['tahun'] }}
                    </th>
                    <th rowspan="2" style="width: 3.8%;">TARGET</th>
                    <th rowspan="2" style="width: 4.2%;">REALISASI</th>
                    <th rowspan="2" style="width: 3.5%;">SISA</th>
                </tr>
                <tr>
                    @foreach($month['days_meta'] as $dayMeta)
                        <th class="{{ $dayMeta['is_shaded'] ? 'cell-shaded' : '' }}">
                            {{ $dayMeta['day'] }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($month['rows'] as $row)
                    <tr>
                        <td class="cell-center" style="font-weight: bold;">{{ $row['no'] }}</td>
                        <td class="cell-left">{{ $row['instruktur'] }}</td>
                        <td class="cell-center" style="font-weight: bold;">{{ $row['kode'] }}</td>
                        @foreach($month['days_meta'] as $dayMeta)
                            @php
                                $dayNum = $dayMeta['day'];
                                $val = $row['cells'][$dayNum] ?? 0;
                            @endphp
                            <td class="cell-center {{ $dayMeta['is_shaded'] ? 'cell-shaded' : '' }}">
                                {{ $val > 0 ? $val : '' }}
                            </td>
                        @endforeach
                        <td class="cell-center">{{ $row['target'] }}</td>
                        <td class="cell-center">{{ $row['realisasi'] }}</td>
                        <td class="cell-center">{{ $row['sisa'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 6 + $month['days_in_month'] }}" class="cell-center" style="padding: 8px;">
                            Belum ada unit kurikulum atau sesi jadwal yang tercatat untuk bulan ini.
                        </td>
                    </tr>
                @endforelse
                <tr class="total-row">
                    <td colspan="3" class="cell-center">Jumlah Jam Per Hari</td>
                    @foreach($month['days_meta'] as $dayMeta)
                        @php
                            $dayNum = $dayMeta['day'];
                            $dayTotal = $month['daily_totals'][$dayNum] ?? 0;
                        @endphp
                        <td class="cell-center {{ $dayMeta['is_shaded'] ? 'cell-shaded' : '' }}">
                            {{ $dayTotal > 0 ? $dayTotal : '' }}
                        </td>
                    @endforeach
                    <td class="cell-center">{{ $month['total_target'] }}</td>
                    <td class="cell-center">{{ $month['total_realisasi'] }}</td>
                    <td class="cell-center">{{ $month['total_sisa'] }}</td>
                </tr>
            </tbody>
        </table>

        @if($loop->last)
            <table class="bottom-wrapper">
                <tr>
                    <td class="bottom-left">
                        <div class="legend-title">Keterangan Kode :</div>
                        <table class="legend-table">
                            @forelse($month['legend_units'] as $kode => $nama)
                                <tr>
                                    <td class="legend-code">{{ $kode }}</td>
                                    <td class="legend-eq">=</td>
                                    <td>{{ $nama }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td>-</td>
                                </tr>
                            @endforelse
                        </table>
                    </td>
                    <td class="bottom-right">
                        <table class="sig-table">
                            <tr>
                                <td>
                                    <div>Mengetahui,</div>
                                    <div>Kasi Pelatihan &amp; Sertifikasi,</div>
                                    <div class="sig-space"></div>
                                    <div class="sig-name">{{ $header['kasi_nama'] }}</div>
                                    <div>{{ $header['kasi_nip'] }}</div>
                                </td>
                                <td>
                                    <div>Surabaya, {{ $header['tanggal_ttd'] }}</div>
                                    <div>Penanggung Jawab Pelatihan,</div>
                                    <div class="sig-space"></div>
                                    <div class="sig-name">{{ $header['pj_nama'] }}</div>
                                    <div>{{ $header['pj_nip'] }}</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <div class="form-footer">UPT.PK-SBY/PS/FR/22, 01 Agustus 2010</div>
        @endif
    </div>
@endforeach
</body>
</html>
