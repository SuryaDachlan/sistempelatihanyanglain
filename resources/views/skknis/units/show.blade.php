@extends('layouts.app')

@section('title', 'Unit Kompetensi - ' . $unitKompetensi->nama_uk)

@section('content')
<div class="space-y-6">

    <div class="flex items-center flex-wrap gap-2 text-xs text-slate-500">
        <a href="{{ route('skknis.index') }}" class="hover:text-slate-900 font-medium transition-colors">SKKNI</a>
        <span class="text-slate-300">/</span>
        @if($unitKompetensi->skkni)
            <a href="{{ route('skknis.show', $unitKompetensi->skkni) }}" class="hover:text-slate-900 font-semibold transition-colors">{{ $unitKompetensi->skkni->nomor_skkni }}</a>
            <span class="text-slate-300">/</span>
        @endif
        <span class="font-semibold text-slate-900">{{ $unitKompetensi->kode_unit }}</span>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-block font-mono font-semibold text-xs text-sky-700 bg-sky-50 ring-1 ring-inset ring-sky-600/20 px-2.5 py-0.5 rounded-md mb-1.5">{{ $unitKompetensi->kode_unit }}</span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">{{ $unitKompetensi->nama_uk }}</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Rincian elemen kompetensi beserta kriteria unjuk kerja (KUK) pada unit ini.
            </p>
        </div>

        @if(auth()->user()->isSuperAdmin())
            <a href="{{ route('skknis.units.elemen.edit', $unitKompetensi) }}"
                class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-1.5 shadow-xs shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                <span>Edit Elemen</span>
            </a>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <h2 class="text-sm font-semibold tracking-tight text-slate-900">Elemen Kompetensi &amp; Kriteria Unjuk Kerja</h2>
            <p class="text-xs text-slate-500 mt-0.5">Struktur rujukan penilaian berbasis kompetensi pada unit ini.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                    <tr>
                        <th class="py-3.5 px-5 w-16 border-r border-slate-200/90">Nomor</th>
                        <th class="py-3.5 px-5 border-r border-slate-200/90">Elemen Kompetensi</th>
                        <th class="py-3.5 px-5 w-16 border-r border-slate-200/90">Nomor</th>
                        <th class="py-3.5 px-5">Kriteria Unjuk Kerja</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/80 bg-white">
                    @forelse($unitKompetensi->elemenKompetensis as $elemenIndex => $elemen)
                        @php
                            $kriterias = $elemen->kriteriaKerjas;
                            $rowspan = max($kriterias->count(), 1);
                        @endphp

                        @forelse($kriterias as $kriteriaIndex => $kriteria)
                            <tr class="hover:bg-sky-50/40 transition-colors align-top">
                                @if($kriteriaIndex === 0)
                                    <td rowspan="{{ $rowspan }}" class="py-3.5 px-5 font-semibold text-slate-600 tabular-nums align-top border-r border-slate-200/80 bg-white">
                                        {{ $elemen->urutan ?: $elemenIndex + 1 }}
                                    </td>
                                    <td rowspan="{{ $rowspan }}" class="py-3.5 px-5 font-semibold text-slate-900 align-top leading-relaxed border-r border-slate-200/80 bg-white">
                                        {{ $elemen->nama_elemen ?: '-' }}
                                    </td>
                                @endif
                                <td class="py-3.5 px-5 font-semibold text-slate-600 tabular-nums align-top border-r border-slate-200/80">
                                    {{ $kriteria->urutan ?: $kriteriaIndex + 1 }}
                                </td>
                                <td class="py-3.5 px-5 text-slate-800 align-top leading-relaxed">
                                    {{ $kriteria->deskripsi }}
                                </td>
                            </tr>
                        @empty
                            <tr class="align-top hover:bg-sky-50/40 transition-colors">
                                <td class="py-3.5 px-5 font-semibold text-slate-600 tabular-nums align-top border-r border-slate-200/80">
                                    {{ $elemen->urutan ?: $elemenIndex + 1 }}
                                </td>
                                <td class="py-3.5 px-5 font-semibold text-slate-900 align-top leading-relaxed border-r border-slate-200/80">
                                    {{ $elemen->nama_elemen ?: '-' }}
                                </td>
                                <td class="py-3.5 px-5 text-slate-400 align-top border-r border-slate-200/80">-</td>
                                <td class="py-3.5 px-5 text-slate-500 italic align-top">Belum ada kriteria unjuk kerja.</td>
                            </tr>
                        @endforelse
                    @empty
                        <tr>
                            <td colspan="4" class="p-6">
                                <div class="max-w-md mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                    Belum ada elemen kompetensi pada unit ini. Tambahkan unit baru dengan mengunggah template agar tabel terisi otomatis.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
