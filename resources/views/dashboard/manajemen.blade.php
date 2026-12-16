@extends('layouts.app')

@section('title', 'Beranda Manajemen')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                Selamat Datang, {{ $user->nama_lengkap }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Pantau perkembangan kejuruan, program pelatihan, jadwal, dan peserta secara real-time.
            </p>
        </div>

        <div class="shrink-0 flex flex-wrap items-center gap-2.5">
            <a href="{{ route('kejuruans.index') }}" class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-2 shadow-xs">
                <span>Lihat Kejuruan</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('kejuruans.index') }}" class="bg-white p-5 rounded-xl border border-slate-200/90 hover:border-sky-300 shadow-xs transition-all duration-150 group flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Kejuruan</p>
                <p class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 tabular-nums mt-2">{{ $stats['total_kejuruan'] }}</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-sky-50 ring-1 ring-inset ring-sky-500/15 text-[#3192D3] group-hover:bg-[#3192D3] group-hover:text-white flex items-center justify-center shrink-0 transition-colors duration-150">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M3 10h18M5 6l7-3 7 3M4 10v11M20 10v11M8 14v3M12 14v3M16 14v3"/></svg>
            </span>
        </a>

        <div class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-xs flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Pelatihan</p>
                <p class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 tabular-nums mt-2">{{ $stats['total_pelatihan'] }}</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-slate-50 ring-1 ring-inset ring-slate-200 text-slate-600 flex items-center justify-center shrink-0">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5"/></svg>
            </span>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-xs flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pelatihan Aktif</p>
                <p class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 tabular-nums mt-2">{{ $stats['pelatihan_aktif'] }}</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 ring-1 ring-inset ring-emerald-500/15 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polygon points="6 3 20 12 6 21 6 3"/></svg>
            </span>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-xs flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Peserta</p>
                <p class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 tabular-nums mt-2">{{ $stats['total_peserta'] }}</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-indigo-50 ring-1 ring-inset ring-indigo-500/15 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold tracking-tight text-slate-900">Daftar Kejuruan</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Ringkasan seluruh bidang kejuruan</p>
                    </div>
                    <a href="{{ route('kejuruans.index') }}" class="text-xs text-[#3192D3] hover:text-[#267CB8] font-semibold shrink-0 transition-colors">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="divide-y divide-slate-200/80">
                    @forelse($kejuruans as $kejuruan)
                        <div class="px-6 py-3.5 hover:bg-sky-50/40 transition-colors flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-lg bg-slate-50 border border-slate-200 text-slate-900 font-semibold text-xs flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($kejuruan->nama_kejuruan, 0, 2)) }}
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-xs font-semibold text-slate-900 truncate">{{ $kejuruan->nama_kejuruan }}</h3>
                                    <div class="flex items-center gap-2 text-[11px] text-slate-500 mt-0.5">
                                        <span class="font-mono tabular-nums">{{ $kejuruan->kode_kejuruan }}</span>
                                        <span>&bull;</span>
                                        <span class="truncate">{{ $kejuruan->ketua->nama_lengkap ?? 'Ketua Belum Ditunjuk' }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 shrink-0">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 ring-1 ring-inset ring-slate-200 text-[11px] font-medium text-slate-800 tabular-nums">
                                    {{ $kejuruan->pelatihans_count }} Pelatihan
                                </span>
                                <a href="{{ route('kejuruans.pelatihans.index', $kejuruan) }}" class="h-8 px-3 rounded-lg bg-white border border-slate-200/90 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] text-slate-700 text-[11px] font-semibold inline-flex items-center transition-all duration-150">
                                    Lihat Detail
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="p-6">
                            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                Belum ada data kejuruan.
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-200/80 text-right">
                <a href="{{ route('kejuruans.index') }}" class="text-xs font-semibold text-slate-600 hover:text-[#3192D3] transition-colors">
                    Jelajahi Semua Kejuruan &rarr;
                </a>
            </div>
        </div>

        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold tracking-tight text-slate-900">Daftar Pelatihan</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Monitoring pelatihan terbaru dan yang sedang berjalan</p>
                    </div>
                    <a href="{{ route('pelatihans.index') }}" class="text-xs text-[#3192D3] hover:text-[#267CB8] font-semibold shrink-0 transition-colors">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="divide-y divide-slate-200/80">
                    @forelse($pelatihans as $pelatihan)
                        @php
                            $instrukturNames = $pelatihan->instrukturList()->pluck('nama_lengkap')->implode(', ');
                        @endphp
                        <div class="px-6 py-4 hover:bg-sky-50/40 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-start gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-lg bg-sky-50 ring-1 ring-inset ring-sky-600/20 text-sky-700 font-semibold text-xs flex items-center justify-center shrink-0 mt-0.5">
                                    {{ strtoupper(substr($pelatihan->nama_pelatihan, 0, 2)) }}
                                </div>
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium uppercase tracking-wide ring-1 ring-inset
                                            @if($pelatihan->status === 'berjalan') bg-emerald-50 text-emerald-700 ring-emerald-600/20
                                            @elseif($pelatihan->status === 'selesai') bg-sky-50 text-sky-700 ring-sky-600/20
                                            @else bg-slate-100 text-slate-600 ring-slate-600/20 @endif">
                                            {{ $pelatihan->status }}
                                        </span>
                                        <span class="text-[11px] font-medium text-slate-600">
                                            {{ $pelatihan->kejuruan->nama_kejuruan ?? '-' }}
                                        </span>
                                    </div>
                                    <h3 class="text-sm font-semibold text-slate-900 truncate">
                                        {{ $pelatihan->nama_pelatihan }}
                                    </h3>
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500">
                                        <span class="truncate">{{ $instrukturNames ?: ($pelatihan->penanggungJawab->nama_lengkap ?? 'Belum Ditunjuk') }}</span>
                                        <span>&bull;</span>
                                        <span class="tabular-nums">{{ $pelatihan->tanggal_mulai->format('d M') }} - {{ $pelatihan->tanggal_selesai->format('d M Y') }}</span>
                                        <span>&bull;</span>
                                        <span class="tabular-nums">{{ $pelatihan->siswas_count }} Peserta</span>
                                    </div>
                                </div>
                            </div>

                            <a href="{{ route('pelatihans.show', $pelatihan) }}" class="h-8 px-3 rounded-lg bg-white border border-slate-200/90 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] text-slate-700 text-xs font-semibold transition-all duration-150 shrink-0 inline-flex items-center gap-1.5 self-start sm:self-center">
                                <span>Lihat Detail</span>
                            </a>
                        </div>
                    @empty
                        <div class="p-6">
                            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                Belum ada data pelatihan.
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-200/80 text-right">
                <a href="{{ route('pelatihans.index') }}" class="text-xs font-semibold text-slate-600 hover:text-[#3192D3] transition-colors">
                    Buka Katalog Pelatihan &rarr;
                </a>
            </div>
        </div>

    </div>

</div>
@endsection
