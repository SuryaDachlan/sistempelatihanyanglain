@extends('layouts.app')

@section('title', 'SKKNI All - Daftar Seluruh SKKNI')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">SKKNI All</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Daftar menyeluruh Standar Kompetensi Kerja Nasional Indonesia lintas seluruh status dalam mode baca.
            </p>
        </div>

        <span class="px-3 py-1.5 rounded-lg bg-white ring-1 ring-inset ring-slate-200 shadow-2xs text-xs font-semibold text-slate-600 shrink-0">
            Mode Baca (Read-Only)
        </span>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total SKKNI</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $statusSummary['total'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs">
            <p class="text-xs font-semibold text-emerald-700 uppercase tracking-wide">Berlaku</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $statusSummary['berlaku'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs">
            <p class="text-xs font-semibold text-rose-700 uppercase tracking-wide">Tidak Berlaku</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $statusSummary['tidak berlaku'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Draft</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $statusSummary['draft'] }}</p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <form method="GET" action="{{ route('manajemen.skkni.all') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nomor SKKNI atau tentang..."
                        class="w-full h-10 px-3.5 text-xs text-slate-900 placeholder:text-slate-400 bg-white border border-slate-300 rounded-lg focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                </div>

                <div>
                    <select name="status" class="w-full h-10 px-3.5 text-xs text-slate-900 bg-white border border-slate-300 rounded-lg focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        <option value="">-- Semua Status --</option>
                        @foreach($allowedStatuses as $statusOption)
                            <option value="{{ $statusOption }}" {{ request('status') === $statusOption ? 'selected' : '' }}>
                                {{ ucwords($statusOption) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2.5 sm:justify-end">
                    <button type="submit" class="h-10 px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg shadow-xs transition-all duration-150">
                        Filter
                    </button>
                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('manajemen.skkni.all') }}" class="h-10 px-3 inline-flex items-center text-xs font-medium text-slate-500 hover:text-slate-900 transition-colors">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                    <tr>
                        <th class="py-3.5 px-5">Nomor SKKNI</th>
                        <th class="py-3.5 px-5">Tentang</th>
                        <th class="py-3.5 px-5">Tahun</th>
                        <th class="py-3.5 px-5">Kejuruan</th>
                        <th class="py-3.5 px-5 text-center">Unit Kompetensi</th>
                        <th class="py-3.5 px-5">Status</th>
                        <th class="py-3.5 px-5 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/80 bg-white">
                    @forelse($skknis as $skkni)
                        <tr class="hover:bg-sky-50/40 transition-colors">
                            <td class="py-3.5 px-5 font-mono font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                {{ $skkni->nomor_skkni }}
                            </td>
                            <td class="py-3.5 px-5 font-medium text-slate-900">
                                {{ $skkni->tentang }}
                            </td>
                            <td class="py-3.5 px-5 font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                {{ $skkni->tahun }}
                            </td>
                            <td class="py-3.5 px-5 text-slate-700">
                                {{ $skkni->kejuruan->nama_kejuruan ?? '-' }}
                            </td>
                            <td class="py-3.5 px-5 text-center tabular-nums whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-md bg-slate-100 ring-1 ring-inset ring-slate-200 font-semibold text-slate-800">
                                    {{ $skkni->unit_kompetensis_count }} Unit
                                </span>
                            </td>
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium uppercase tracking-wide ring-1 ring-inset
                                    @if($skkni->status === 'berlaku') bg-emerald-50 text-emerald-700 ring-emerald-600/20
                                    @elseif($skkni->status === 'tidak berlaku') bg-rose-50 text-rose-700 ring-rose-600/20
                                    @else bg-slate-100 text-slate-600 ring-slate-600/20 @endif">
                                    {{ $skkni->status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <a href="{{ route('skknis.show', $skkni) }}" class="h-8 px-3 rounded-lg bg-white border border-slate-200/90 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] text-slate-700 text-[11px] font-semibold transition-all duration-150 inline-flex items-center gap-1.5">
                                    <span>Detail Unit</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-6">
                                <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                    Tidak ada data SKKNI yang ditemukan.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($skknis->hasPages())
            <div class="px-6 py-3.5 border-t border-slate-200/80 bg-slate-50/40">
                {{ $skknis->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
