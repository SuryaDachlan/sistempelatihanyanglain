@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                Selamat Datang, {{ $user->nama_lengkap }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Ringkasan data kejuruan, standar kompetensi SKKNI, dan aktivitas pengguna sistem.
            </p>
        </div>

        <div class="shrink-0 flex flex-wrap items-center gap-2.5">
            @if($user->canCreatePelatihan())
                <a href="{{ route('pelatihans.create') }}" class="h-9.5 px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-2 shadow-xs">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Buat Pelatihan Baru</span>
                </a>
            @endif

            <a href="{{ route('kejuruans.index') }}" class="h-9.5 px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-2 shadow-xs">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M3 10h18M5 6l7-3 7 3M4 10v11M20 10v11M8 14v3M12 14v3M16 14v3"/></svg>
                <span>Lihat Kejuruan</span>
            </a>
            <a href="{{ route('skknis.index') }}" class="h-9.5 px-4 bg-white hover:bg-slate-50 active:scale-[0.98] border border-slate-300 text-slate-700 font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-2 shadow-xs">
                <span>Lihat SKKNI</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="{{ route('kejuruans.index') }}" class="bg-white p-5 sm:p-6 rounded-xl border border-slate-200/90 hover:border-sky-300 hover:shadow-sm shadow-xs transition-all duration-150 group flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jumlah Kejuruan</p>
                <p class="text-3xl font-bold tracking-tight tabular-nums text-slate-900 mt-2">{{ $stats['total_kejuruan'] }}</p>
                <p class="text-xs text-slate-500 mt-1">Bidang keahlian aktif</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-sky-50 text-[#3192D3] ring-1 ring-inset ring-sky-500/15 group-hover:bg-[#3192D3] group-hover:text-white flex items-center justify-center shrink-0 transition-colors duration-150">
                <svg class="w-4.5 h-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M3 10h18M5 6l7-3 7 3M4 10v11M20 10v11M8 14v3M12 14v3M16 14v3"/></svg>
            </span>
        </a>

        <a href="{{ route('skknis.index') }}" class="bg-white p-5 sm:p-6 rounded-xl border border-slate-200/90 hover:border-sky-300 hover:shadow-sm shadow-xs transition-all duration-150 group flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jumlah SKKNI</p>
                <p class="text-3xl font-bold tracking-tight tabular-nums text-slate-900 mt-2">{{ $stats['total_skkni'] }}</p>
                <p class="text-xs text-slate-500 mt-1">Standar kompetensi terdaftar</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-500/15 group-hover:bg-sky-600 group-hover:text-white flex items-center justify-center shrink-0 transition-colors duration-150">
                <svg class="w-4.5 h-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
            </span>
        </a>

        <div class="bg-white p-5 sm:p-6 rounded-xl border border-slate-200/90 shadow-xs flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jumlah Pengguna</p>
                <p class="text-3xl font-bold tracking-tight tabular-nums text-slate-900 mt-2">{{ $stats['total_user'] }}</p>
                <p class="text-xs text-slate-500 mt-1">Total akun lintas role</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-500/15 flex items-center justify-center shrink-0">
                <svg class="w-4.5 h-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
        </div>
    </div>

    @if($user->isSuperAdmin())
    @php
        $totalUsers = array_sum(array_column($userDistribution, 'count'));
        $corporatePalette = ['#3192D3', '#0F4C81', '#38BDF8', '#0D9488', '#64748B', '#F59E0B'];
        $chartColors = [];
        foreach ($userDistribution as $idx => $item) {
            $chartColors[] = $corporatePalette[$idx % count($corporatePalette)];
        }

        $chartData = [
            'labels' => array_column($userDistribution, 'label'),
            'counts' => array_column($userDistribution, 'count'),
            'colors' => $chartColors,
        ];
    @endphp

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold tracking-tight text-slate-900">Distribusi Pengguna</h2>
                <p class="text-xs text-slate-500 mt-0.5">Komposisi akun berdasarkan role dan kejuruan</p>
            </div>
            <span class="px-2.5 py-1 rounded-md bg-white ring-1 ring-inset ring-slate-200 text-slate-900 text-xs font-semibold tabular-nums">
                Total {{ $totalUsers }} User
            </span>
        </div>

        <div class="p-6">
            @if(empty($userDistribution))
                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-xs text-slate-500">
                    Belum ada data user.
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                    <div class="lg:col-span-5 flex justify-center">
                        <div class="relative w-52 h-52 sm:w-60 sm:h-60">
                            <canvas id="userDistributionChart" data-chart="{{ json_encode($chartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"></canvas>
                            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                                <span class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 tabular-nums leading-none">{{ $totalUsers }}</span>
                                <span class="text-[11px] font-medium text-slate-500 mt-1">Total User</span>
                            </div>
                        </div>
                    </div>
                    <div class="lg:col-span-7">
                        <ul class="divide-y divide-slate-200/80 border border-slate-200/90 rounded-xl overflow-hidden bg-white">
                            @foreach($userDistribution as $item)
                                @php
                                    $percent = $totalUsers > 0 ? round($item['count'] / $totalUsers * 100, 1) : 0;
                                    $segmentColor = $corporatePalette[$loop->index % count($corporatePalette)];
                                @endphp
                                <li class="px-4 py-3 hover:bg-sky-50/40 transition-colors">
                                    <div class="flex items-center justify-between gap-4">
                                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                            <span class="w-2.5 h-2.5 rounded-full shrink-0" @style(['background-color: ' . $segmentColor])></span>
                                            <span class="text-xs font-medium text-slate-900 truncate">{{ $item['label'] }}</span>
                                        </div>
                                        <div class="flex items-center gap-4 shrink-0 tabular-nums">
                                            <span class="w-12 text-right text-xs text-slate-500">{{ $percent }}%</span>
                                            <span class="w-8 text-right text-xs font-semibold text-slate-900">{{ $item['count'] }}</span>
                                        </div>
                                    </div>
                                    <div class="mt-2 h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-300" @style(['width: ' . $percent . '%', 'background-color: ' . $segmentColor])></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const canvas = document.getElementById('userDistributionChart');
            if (!canvas || typeof Chart === 'undefined') {
                return;
            }

            const chartData = JSON.parse(canvas.dataset.chart);

            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        data: chartData.counts,
                        backgroundColor: chartData.colors,
                        borderColor: '#ffffff',
                        borderWidth: 2,
                        hoverOffset: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => ' ' + ctx.label + ': ' + ctx.parsed + ' user',
                            },
                        },
                    },
                },
            });
        });
    </script>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold tracking-tight text-slate-900">Daftar Kejuruan</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Bidang keahlian dan ketua kejuruan yang bertugas</p>
                    </div>
                    <a href="{{ route('kejuruans.index') }}" class="text-xs text-[#3192D3] hover:text-[#267CB8] font-semibold shrink-0 transition-colors">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="divide-y divide-slate-200/80">
                    @forelse($kejuruans as $kejuruan)
                        <div class="px-6 py-4 hover:bg-sky-50/40 transition-colors flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-mono font-semibold text-slate-600 tabular-nums">{{ $kejuruan->kode_kejuruan }}</span>
                                    <span class="text-[11px] font-medium bg-slate-100 text-slate-800 ring-1 ring-inset ring-slate-200 px-2 py-0.5 rounded-md tabular-nums">
                                        {{ $kejuruan->pelatihans_count }} Pelatihan
                                    </span>
                                </div>
                                <h3 class="text-sm font-semibold text-slate-900">
                                    <a href="{{ route('kejuruans.pelatihans.index', $kejuruan) }}" class="hover:text-[#3192D3] transition-colors">{{ $kejuruan->nama_kejuruan }}</a>
                                </h3>
                                <p class="text-xs text-slate-500">
                                    Ketua: <strong class="font-medium text-slate-800">{{ $kejuruan->ketua->nama_lengkap ?? 'Belum Ditunjuk' }}</strong>
                                </p>
                            </div>

                            <a href="{{ route('kejuruans.pelatihans.index', $kejuruan) }}" class="h-8 px-3 rounded-lg bg-white border border-slate-200/90 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] text-slate-700 text-xs font-semibold transition-all duration-150 shrink-0 inline-flex items-center gap-1.5">
                                <span>Lihat Pelatihan</span>
                            </a>
                        </div>
                    @empty
                        <div class="p-6">
                            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                Belum ada kejuruan yang terdaftar.
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-200/80 text-right">
                <a href="{{ route('kejuruans.index') }}" class="text-xs font-semibold text-slate-600 hover:text-[#3192D3] transition-colors">
                    Kelola Seluruh Kejuruan &rarr;
                </a>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold tracking-tight text-slate-900">Daftar SKKNI</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Standar kompetensi kerja yang berlaku di sistem</p>
                    </div>
                    <a href="{{ route('skknis.index') }}" class="text-xs text-[#3192D3] hover:text-[#267CB8] font-semibold shrink-0 transition-colors">Lihat Semua &rarr;</a>
                </div>

                <div class="p-6 space-y-2.5">
                    @forelse($skknis as $skkni)
                        <div class="p-3.5 rounded-xl border border-slate-200/90 hover:border-sky-200 hover:bg-sky-50/30 transition-all duration-150 text-xs">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('skknis.show', $skkni) }}" class="block font-semibold text-slate-900 hover:text-[#3192D3] transition-colors">
                                        {{ $skkni->tentang }}
                                    </a>
                                    <p class="text-[11px] font-mono text-slate-500 mt-0.5 tabular-nums">{{ $skkni->nomor_skkni }} &bull; {{ $skkni->tahun }}</p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium uppercase tracking-wide shrink-0 ring-1 ring-inset
                                    @if($skkni->status === 'berlaku') bg-emerald-50 text-emerald-700 ring-emerald-600/20
                                    @elseif($skkni->status === 'draft')
                                    @else @endif">
                                    {{ $skkni->status }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-3 mt-2 text-[11px] text-slate-500">
                                <span>{{ $skkni->kejuruan->nama_kejuruan ?? '-' }}</span>
                                <span class="truncate">{{ $skkni->creator->nama_lengkap ?? '-' }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-xs text-slate-500">
                            Belum ada data SKKNI.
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

    </div>

</div>
@endsection
