<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kegiatan Mengajar - {{ $pelatihan->kode_pelatihan }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 9mm 11mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5px;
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
            margin-bottom: 5px;
        }
        .kop-table td {
            text-align: center;
            padding-bottom: 4px;
            line-height: 1.25;
        }
        .kop-prov {
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 0.3px;
        }
        .kop-dinas {
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 0.3px;
        }
        .kop-upt {
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .kop-alamat {
            font-size: 8.5px;
        }
        .doc-title {
            text-align: center;
            font-size: 10.5px;
            font-weight: bold;
            text-decoration: underline;
            margin: 5px 0 6px 0;
            letter-spacing: 0.5px;
        }
        .info-wrapper {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .info-wrapper td.info-col {
            vertical-align: top;
            padding: 0;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 1px 3px;
            font-size: 8.5px;
            vertical-align: top;
        }
        .info-label {
            font-weight: bold;
            white-space: nowrap;
        }
        .info-colon {
            width: 8px;
            text-align: center;
            font-weight: bold;
        }
        .main-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .main-table th,
        .main-table td {
            border: 1px solid #000000;
            padding: 3px 4px;
            font-size: 7.5px;
            vertical-align: top;
            word-wrap: break-word;
        }
        .main-table th {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            background-color: #F8FAFC;
        }
        .cell-center {
            text-align: center;
            vertical-align: middle;
        }
        .cell-off {
            background-color: #F1F5F9;
        }
        .sub-jp {
            font-size: 6.5px;
            margin-top: 2px;
        }
        .point-item {
            margin-bottom: 1.5px;
            line-height: 1.25;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .sig-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5px;
            line-height: 1.3;
        }
        .sig-space {
            height: 40px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
@foreach($weeks as $week)
    <div class="{{ $loop->last ? '' : 'page-break' }}">
        <table class="kop-table">
            <tr>
                <td>
                    <div class="kop-prov">PEMERINTAH PROVINSI JAWA TIMUR</div>
                    <div class="kop-dinas">DINAS TENAGA KERJA DAN TRANSMIGRASI</div>
                    <div class="kop-upt">UPT. BALAI LATIHAN KERJA SURABAYA</div>
                    <div class="kop-alamat">Jl. Dukuh Menanggal III/29 Gayungan - SURABAYA</div>
                </td>
            </tr>
        </table>

        <div class="doc-title">LAPORAN KEGIATAN MENGAJAR</div>

        <table class="info-wrapper">
            <tr>
                <td class="info-col" style="width: 58%;">
                    <table class="info-table">
                        <tr>
                            <td class="info-label" style="width: 95px;">KEJURUAN</td>
                            <td class="info-colon">:</td>
                            <td>{{ $header['kejuruan'] }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">JURUSAN</td>
                            <td class="info-colon">:</td>
                            <td>{{ $header['jurusan'] }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">JUMLAH JAM</td>
                            <td class="info-colon">:</td>
                            <td>{{ $header['jumlah_jam'] }}</td>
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
                </td>
                <td class="info-col" style="width: 42%;">
                    <table class="info-table">
                        <tr>
                            <td class="info-label" style="width: 85px;">MINGGU KE</td>
                            <td class="info-colon">:</td>
                            <td>{{ $week['minggu_ke'] }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">BULAN</td>
                            <td class="info-colon">:</td>
                            <td>{{ $week['bulan'] }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">TANGGAL</td>
                            <td class="info-colon">:</td>
                            <td>{{ $week['tanggal_range'] }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="main-table">
            <thead>
                <tr>
                    <th style="width: 3%;">NO.</th>
                    <th style="width: 13%;">HARI/TANGGAL</th>
                    <th style="width: 8%;">JAM</th>
                    <th style="width: 9%;">JML JAM LATIHAN</th>
                    <th style="width: 19%;">MATA LATIHAN</th>
                    <th style="width: 26%;">URAIAN LATIHAN</th>
                    <th style="width: 13%;">NAMA INSTRUKTUR</th>
                    <th style="width: 9%;">KET</th>
                </tr>
            </thead>
            <tbody>
                @foreach($week['rows'] as $row)
                    <tr class="{{ $row['has_jadwal'] ? '' : 'cell-off' }}">
                        <td class="cell-center" style="font-weight: bold;">{{ $row['no'] }}</td>
                        <td style="font-weight: bold;">{{ $row['hari_tanggal'] }}</td>
                        <td class="cell-center" style="white-space: nowrap;">{{ $row['jam'] }}</td>
                        <td class="cell-center">
                            <div style="font-weight: bold;">{{ $row['jml_jam'] }}</div>
                            @if($row['rincian_jp'])
                                <div class="sub-jp">{{ $row['rincian_jp'] }}</div>
                            @endif
                        </td>
                        <td>
                            @forelse($row['mata_latihan'] as $mata)
                                <div class="point-item">{{ $mata }}</div>
                            @empty
                                <div>-</div>
                            @endforelse
                        </td>
                        <td>
                            @forelse($row['uraian'] as $uraian)
                                <div class="point-item">- {{ $uraian }}</div>
                            @empty
                                <div>-</div>
                            @endforelse
                        </td>
                        <td>{{ $row['instruktur'] }}</td>
                        <td class="cell-center">{{ $row['ket'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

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
                    <div>Surabaya, {{ $week['tanggal_ttd'] }}</div>
                    <div>Penanggung Jawab Pelatihan,</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $header['pj_nama'] }}</div>
                    <div>{{ $header['pj_nip'] }}</div>
                </td>
            </tr>
        </table>
    </div>
@endforeach
</body>
</html>
