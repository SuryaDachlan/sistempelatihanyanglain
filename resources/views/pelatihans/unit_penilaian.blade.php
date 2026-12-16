@extends('layouts.app')

@section('title', 'Penilaian Unit - ' . $kurikulum->nama_materi)

@section('content')
@php($returnTab = in_array(request('from'), ['kurikulum', 'barang', 'siswa'], true) ? request('from') : 'siswa')
<div x-data="{
    gradeModal: false,
    selectedSiswa: null,
    addUnitBarangModal: false,
    editUnitBarangModal: false,
    selectedBarang: null,
    gradeForm: {
        status: 'K',
        catatan: ''
    },
    openUnitGradeModal(siswa, nilai = null) {
        this.selectedSiswa = siswa;
        this.gradeForm = {
            status: nilai ? ((nilai.predikat === 'Kompeten' || nilai.predikat === 'K') ? 'K' : 'BK') : 'K',
            catatan: nilai && nilai.catatan ? nilai.catatan : ''
        };
        this.gradeModal = true;
    }
}" class="space-y-6">

    <div class="flex items-center flex-wrap gap-2 text-xs text-slate-500">
        <a href="{{ route('kejuruans.index') }}" class="hover:text-slate-900 font-medium transition-colors">Kejuruan</a>
        <span class="text-slate-300">/</span>
        @if($pelatihan->kejuruan)
            <a href="{{ route('kejuruans.pelatihans.index', $pelatihan->kejuruan) }}" class="hover:text-slate-900 font-medium transition-colors">{{ $pelatihan->kejuruan->nama_kejuruan }}</a>
            <span class="text-slate-300">/</span>
        @endif
        <a href="{{ route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => $returnTab]) }}" class="hover:text-slate-900 font-medium transition-colors">{{ $pelatihan->nama_pelatihan }}</a>
        <span class="text-slate-300">/</span>
        <span class="font-semibold text-slate-900">{{ $kurikulum->nama_materi }}</span>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono font-semibold text-[11px] text-sky-700 bg-sky-50 ring-1 ring-inset ring-sky-600/20 px-2.5 py-0.5 rounded-md tabular-nums">
                    {{ $kurikulum->unitKompetensi?->kode_unit ?? $kurikulum->kode_materi }}
                </span>
                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-white text-slate-700 ring-1 ring-inset ring-slate-200 tabular-nums">
                    {{ $kurikulum->total_jam }} JP (Teori {{ $kurikulum->teori_jam }} JP &bull; Praktek {{ $kurikulum->praktek_jam }} JP)
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">{{ $kurikulum->nama_materi }}</h1>
            @if($kurikulum->unitKompetensi)
                <p class="text-xs sm:text-sm text-slate-600">
                    Unit SKKNI: <span class="font-semibold text-slate-900">{{ $kurikulum->unitKompetensi->kode_unit }}</span> &ndash; {{ $kurikulum->unitKompetensi->nama_uk }}
                </p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if(! $canGrade)
                <span class="px-3 py-1.5 rounded-lg bg-white ring-1 ring-inset ring-slate-200 text-xs font-semibold text-slate-600">
                    Mode Baca (Read-Only)
                </span>
            @endif
            <a href="{{ route('pelatihans.units.penilaian.export-pdf', [$pelatihan, $kurikulum]) }}" class="h-[38px] px-3.5 bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5">
                <svg class="w-4 h-4 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                <span>Download PDF Penilaian</span>
            </a>
            <a href="{{ route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => $returnTab]) }}" class="h-[38px] px-3.5 bg-white border border-slate-300 hover:bg-slate-50 active:scale-[0.98] text-slate-700 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5">
                <span>Kembali ke Detail Pelatihan</span>
            </a>
        </div>
    </div>

    @if($isInstrukturDua)
        <div class="p-4 rounded-xl bg-white border border-slate-200/90 border-l-4 border-l-sky-500 shadow-xs text-xs text-slate-700">
            Anda terdaftar sebagai Instruktur 2 pada pelatihan ini (Mode Baca). Penilaian status kompetensi hanya dapat dilakukan oleh Instruktur 1.
        </div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Peserta</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $summary['total'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs">
            <p class="text-xs font-semibold text-emerald-700 uppercase tracking-wide">K — Kompeten</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $summary['kompeten'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs">
            <p class="text-xs font-semibold text-rose-700 uppercase tracking-wide">BK — Belum Kompeten</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $summary['belum_kompeten'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Belum Dinilai</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $summary['belum_dinilai'] }}</p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight text-slate-900">Daftar Penilaian Kompetensi Siswa</h2>
                <p class="text-xs text-slate-500 mt-0.5">Penetapan status K (Kompeten) dan BK (Belum Kompeten) khusus untuk unit ini.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                    <tr>
                        <th class="py-3.5 px-5">Nama &amp; Nomor Induk Siswa</th>
                        <th class="py-3.5 px-5">Status Kompetensi</th>
                        <th class="py-3.5 px-5">Catatan Evaluasi</th>
                        @if($canGrade)
                            <th class="py-3.5 px-5 text-right">Aksi Penilaian</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/80 bg-white">
                    @forelse($siswas as $siswa)
                        @php($nilai = $penilaianBySiswa[$siswa->id_siswa] ?? null)
                        <tr class="hover:bg-sky-50/40 transition-colors">
                            <td class="py-3.5 px-5">
                                <div class="font-semibold text-slate-900 text-xs sm:text-sm">{{ $siswa->nama }}</div>
                                <div class="text-[11px] font-mono text-sky-700 font-semibold mt-0.5 tabular-nums">{{ $siswa->nomor_induk }}</div>
                            </td>
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                @if($nilai === null)
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-600/20">
                                        Belum Dinilai
                                    </span>
                                @elseif($nilai->isKompeten())
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        K — Kompeten
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                        BK — Belum Kompeten
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-slate-700">
                                {{ $nilai?->catatan ?: '-' }}
                            </td>
                            @if($canGrade)
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <button @click="openUnitGradeModal({{ \Illuminate\Support\Js::from(['id_siswa' => $siswa->id_siswa, 'nama' => $siswa->nama, 'nomor_induk' => $siswa->nomor_induk]) }}, {{ $nilai ? \Illuminate\Support\Js::from(['predikat' => $nilai->predikat, 'catatan' => $nilai->catatan]) : 'null' }})"
                                        type="button"
                                        class="h-8 px-3 rounded-lg text-[11px] font-semibold active:scale-[0.98] transition-all duration-150 {{ $nilai ? 'bg-white border border-slate-200/90 text-slate-700 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200' : 'bg-[#3192D3] hover:bg-[#267CB8] text-white shadow-xs' }}">
                                        {{ $nilai ? 'Edit Status' : 'Beri Nilai' }}
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canGrade ? 4 : 3 }}" class="p-6">
                                <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                    Belum ada peserta yang terdaftar pada pelatihan ini.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($canGrade)
    <template x-teleport="body">
    <div x-show="gradeModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="gradeModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Penilaian Kompetensi Unit</h3>
                <button @click="gradeModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <template x-if="selectedSiswa">
                <form action="{{ route('pelatihans.units.penilaians.store', [$pelatihan, $kurikulum]) }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    <input type="hidden" name="id_siswa" :value="selectedSiswa.id_siswa">
                    <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                        <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/90 space-y-1">
                            <span class="text-[10px] text-slate-500 font-semibold uppercase tracking-wider block">Peserta Pelatihan</span>
                            <div class="font-semibold text-slate-900 text-sm" x-text="selectedSiswa.nama"></div>
                            <div class="text-[11px] text-slate-500 font-mono tabular-nums" x-text="'Nomor Induk: ' + selectedSiswa.nomor_induk"></div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/90 space-y-0.5">
                            <span class="text-[10px] text-slate-500 font-semibold uppercase tracking-wider block">Unit / Materi Penilaian</span>
                            <div class="font-semibold text-slate-900 text-xs">{{ $kurikulum->kode_materi }} &ndash; {{ $kurikulum->nama_materi }}</div>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Status Kompetensi <span class="text-rose-600">*</span></label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="cursor-pointer rounded-xl border p-3 transition-all duration-150 flex items-center gap-3"
                                    :class="gradeForm.status === 'K' ? 'bg-emerald-50 border-emerald-400 ring-2 ring-emerald-500/20' : 'bg-white border-slate-300 hover:bg-slate-50'">
                                    <input type="radio" name="status" value="K" x-model="gradeForm.status" required class="text-emerald-600 focus:ring-emerald-500">
                                    <div>
                                        <span class="block text-xs font-bold text-emerald-700">K — Kompeten</span>
                                        <span class="block text-[11px] text-slate-500">Memenuhi standar unit</span>
                                    </div>
                                </label>
                                <label class="cursor-pointer rounded-xl border p-3 transition-all duration-150 flex items-center gap-3"
                                    :class="gradeForm.status === 'BK' ? 'bg-rose-50 border-rose-400 ring-2 ring-rose-500/20' : 'bg-white border-slate-300 hover:bg-slate-50'">
                                    <input type="radio" name="status" value="BK" x-model="gradeForm.status" required class="text-rose-600 focus:ring-rose-500">
                                    <div>
                                        <span class="block text-xs font-bold text-rose-700">BK — Belum Kompeten</span>
                                        <span class="block text-[11px] text-slate-500">Perlu pendalaman materi</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Catatan Evaluasi Instruktur</label>
                            <textarea name="catatan" x-model="gradeForm.catatan" rows="2" placeholder="Uraian rekomendasi, kelebihan, atau perbaikan siswa..."
                                class="simpel-form-textarea w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 resize-y focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition"></textarea>
                        </div>
                    </div>

                    <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                        <button @click="gradeModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                        <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Simpan Status Kompetensi</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
    </template>
    @endif

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight text-slate-900">Matriks Penilaian KUK (3x Uji)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Penilaian berbasis kompetensi per Elemen Kompetensi (EK) dan Kriteria Unjuk Kerja (KUK) dengan maksimal 3 kesempatan uji.</p>
            </div>
        </div>

        @if($kriteriaList->isNotEmpty())
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-200/80 space-y-2.5 text-xs text-slate-700">
                <div class="font-semibold text-slate-900 text-[11px] uppercase tracking-wider">Daftar Elemen Kompetensi &amp; KUK</div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($elemenList as $ek)
                        <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 space-y-1">
                            <div class="font-semibold text-slate-900">{{ $ek['kode'] }}: {{ $ek['nama_elemen'] }}</div>
                            <ul class="space-y-0.5 text-[11px] text-slate-600">
                                @foreach($ek['kuks'] as $kuk)
                                    <li><span class="font-mono font-semibold text-sky-700">{{ $kuk['kode'] }}</span> &ndash; {{ $kuk['deskripsi'] }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>

            @if($canGrade)
                <form action="{{ route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulum]) }}" method="POST">
                    @csrf
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700 border-collapse">
                    <thead class="bg-slate-100/90 text-slate-800 text-[11px] font-semibold">
                        <tr class="border-b border-slate-300">
                            <th rowspan="3" class="py-2.5 px-3 border-r border-slate-300 text-center align-middle w-10">No</th>
                            <th rowspan="3" class="py-2.5 px-4 border-r border-slate-300 align-middle min-w-[190px] sticky left-0 bg-slate-100 z-10">Nama Peserta</th>
                            @foreach($elemenList as $ek)
                                <th colspan="{{ $ek['kuks']->count() * 3 }}" class="py-2 px-3 border-r border-slate-300 text-center">{{ $ek['kode'] }}</th>
                            @endforeach
                            <th rowspan="2" class="py-2 px-3 text-center align-middle min-w-[115px]">Hasil Akhir</th>
                        </tr>
                        <tr class="border-b border-slate-300">
                            @foreach($kriteriaList as $kuk)
                                <th colspan="3" class="py-1.5 px-2 border-r border-slate-300 text-center font-mono text-sky-700">{{ $kuk['kode'] }}</th>
                            @endforeach
                        </tr>
                        <tr class="border-b border-slate-300 text-[10px] text-slate-600">
                            @foreach($kriteriaList as $kuk)
                                <th class="py-1.5 px-1.5 border-r border-slate-300 text-center min-w-[54px]">1</th>
                                <th class="py-1.5 px-1.5 border-r border-slate-300 text-center min-w-[54px]">2</th>
                                <th class="py-1.5 px-1.5 border-r border-slate-300 text-center min-w-[54px]">3</th>
                            @endforeach
                            <th class="py-1.5 px-3 text-center">K / BK</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse($siswas as $siswa)
                            @php($nilai = $penilaianBySiswa[$siswa->id_siswa] ?? null)
                            <tr class="hover:bg-sky-50/40 transition-colors">
                                <td class="py-2.5 px-3 border-r border-slate-200 text-center font-semibold text-slate-900 tabular-nums">{{ $loop->iteration }}</td>
                                <td class="py-2.5 px-4 border-r border-slate-200 sticky left-0 bg-white z-10">
                                    <div class="font-semibold text-slate-900">{{ $siswa->nama }}</div>
                                    <div class="text-[10px] font-mono text-slate-500 tabular-nums">{{ $siswa->nomor_induk }}</div>
                                </td>
                                @foreach($kriteriaList as $kuk)
                                    @php($rec = $penilaianKukByKey[$siswa->id_siswa][$kuk['id_kriteria']] ?? null)
                                    @foreach([1, 2, 3] as $attempt)
                                        @php($fieldName = 'percobaan_'.$attempt)
                                        @php($val = $rec?->$fieldName)
                                        <td class="py-2 px-1 border-r border-slate-200 text-center">
                                            @if($canGrade)
                                                <select name="penilaian[{{ $siswa->id_siswa }}][{{ $kuk['id_kriteria'] }}][{{ $fieldName }}]"
                                                    class="w-full h-7 px-1 rounded border border-slate-300 bg-white text-[11px] font-semibold text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                                    <option value="" {{ $val === null ? 'selected' : '' }}>-</option>
                                                    <option value="K" {{ $val === 'K' ? 'selected' : '' }}>K</option>
                                                    <option value="BK" {{ $val === 'BK' ? 'selected' : '' }}>BK</option>
                                                </select>
                                            @else
                                                @if($val === 'K')
                                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 text-[10px] font-bold">K</span>
                                                @elseif($val === 'BK')
                                                    <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 text-[10px] font-bold">BK</span>
                                                @else
                                                    <span class="text-slate-400">-</span>
                                                @endif
                                            @endif
                                        </td>
                                    @endforeach
                                @endforeach
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    @if($nilai === null)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-600/20">-</span>
                                    @elseif($nilai->isKompeten())
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">K — Kompeten</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">BK — Belum Kompeten</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 3 + ($kriteriaList->count() * 3) }}" class="p-6">
                                    <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                        Belum ada peserta yang terdaftar pada pelatihan ini.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($canGrade && $siswas->isNotEmpty())
                <div class="px-6 py-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[11px] text-slate-500">Hasil Akhir Unit akan tersinkronisasi otomatis menjadi Kompeten (K) bila seluruh KUK berstatus K pada kesempatan terakhir yang terisi.</p>
                    <button type="submit" class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg shadow-xs transition-all duration-150">
                        Simpan Matriks KUK
                    </button>
                </div>
                </form>
            @elseif($canGrade)
                </form>
            @endif
        @else
            <div class="p-6">
                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-xs text-slate-500">
                    Unit kompetensi ini belum memiliki daftar Elemen Kompetensi &amp; KUK. Penilaian peserta dilakukan menggunakan status langsung K / BK pada tabel Daftar Penilaian Kompetensi Siswa di atas.
                </div>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight text-slate-900">Barang / Bahan Unit ({{ $unitBarangs->count() }})</h2>
                <p class="text-xs text-slate-500 mt-0.5">Daftar pengajuan alat dan bahan habis pakai yang terikat khusus pada unit kompetensi ini.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('pelatihans.units.barangs.export-pdf', [$pelatihan, $kurikulum]) }}" class="h-[38px] px-3.5 bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                    <svg class="w-4 h-4 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                    <span>Download PDF Bahan Unit</span>
                </a>

                @if($canManageBarang)
                    <button @click="addUnitBarangModal = true" type="button" class="h-[38px] px-3.5 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                        <span>Tambah Barang Unit</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                    <tr>
                        <th class="py-3.5 px-5">Nama Barang &amp; Spesifikasi</th>
                        <th class="py-3.5 px-5">Kategori</th>
                        <th class="py-3.5 px-5 text-center">Jumlah &amp; Satuan</th>
                        <th class="py-3.5 px-5">Ketersediaan</th>
                        <th class="py-3.5 px-5">Keterangan</th>
                        @if($canManageBarang)
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/80 bg-white">
                    @forelse($unitBarangs as $brg)
                        <tr class="hover:bg-sky-50/40 transition-colors align-top">
                            <td class="py-3.5 px-5">
                                <div class="font-semibold text-slate-900">{{ $brg->nama_bahan_baku }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $brg->spesifikasi ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-md text-[10px] font-semibold uppercase bg-slate-100 text-slate-800 ring-1 ring-inset ring-slate-200">
                                    {{ str_replace('_', ' ', $brg->kategori) }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-center font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                {{ $brg->jumlah_pakai }} {{ $brg->satuan }}
                            </td>
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                @if($brg->status === 'disetujui')
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        Disetujui
                                    </span>
                                @elseif($brg->status === 'tersedia')
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20">
                                        Tersedia
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                        Diajukan
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-slate-700">
                                {{ $brg->keterangan ?? '-' }}
                            </td>
                            @if($canManageBarang)
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button @click="selectedBarang = {{ \Illuminate\Support\Js::from(['id_bahan' => $brg->id_bahan, 'id_kurikulum' => $brg->id_kurikulum, 'nama_bahan_baku' => $brg->nama_bahan_baku, 'kategori' => $brg->kategori, 'jumlah_pakai' => $brg->jumlah_pakai, 'satuan' => $brg->satuan, 'spesifikasi' => $brg->spesifikasi, 'status' => $brg->status, 'keterangan' => $brg->keterangan]) }}; editUnitBarangModal = true" type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] transition-all duration-150">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                        </button>
                                        <form action="{{ route('barangs.destroy', $brg) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus barang unit ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="redirect_context" value="unit">
                                            <input type="hidden" name="redirect_kurikulum_id" value="{{ $kurikulum->id_kurikulum }}">
                                            <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 active:scale-[0.98] transition-all duration-150">
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManageBarang ? 6 : 5 }}" class="p-6">
                                <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                    Belum ada kebutuhan barang/bahan yang dicatat untuk unit kompetensi ini.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($canManageBarang)
    <template x-teleport="body">
    <div x-show="addUnitBarangModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="addUnitBarangModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Tambah Barang / Bahan Unit</h3>
                <button @click="addUnitBarangModal = false" type="button" class="w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('barangs.store', $pelatihan) }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" name="id_kurikulum" value="{{ $kurikulum->id_kurikulum }}">
                <input type="hidden" name="redirect_context" value="unit">
                <input type="hidden" name="redirect_kurikulum_id" value="{{ $kurikulum->id_kurikulum }}">
                <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/90 text-xs">
                        <span class="text-slate-500 block text-[10px] font-semibold uppercase tracking-wider">Unit Kompetensi Terikat</span>
                        <span class="font-semibold text-slate-900 mt-0.5 block">{{ $kurikulum->unitKompetensi?->kode_unit ?? $kurikulum->kode_materi }} &ndash; {{ $kurikulum->nama_materi }}</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Nama Barang / Bahan <span class="text-rose-600">*</span></label>
                            <input type="text" name="nama_barang" required placeholder="Contoh: Kabel UTP Cat 6"
                                class="w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Kategori <span class="text-rose-600">*</span></label>
                            <select name="kategori" required class="w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="bahan_habis_pakai">Bahan Habis Pakai</option>
                                <option value="alat">Alat Utama</option>
                                <option value="atk">ATK &amp; Modul</option>
                                <option value="sarana">Sarana / Prasarana</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Jumlah <span class="text-rose-600">*</span></label>
                            <input type="number" name="jumlah" value="1" min="1" required
                                class="w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Satuan <span class="text-rose-600">*</span></label>
                            <input type="text" name="satuan" value="Unit" required placeholder="Unit / Pcs / Roll"
                                class="w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Ketersediaan</label>
                            <select name="status" class="w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="diajukan">Diajukan</option>
                                <option value="tersedia">Tersedia di Lab</option>
                                <option value="disetujui">Disetujui</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Spesifikasi Teknis</label>
                        <textarea name="spesifikasi" rows="2" placeholder="Merk, tipe, kapasitas..."
                            class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition"></textarea>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Keterangan</label>
                        <input type="text" name="keterangan" placeholder="Kebutuhan praktek unit kompetensi"
                            class="w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>
                </div>

                <div class="bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button @click="addUnitBarangModal = false" type="button" class="h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                    <button type="submit" class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Simpan Barang Unit</button>
                </div>
            </form>
        </div>
    </div>
    </template>

    <template x-teleport="body">
    <div x-show="editUnitBarangModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="editUnitBarangModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Edit Barang Unit</h3>
                <button @click="editUnitBarangModal = false" type="button" class="w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <template x-if="selectedBarang">
                <form :action="'{{ url('/barangs') }}/' + selectedBarang.id_bahan" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="id_kurikulum" value="{{ $kurikulum->id_kurikulum }}">
                    <input type="hidden" name="redirect_context" value="unit">
                    <input type="hidden" name="redirect_kurikulum_id" value="{{ $kurikulum->id_kurikulum }}">
                    <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="sm:col-span-2">
                                <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Nama Barang / Bahan <span class="text-rose-600">*</span></label>
                                <input type="text" name="nama_barang" :value="selectedBarang.nama_bahan_baku" required
                                    class="w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div>
                                <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Kategori <span class="text-rose-600">*</span></label>
                                <select name="kategori" x-model="selectedBarang.kategori" required class="w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    <option value="bahan_habis_pakai">Bahan Habis Pakai</option>
                                    <option value="alat">Alat Utama</option>
                                    <option value="atk">ATK &amp; Modul</option>
                                    <option value="sarana">Sarana / Prasarana</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Jumlah <span class="text-rose-600">*</span></label>
                                <input type="number" name="jumlah" :value="selectedBarang.jumlah_pakai" min="1" required
                                    class="w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div>
                                <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Satuan <span class="text-rose-600">*</span></label>
                                <input type="text" name="satuan" :value="selectedBarang.satuan" required
                                    class="w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div>
                                <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Ketersediaan</label>
                                <select name="status" x-model="selectedBarang.status" class="w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    <option value="diajukan">Diajukan</option>
                                    <option value="tersedia">Tersedia di Lab</option>
                                    <option value="disetujui">Disetujui</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Spesifikasi Teknis</label>
                            <textarea name="spesifikasi" x-model="selectedBarang.spesifikasi" rows="2"
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition"></textarea>
                        </div>

                        <div>
                            <label class="block text-[13px] font-semibold text-slate-700 mb-1.5">Keterangan</label>
                            <input type="text" name="keterangan" x-model="selectedBarang.keterangan"
                                class="w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div class="bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                        <button @click="editUnitBarangModal = false" type="button" class="h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                        <button type="submit" class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Perbarui Barang Unit</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
    </template>
    @endif

</div>
@endsection
