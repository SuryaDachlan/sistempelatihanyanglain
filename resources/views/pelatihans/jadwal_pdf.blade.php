<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Jadwal Pelatihan - {{ $pelatihan->kode_pelatihan }}</title>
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
        .grid-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .grid-table th,
        .grid-table td {
            border: 1px solid #000000;
            padding: 2px 3px;
            font-size: 7.5px;
        }
        .grid-table th {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            background-color: #F8FAFC;
        }
        .day-date {
            font-weight: normal;
            font-size: 7px;
        }
        .cell-no {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
        }
        .cell-jam {
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
        }
        .cell-pelajaran {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            word-wrap: break-word;
            line-height: 1.25;
        }
        .cell-inst {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
        }
        .cell-off {
            background-color: #D9D9D9;
        }
        .cell-isoma {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            letter-spacing: 2px;
            background-color: #F1F5F9;
        }
        .cell-off-isoma {
            background-color: #D1D5DB;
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
            font-size: 8px;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 2px;
        }
        .legend-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .legend-table td {
            font-size: 7.5px;
            padding: 1px 2px;
            vertical-align: top;
        }
        .legend-code {
            width: 68px;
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
            font-size: 8.5px;
            line-height: 1.3;
        }
        .sig-space {
            height: 42px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .form-footer {
            margin-top: 6px;
            font-size: 7.5px;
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
                    <div class="kop-upt">UPT BALAI LATIHAN KERJA SURABAYA</div>
                    <div class="kop-alamat">Jl. Dukuh Menanggal III/29 Gayungan - Surabaya</div>
                </td>
            </tr>
        </table>

        <div class="doc-title">JADWAL PELATIHAN</div>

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

        <table class="grid-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 22px;">NO</th>
                    <th rowspan="2" style="width: 66px;">JAM</th>
                    @foreach($week['days'] as $day)
                        <th colspan="2">
                            {{ $day['hari'] }}<br>
                            <span class="day-date">{{ $day['tanggal_short'] }}</span>
                        </th>
                    @endforeach
                </tr>
                <tr>
                    @foreach($week['days'] as $day)
                        <th style="font-size: 7px;">PELAJARAN</th>
                        <th style="width: 26px; font-size: 7px;">INST</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($morningSlots as $slotNum => $jamLabel)
                    <tr>
                        <td class="cell-no">{{ $slotNum }}</td>
                        <td class="cell-jam">{{ $jamLabel }}</td>
                        @foreach($week['days'] as $dayIdx => $day)
                            @php
                                $cell = $week['grid'][$dayIdx][$slotNum];
                            @endphp
                            @if($cell['type'] === 'session')
                                <td rowspan="{{ $cell['rowspan'] }}" class="cell-pelajaran">{{ $cell['pelajaran'] }}</td>
                                <td rowspan="{{ $cell['rowspan'] }}" class="cell-inst">{{ $cell['inst'] }}</td>
                            @elseif($cell['type'] === 'empty')
                                <td class="{{ $day['has_jadwal'] ? '' : 'cell-off' }}">&nbsp;</td>
                                <td class="{{ $day['has_jadwal'] ? '' : 'cell-off' }}">&nbsp;</td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach

                <tr>
                    <td class="cell-no">&nbsp;</td>
                    <td class="cell-jam">11.45 - 12.45</td>
                    @foreach($week['days'] as $day)
                        @if($day['has_jadwal'])
                            <td colspan="2" class="cell-isoma">ISOMA</td>
                        @else
                            <td colspan="2" class="cell-off-isoma">&nbsp;</td>
                        @endif
                    @endforeach
                </tr>

                @foreach($afternoonSlots as $slotNum => $jamLabel)
                    <tr>
                        <td class="cell-no">{{ $slotNum }}</td>
                        <td class="cell-jam">{{ $jamLabel }}</td>
                        @foreach($week['days'] as $dayIdx => $day)
                            @php
                                $cell = $week['grid'][$dayIdx][$slotNum];
                            @endphp
                            @if($cell['type'] === 'session')
                                <td rowspan="{{ $cell['rowspan'] }}" class="cell-pelajaran">{{ $cell['pelajaran'] }}</td>
                                <td rowspan="{{ $cell['rowspan'] }}" class="cell-inst">{{ $cell['inst'] }}</td>
                            @elseif($cell['type'] === 'empty')
                                <td class="{{ $day['has_jadwal'] ? '' : 'cell-off' }}">&nbsp;</td>
                                <td class="{{ $day['has_jadwal'] ? '' : 'cell-off' }}">&nbsp;</td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="bottom-wrapper">
            <tr>
                <td class="bottom-left">
                    <div class="legend-title">KETERANGAN KODE INSTRUKTUR</div>
                    <table class="legend-table">
                        @forelse($week['instructors'] as $kodeInst => $namaInst)
                            <tr>
                                <td class="legend-code">{{ $kodeInst }}</td>
                                <td class="legend-eq">=</td>
                                <td>{{ $namaInst }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td>-</td>
                            </tr>
                        @endforelse
                    </table>

                    <div class="legend-title">KETERANGAN KODE UNIT PELATIHAN</div>
                    <table class="legend-table">
                        @forelse($week['units'] as $kodeUnit => $judulUnit)
                            <tr>
                                <td class="legend-code">{{ $kodeUnit }}</td>
                                <td class="legend-eq">=</td>
                                <td>{{ $judulUnit }}</td>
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

        <div class="form-footer">UPT.PK-SBY/PS/FR/23, 01 Agustus 2010</div>
    </div>
@endforeach
</body>
</html>
