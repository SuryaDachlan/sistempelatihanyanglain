<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Penggunaan Bahan Pelatihan - {{ $pelatihan->kode_pelatihan }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5pt;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .page-break {
            page-break-before: always;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #000000;
            margin-bottom: 10px;
        }
        .kop-table td {
            text-align: center;
            padding-bottom: 6px;
            line-height: 1.3;
        }
        .kop-prov,
        .kop-dinas {
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 0.3px;
        }
        .kop-upt {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .kop-alamat {
            font-size: 9pt;
        }
        .doc-title {
            text-align: center;
            font-size: 11.5pt;
            font-weight: bold;
            margin: 8px 0 2px 0;
            letter-spacing: 0.4px;
        }
        .doc-subtitle {
            text-align: center;
            font-size: 10.5pt;
            font-weight: bold;
            margin: 0 0 12px 0;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .info-table td {
            padding: 2px 3px;
            font-size: 9.5pt;
            vertical-align: top;
        }
        .info-label {
            width: 185px;
            font-weight: bold;
            white-space: nowrap;
        }
        .info-colon {
            width: 10px;
            text-align: center;
            font-weight: bold;
        }
        .bahan-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .bahan-table th,
        .bahan-table td {
            border: 1px solid #000000;
            padding: 5px 6px;
            font-size: 9pt;
            vertical-align: top;
            word-wrap: break-word;
        }
        .bahan-table th {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            background-color: #F8FAFC;
        }
        .cell-center {
            text-align: center;
            vertical-align: middle;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .sig-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 9.5pt;
            line-height: 1.35;
        }
        .sig-space {
            height: 54px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
@foreach($pages as $page)
    <div @if(! $loop->first) class="page-break" @endif>
        <table class="kop-table">
            <tr>
                <td>
                    <div class="kop-prov">PEMERINTAH PROVINSI JAWA TIMUR</div>
                    <div class="kop-dinas">DINAS TENAGA KERJA DAN TRANSMIGRASI</div>
                    <div class="kop-upt">UPT. BALAI LATIHAN KERJA SURABAYA</div>
                    <div class="kop-alamat">Jl. Dukuh Menanggal III/29 Gayungan SURABAYA</div>
                </td>
            </tr>
        </table>

        <div class="doc-title">DAFTAR PENGGUNAAN BAHAN PELATIHAN</div>
        <div class="doc-subtitle">KEJURUAN {{ $kejuruanNama }}</div>

        <table class="info-table">
            <tr>
                <td class="info-label">NAMA PELATIHAN / KELAS</td>
                <td class="info-colon">:</td>
                <td>{{ $pelatihan->nama_pelatihan }}</td>
            </tr>
            <tr>
                <td class="info-label">UNIT KOMPETENSI</td>
                <td class="info-colon">:</td>
                <td>{{ $page['unit_label'] }}</td>
            </tr>
        </table>

        <table class="bahan-table">
            <thead>
                <tr>
                    <th style="width: 7%;">NO</th>
                    <th style="width: 39%;">NAMA BAHAN</th>
                    <th style="width: 12%;">JUMLAH</th>
                    <th style="width: 14%;">SATUAN</th>
                    <th style="width: 28%;">KETERANGAN</th>
                </tr>
            </thead>
            <tbody>
                @forelse($page['barangs'] as $brg)
                    <tr>
                        <td class="cell-center">{{ $loop->iteration }}</td>
                        <td>
                            <div style="font-weight: bold;">{{ $brg->nama_bahan_baku }}</div>
                            @if($brg->spesifikasi)
                                <div style="font-size: 8pt; margin-top: 2px;">{{ $brg->spesifikasi }}</div>
                            @endif
                        </td>
                        <td class="cell-center">{{ $brg->jumlah_pakai }}</td>
                        <td class="cell-center">{{ $brg->satuan }}</td>
                        <td>{{ $brg->keterangan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="cell-center" style="padding: 14px;">
                            Belum ada daftar penggunaan bahan yang tercatat pada unit ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="sig-table">
            <tr>
                <td>
                    <div>Instruktur,</div>
                    <div class="sig-space"></div>
                    @if($page['instruktur_nama'] !== '')
                        <div class="sig-name">{{ $page['instruktur_nama'] }}</div>
                    @else
                        <div>_________________________</div>
                    @endif
                </td>
                <td>
                    <div>Surabaya, {{ $tanggalCetak }}</div>
                    <div>Ketua Kelas</div>
                    <div class="sig-space"></div>
                    <div>_________________________</div>
                </td>
            </tr>
        </table>
    </div>
@endforeach
</body>
</html>
