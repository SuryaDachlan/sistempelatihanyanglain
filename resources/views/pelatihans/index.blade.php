@extends('layouts.app')

@section('title', 'Katalog Pelatihan & Workspace Kolaboratif')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Daftar Pelatihan Kerja &amp; Vokasi</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Akses ruang kerja kolaboratif setiap pelatihan untuk panitia, kurikulum, jadwal, logistik, dan penilaian.
            </p>
        </div>

        @if(auth()->user()->canCreatePelatihan())
            <a href="{{ route('pelatihans.create') }}" class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-2 shadow-xs shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Buat Pelatihan Baru</span>
            </a>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <form method="GET" action="{{ route('pelatihans.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau kode pelatihan..."
                        class="w-full h-10 px-3.5 text-xs text-slate-900 placeholder:text-slate-400 bg-white border border-slate-300 rounded-lg focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                </div>

                <div>
                    <select name="kejuruan_id" class="w-full h-10 px-3.5 text-xs text-slate-900 bg-white border border-slate-300 rounded-lg focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        <option value="">-- Semua Kejuruan --</option>
                        @foreach($kejuruans as $k)
                            <option value="{{ $k->id_kejuruan }}" {{ request('kejuruan_id') == $k->id_kejuruan ? 'selected' : '' }}>{{ $k->nama_kejuruan }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <select name="status" class="w-full h-10 px-3.5 text-xs text-slate-900 bg-white border border-slate-300 rounded-lg focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        <option value="">-- Semua Status --</option>
                        <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draf</option>
                        <option value="berjalan" {{ request('status') == 'berjalan' ? 'selected' : '' }}>Sedang Berjalan</option>
                        <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>Selesai</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 sm:justify-end">
                    <button type="submit" class="h-10 px-4 bg-white border border-slate-300 hover:bg-slate-50 active:scale-[0.98] text-slate-700 font-semibold text-xs rounded-lg shadow-2xs transition-all duration-150">
                        Filter Data
                    </button>
                    @if(request()->hasAny(['search', 'kejuruan_id', 'status']))
                        <a href="{{ route('pelatihans.index') }}" class="h-10 px-3 inline-flex items-center text-xs font-medium text-slate-500 hover:text-slate-900 transition-colors">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
            @forelse($pelatihans as $p)
                <div class="bg-white rounded-xl border border-slate-200/90 hover:border-sky-300 hover:shadow-sm shadow-xs transition-all duration-150 p-6 flex flex-col justify-between">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium uppercase tracking-wide ring-1 ring-inset
                                    @if($p->status === 'berjalan') bg-emerald-50 text-emerald-700 ring-emerald-600/20
                                    @elseif($p->status === 'selesai') bg-sky-50 text-sky-700 ring-sky-600/20
                                    @else bg-slate-100 text-slate-600 ring-slate-600/20 @endif">
                                    {{ $p->status }}
                                </span>
                                <span class="text-xs font-mono font-medium text-slate-500 tabular-nums">{{ $p->kode_pelatihan }}</span>
                            </div>
                            <span class="text-[11px] font-medium text-slate-800 bg-slate-100 ring-1 ring-inset ring-slate-200 px-2.5 py-0.5 rounded-md">
                                {{ $p->kejuruan->nama_kejuruan ?? '-' }}
                            </span>
                        </div>

                        <div>
                            <h2 class="text-base font-semibold tracking-tight text-slate-900 hover:text-[#3192D3] transition-colors">
                                <a href="{{ route('pelatihans.show', $p) }}">{{ $p->nama_pelatihan }}</a>
                            </h2>
                            <p class="text-xs text-slate-600 mt-1 line-clamp-2 leading-relaxed">
                                {{ $p->deskripsi ?? 'Program pelatihan kejuruan terstandarisasi.' }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-3 p-3.5 rounded-lg bg-slate-50/80 border border-slate-200/80 text-xs">
                            <div>
                                <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 block">Ketua Kejuruan</span>
                                <span class="font-semibold text-slate-900 block mt-1 truncate">
                                    {{ $p->creator->nama_lengkap ?? '-' }}
                                </span>
                            </div>
                            <div>
                                <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 block">Penanggung Jawab</span>
                                <span class="font-semibold block mt-1 truncate {{ $p->penanggungJawab ? 'text-slate-900' : 'text-amber-700 italic' }}">
                                    {{ $p->penanggungJawab->nama_lengkap ?? 'Belum Ditunjuk' }}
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

                    <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between gap-3 text-xs">
                        <div class="text-slate-500 tabular-nums font-medium">
                            <span>{{ $p->tanggal_mulai->format('d M') }} s/d {{ $p->tanggal_selesai->format('d M Y') }}</span>
                        </div>

                        <div class="flex items-center gap-2">
                            @if(auth()->user()->canCreatePelatihan())
                                <form action="{{ route('pelatihans.destroy', $p) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini??')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-9 h-9 inline-flex items-center justify-center rounded-lg bg-white border border-slate-200/90 text-slate-600 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 active:scale-[0.98] font-semibold transition-all duration-150" title="Hapus Pelatihan">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                    </button>
                                </form>
                            @endif

                            <a href="{{ route('pelatihans.show', $p) }}" class="h-9 px-3.5 rounded-lg bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold shadow-xs transition-all duration-150 inline-flex items-center gap-1.5">
                                <span>Buka Workspace</span>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-10 text-center text-slate-500 text-xs">
                    <p>Belum ada program pelatihan yang didaftarkan.</p>
                    @if(auth()->user()->canCreatePelatihan())
                        <a href="{{ route('pelatihans.create') }}" class="inline-flex items-center mt-3 h-9 px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold rounded-lg text-xs shadow-xs transition-all duration-150">
                            Buat Pelatihan Sekarang
                        </a>
                    @endif
                </div>
            @endforelse
        </div>

        @if($pelatihans->hasPages())
            <div class="px-6 py-3.5 border-t border-slate-200/80 bg-slate-50/40">
                {{ $pelatihans->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
