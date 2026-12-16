@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                Selamat Datang, {{ $user->nama_lengkap }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Pusat kendali standar kompetensi nasional dan pemantauan program pelatihan vokasi aktif Anda.
            </p>
        </div>

        <div class="shrink-0 flex flex-wrap items-center gap-2.5">
            @if($user->canCreatePelatihan())
                <a href="{{ route('pelatihans.create') }}" class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-2 shadow-xs">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Tambah Pelatihan</span>
                </a>
            @else
                <a href="{{ route('pelatihans.index') }}" class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-2 shadow-xs">
                    <span>Lihat Pelatihan</span>
                </a>
            @endif

            <a href="{{ route('skknis.index') }}" class="h-[38px] px-4 bg-white hover:bg-slate-50 active:scale-[0.98] border border-slate-300 text-slate-700 font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-2 shadow-xs">
                <span>Buka Menu SKKNI</span>
            </a>
        </div>
    </div>

    <div class="inline-flex items-center gap-1 bg-white rounded-xl border border-slate-200/90 p-1 shadow-xs">
        <a href="#skkni-aktif" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#3192D3] text-white active:scale-[0.98] transition-all duration-150 inline-flex items-center gap-1.5">
            <span>SKKNI Aktif</span>
        </a>
        <a href="#pelatihan-berjalan" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-50 hover:text-slate-900 active:scale-[0.98] transition-all duration-150 inline-flex items-center gap-1.5">
            <span>Pelatihan</span>
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-5 sm:p-6 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">SKKNI Terverifikasi</p>
                <p class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 tabular-nums mt-2">{{ $skkniTerverifikasi }}</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-sky-50 ring-1 ring-inset ring-sky-500/15 text-sky-600 flex items-center justify-center shrink-0">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
            </span>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-5 sm:p-6 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pelatihan Aktif</p>
                <p class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 tabular-nums mt-2">{{ $pelatihanAktif }}</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 ring-1 ring-inset ring-emerald-500/15 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5"/></svg>
            </span>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-5 sm:p-6 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Peserta</p>
                <p class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 tabular-nums mt-2">{{ $totalPeserta }}</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-indigo-50 ring-1 ring-inset ring-indigo-500/15 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <h2 class="text-sm font-semibold tracking-tight text-slate-900">Aksi Utama &amp; Pintasan</h2>
        </div>

        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            @if($user->canCreatePelatihan())
                <a href="{{ route('pelatihans.create') }}" class="flex items-center gap-3.5 p-3.5 rounded-xl border border-slate-200/90 hover:border-sky-300 hover:bg-sky-50/40 active:scale-[0.99] transition-all duration-150 group">
                    <span class="w-9 h-9 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 group-hover:bg-sky-100 group-hover:border-sky-200 group-hover:text-sky-700 flex items-center justify-center shrink-0 transition-colors duration-150">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                    </span>
                    <span class="text-xs font-semibold text-slate-900 group-hover:text-sky-700 transition-colors duration-150">Tambah Pelatihan</span>
                </a>
            @else
                <a href="{{ route('pelatihans.index') }}" class="flex items-center gap-3.5 p-3.5 rounded-xl border border-slate-200/90 hover:border-sky-300 hover:bg-sky-50/40 active:scale-[0.99] transition-all duration-150 group">
                    <span class="w-9 h-9 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 group-hover:bg-sky-100 group-hover:border-sky-200 group-hover:text-sky-700 flex items-center justify-center shrink-0 transition-colors duration-150">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5"/></svg>
                    </span>
                    <span class="text-xs font-semibold text-slate-900 group-hover:text-sky-700 transition-colors duration-150">Lihat Pelatihan</span>
                </a>
            @endif

            <a href="{{ route('skknis.index') }}" class="flex items-center gap-3.5 p-3.5 rounded-xl border border-slate-200/90 hover:border-sky-300 hover:bg-sky-50/40 active:scale-[0.99] transition-all duration-150 group">
                <span class="w-9 h-9 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 group-hover:bg-sky-100 group-hover:border-sky-200 group-hover:text-sky-700 flex items-center justify-center shrink-0 transition-colors duration-150">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                </span>
                <span class="text-xs font-semibold text-slate-900 group-hover:text-sky-700 transition-colors duration-150">Buka Menu SKKNI</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div id="skkni-aktif" class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col justify-between scroll-mt-24">
            <div>
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-semibold tracking-tight text-slate-900">Layanan Instruktur</h2>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-white text-slate-800 ring-1 ring-inset ring-slate-200 tabular-nums">{{ $skkniTerverifikasi }} SKKNI</span>
                    </div>
                    <a href="{{ route('skknis.index') }}" class="text-xs font-semibold text-[#3192D3] hover:text-[#267CB8] shrink-0 transition-colors">Lihat Semua &rarr;</a>
                </div>

                <div class="p-6 space-y-3">
                    @forelse($skknis as $skkni)
                        <a href="{{ route('skknis.show', $skkni) }}" class="block rounded-xl border border-slate-200/90 p-4 hover:border-sky-300 hover:bg-sky-50/30 transition-all duration-150">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium uppercase tracking-wide bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">Terverifikasi</span>
                                        <span class="text-[11px] font-mono font-medium text-slate-500">{{ $skkni->nomor_skkni }}</span>
                                    </div>
                                    <h3 class="text-xs font-semibold text-slate-900 mt-2">{{ $skkni->tentang }}</h3>
                                    <p class="text-[11px] text-slate-600 mt-1 line-clamp-2 leading-relaxed">{{ $skkni->deskripsi }}</p>
                                    <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500 mt-2.5">
                                        <span>{{ $skkni->kejuruan->nama_kejuruan ?? '-' }}</span>
                                        <span>&bull;</span>
                                        <span class="tabular-nums">Penetapan: {{ $skkni->tahun }}</span>
                                    </div>
                                </div>
                                <svg class="w-4 h-4 text-slate-400 shrink-0 mt-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                            </div>
                        </a>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-xs text-slate-500">
                            Belum ada SKKNI terverifikasi.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-200/80 text-right">
                <a href="{{ route('skknis.index') }}" class="text-xs font-semibold text-slate-600 hover:text-[#3192D3] transition-colors">
                    Buka Katalog SKKNI &rarr;
                </a>
            </div>
        </div>

        <div id="pelatihan-berjalan" class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col justify-between scroll-mt-24">
            <div>
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-semibold tracking-tight text-slate-900">Program Pelatihan Berjalan</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 tabular-nums">{{ $pelatihanAktif }} Aktif</span>
                    </div>
                    <a href="{{ route('pelatihans.index') }}" class="text-xs font-semibold text-[#3192D3] hover:text-[#267CB8] shrink-0 transition-colors">Lihat Semua &rarr;</a>
                </div>

                <div class="p-6 space-y-3">
                    @forelse($pelatihans as $pelatihan)
                        <div class="rounded-xl border border-slate-200/90 p-4 space-y-3 hover:border-sky-200 transition-colors duration-150">
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium uppercase tracking-wide bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">{{ $pelatihan->status }}</span>
                                        <span class="text-[11px] font-mono font-medium text-slate-500">{{ $pelatihan->kode_pelatihan }}</span>
                                    </div>
                                    <h3 class="text-sm font-semibold text-slate-900 mt-2">{{ $pelatihan->nama_pelatihan }}</h3>
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 mt-1.5">
                                        <span>{{ $pelatihan->kejuruan->nama_kejuruan ?? '-' }}</span>
                                        <span>&bull;</span>
                                        <span class="tabular-nums">{{ $pelatihan->siswas_count }} Peserta</span>
                                        <span>&bull;</span>
                                        <span class="tabular-nums">{{ $pelatihan->tanggal_mulai->format('d M Y') }}</span>
                                    </div>
                                </div>
                                <a href="{{ route('pelatihans.show', $pelatihan) }}" class="shrink-0 h-8 px-3 rounded-lg bg-white border border-slate-200/90 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] text-slate-700 text-xs font-semibold inline-flex items-center transition-all duration-150">
                                    Detail
                                </a>
                            </div>

                            @if($pelatihan->kurikulums->isNotEmpty())
                                <div class="divide-y divide-slate-100 border-t border-slate-200/80 pt-2">
                                    @foreach($pelatihan->kurikulums->take(3) as $kurikulum)
                                        <div class="py-2 flex items-center justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 tabular-nums">
                                                    Modul {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }} &bull; {{ $kurikulum->kode_materi }}
                                                </p>
                                                <p class="text-xs font-semibold text-slate-900 truncate mt-0.5">{{ $kurikulum->nama_materi }}</p>
                                            </div>
                                            <span class="text-[11px] font-medium text-slate-600 tabular-nums shrink-0">{{ $kurikulum->total_jam }} jam</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-xs text-slate-500">
                            Belum ada program pelatihan yang sedang berjalan.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-200/80 text-right">
                <a href="{{ route('pelatihans.index') }}" class="text-xs font-semibold text-slate-600 hover:text-[#3192D3] transition-colors">
                    Lihat Semua Pelatihan &rarr;
                </a>
            </div>
        </div>
    </div>

</div>
@endsection
