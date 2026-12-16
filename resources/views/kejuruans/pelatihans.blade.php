@extends('layouts.app')

@section('title', 'Pelatihan ' . $kejuruan->nama_kejuruan)

@section('content')
<div class="space-y-6">

    <div class="flex items-center gap-2 text-xs text-slate-500">
        <a href="{{ route('kejuruans.index') }}" class="hover:text-slate-900 font-medium transition-colors">Kejuruan</a>
        <span class="text-slate-300">/</span>
        <span class="font-semibold text-slate-900">{{ $kejuruan->nama_kejuruan }}</span>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-white text-slate-900 ring-1 ring-inset ring-slate-200 tabular-nums">
                    {{ $kejuruan->kode_kejuruan }}
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20 tabular-nums">
                    {{ $pelatihans->count() }} pelatihan
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">{{ $kejuruan->nama_kejuruan }}</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Kepala Kejuruan: <strong class="font-semibold text-slate-900">{{ $kejuruan->ketua->nama_lengkap ?? 'Belum ditunjuk' }}</strong>
            </p>
        </div>

        @if(auth()->user()->canCreatePelatihan())
            <a href="{{ route('pelatihans.create', ['kejuruan_id' => $kejuruan->id_kejuruan]) }}"
                class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-2 shadow-xs shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Buat Pelatihan Baru</span>
            </a>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($pelatihans as $p)
            <a href="{{ route('pelatihans.show', $p) }}"
                class="group bg-white rounded-xl border border-slate-200/90 hover:border-sky-300 hover:shadow-sm shadow-xs transition-all duration-150 p-6 flex flex-col justify-between">
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium uppercase tracking-wide ring-1 ring-inset
                                @if($p->status === 'berjalan') bg-emerald-50 text-emerald-700 ring-emerald-600/20
                                @elseif($p->status === 'selesai') bg-sky-50 text-sky-700 ring-sky-600/20
                                @else bg-slate-100 text-slate-600 ring-slate-600/20 @endif">
                                {{ $p->status }}
                            </span>
                            <span class="text-xs font-mono font-medium text-slate-500 tabular-nums">{{ $p->kode_pelatihan }}</span>
                        </div>
                    </div>

                    <div>
                        <h2 class="text-base font-semibold tracking-tight text-slate-900 group-hover:text-[#3192D3] transition-colors">
                            {{ $p->nama_pelatihan }}
                        </h2>
                        <p class="text-xs text-slate-600 mt-1 line-clamp-2 leading-relaxed">
                            {{ $p->deskripsi ?? 'Program pelatihan kejuruan terstandarisasi.' }}
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-3 p-3.5 rounded-lg bg-slate-50/80 border border-slate-200/80 text-xs">
                        <div>
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 block">Penanggung Jawab</span>
                            <span class="font-semibold block mt-1 truncate {{ $p->penanggungJawab ? 'text-slate-900' : 'text-amber-700 italic' }}">
                                {{ $p->penanggungJawab->nama_lengkap ?? 'Belum Ditunjuk' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 block">Instruktur</span>
                            <span class="font-semibold block mt-1 truncate text-slate-900">
                                {{ $p->instrukturList()->pluck('nama_lengkap')->implode(', ') ?: '-' }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 text-center text-xs">
                        <div class="p-2.5 rounded-lg bg-slate-50/80 border border-slate-200/80">
                            <div class="font-bold text-slate-900 text-sm tabular-nums">{{ $p->kurikulums_count }}</div>
                            <div class="text-[11px] text-slate-500 font-medium mt-0.5">Materi</div>
                        </div>
                        <div class="p-2.5 rounded-lg bg-slate-50/80 border border-slate-200/80">
                            <div class="font-bold text-slate-900 text-sm tabular-nums">{{ $p->jadwals_count }}</div>
                            <div class="text-[11px] text-slate-500 font-medium mt-0.5">Sesi</div>
                        </div>
                        <div class="p-2.5 rounded-lg bg-slate-50/80 border border-slate-200/80">
                            <div class="font-bold text-slate-900 text-sm tabular-nums">{{ $p->siswas_count }}</div>
                            <div class="text-[11px] text-slate-500 font-medium mt-0.5">Siswa</div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-[#3192D3] group-hover:text-[#267CB8] transition-colors">
                    <span>Buka Detail Pelatihan</span>
                    <span>&rarr;</span>
                </div>
            </a>
        @empty
            <div class="col-span-full bg-white p-6 rounded-xl border border-slate-200/90 shadow-xs">
                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-10 text-center text-slate-500 text-xs">
                    Belum ada pelatihan pada kejuruan ini.
                </div>
            </div>
        @endforelse
    </div>

</div>
@endsection
