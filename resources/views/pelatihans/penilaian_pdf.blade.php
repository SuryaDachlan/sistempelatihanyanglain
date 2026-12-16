<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Form Penilaian Pelatihan Berbasis Kompetensi - {{ $pelatihan->kode_pelatihan }}</title>
    @php
        $subCols = $kriteriaList->count() * 3;
        $cellFontPt = $subCols > 36 ? 5.5 : ($subCols > 21 ? 6.5 : 7.5);
    @endphp
    <style>
        @page {
            size: A4 landscape;
            margin: 9mm 10mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .doc-title {
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            margin: 0 0 8px 0;
            letter-spacing: 0.4px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .info-table td {
            padding: 1.5px 2px;
            font-size: 8.5pt;
            vertical-align: top;
        }
        .info-label {
            width: 120px;
            font-weight: bold;
            white-space: nowrap;
        }
        .info-colon {
            width: 10px;
            text-align: center;
            font-weight: bold;
        }
        .matrix-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .matrix-table th,
        .matrix-table td {
            border: 1px solid #000000;
            padding: 2px 1.5px;
            font-size: {{ $cellFontPt }}pt;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .matrix-table th {
            text-align: center;
            font-weight: bold;
            background-color: #F8FAFC;
        }
        .cell-center {
            text-align: center;
        }
        .cell-left {
            text-align: left;
            padding-left: 4px;
        }
        .bottom-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }
        .bottom-left {
            width: 66%;
            vertical-align: top;
            padding-right: 14px;
        }
        .bottom-right {
            width: 34%;
            vertical-align: top;
            text-align: center;
        }
        .notes-title {
            font-size: 8pt;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 3px;
        }
        .notes-list {
            font-size: 7.5pt;
            line-height: 1.35;
        }
        .notes-item {
            margin-bottom: 2px;
        }
        .sig-block {
            font-size: 8.5pt;
            line-height: 1.35;
            text-align: center;
        }
        .sig-space {
            height: 44px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="doc-title">FORM PENILAIAN PELATIHAN BERBASIS KOMPETENSI</div>

    <table class="info-table">
        <tr>
            <td class="info-label">Program Pelatihan</td>
            <td class="info-colon">:</td>
            <td>{{ strtoupper((string) $pelatihan->nama_pelatihan) }}</td>
        </tr>
        <tr>
            <td class="info-label">Judul Unit</td>
            <td class="info-colon">:</td>
            <td>{{ $unitTitle }}</td>
        </tr>
        <tr>
            <td class="info-label">Kode Unit</td>
            <td class="info-colon">:</td>
            <td>{{ $unitCode }}</td>
        </tr>
    </table>

    @if($kriteriaList->isNotEmpty())
        <table class="matrix-table">
            <thead>
                <tr>
                    <th rowspan="3" style="width: 24px;">NO</th>
                    <th rowspan="3" style="width: 135px;">NAMA PESERTA PELATIHAN</th>
                    @foreach($elemenList as $ek)
                        <th colspan="{{ $ek['kuks']->count() * 3 }}">{{ $ek['kode'] }}</th>
                    @endforeach
                    <th rowspan="2" style="width: 64px;">HASIL AKHIR</th>
                </tr>
                <tr>
                    @foreach($kriteriaList as $kuk)
                        <th colspan="3">{{ $kuk['kode'] }}</th>
                    @endforeach
                </tr>
                <tr>
                    @foreach($kriteriaList as $kuk)
                        <th>1</th>
                        <th>2</th>
                        <th>3</th>
                    @endforeach
                    <th>K / BK</th>
                </tr>
            </thead>
            <tbody>
                @forelse($siswas as $siswa)
                    @php
                        $nilai = $penilaianBySiswa[$siswa->id_siswa] ?? null;
                    @endphp
                    <tr>
                        <td class="cell-center" style="font-weight: bold;">{{ $loop->iteration }}</td>
                        <td class="cell-left">{{ $siswa->nama }}</td>
                        @foreach($kriteriaList as $kuk)
                            @php
                                $rec = $penilaianKukByKey[$siswa->id_siswa][$kuk['id_kriteria']] ?? null;
                            @endphp
                            <td class="cell-center" style="font-weight: bold;">{{ $rec?->percobaan_1 ?? '' }}</td>
                            <td class="cell-center" style="font-weight: bold;">{{ $rec?->percobaan_2 ?? '' }}</td>
                            <td class="cell-center" style="font-weight: bold;">{{ $rec?->percobaan_3 ?? '' }}</td>
                        @endforeach
                        <td class="cell-center" style="font-weight: bold;">
                            {{ $nilai ? ($nilai->isKompeten() ? 'Kompeten' : 'Belum Kompeten') : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 3 + ($kriteriaList->count() * 3) }}" class="cell-center" style="padding: 10px;">
                            Belum ada peserta yang terdaftar pada pelatihan ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table class="matrix-table">
            <thead>
                <tr>
                    <th style="width: 6%;">NO</th>
                    <th style="width: 54%;">NAMA PESERTA PELATIHAN</th>
                    <th style="width: 18%;">STATUS PENILAIAN (K / BK)</th>
                    <th style="width: 22%;">HASIL AKHIR</th>
                </tr>
            </thead>
            <tbody>
                @forelse($siswas as $siswa)
                    @php
                        $nilai = $penilaianBySiswa[$siswa->id_siswa] ?? null;
                    @endphp
                    <tr>
                        <td class="cell-center" style="font-weight: bold;">{{ $loop->iteration }}</td>
                        <td class="cell-left">{{ $siswa->nama }}</td>
                        <td class="cell-center" style="font-weight: bold;">{{ $nilai ? $nilai->kode_kompetensi : '-' }}</td>
                        <td class="cell-center" style="font-weight: bold;">
                            {{ $nilai ? ($nilai->isKompeten() ? 'Kompeten' : 'Belum Kompeten') : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="cell-center" style="padding: 10px;">
                            Belum ada peserta yang terdaftar pada pelatihan ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <table class="bottom-table">
        <tr>
            <td class="bottom-left">
                <div class="notes-title">CATATAN</div>
                <div class="notes-list">
                    <div class="notes-item">- Setiap kolom KUK diisi dengan keterangan K ( Kompeten ) dan BK ( Belum Kompeten )</div>
                    <div class="notes-item">- Jika ada satu KUK dalam suatu elemen kompetensi belum kompeten, maka peserta pelatihan dianggap belum kompeten dan wajib mengulang materi pelatihan</div>
                    <div class="notes-item">- Setiap peserta pelatihan mempunyai kesempatan dinilai sebanyak 3 kali</div>
                    <div class="notes-item">- Jika hasil akhir penilaian ada elemen kompetensi yang belum kompeten, maka peserta dianggap belum kompeten pada unit tersebut</div>
                </div>
            </td>
            <td class="bottom-right">
                <div class="sig-block">
                    <div>Surabaya, {{ $tanggalCetak }}</div>
                    <div>Instruktur,</div>
                    <div class="sig-space"></div>
                    @if($signerNama !== '')
                        <div class="sig-name">{{ $signerNama }}</div>
                    @else
                        <div>_________________________</div>
                    @endif
                    <div>{{ $signerNip }}</div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
