    <div x-show="tab === 'laporan'" x-cloak class="space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Hari Mengajar</p>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-slate-900 tabular-nums">{{ $laporanSummary['total_hari'] }}</span>
                    <span class="text-xs text-slate-500">hari aktif</span>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Sesi Jadwal</p>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-sky-700 tabular-nums">{{ $laporanSummary['total_sesi'] }}</span>
                    <span class="text-xs text-slate-500">sesi terjadwal</span>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Jam &amp; Menit Pelatihan</p>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-slate-900 tabular-nums">{{ $laporanSummary['total_jp'] }} JP</span>
                    <span class="text-xs text-slate-500 tabular-nums">({{ number_format($laporanSummary['total_menit'], 0, ',', '.') }} menit)</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold tracking-tight text-slate-900">Laporan Kegiatan Mengajar Harian</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Rekapitulasi otomatis berdasarkan jadwal sesi pelatihan (standar 10 JP/hari x 45 menit = 450 menit, jeda ISOMA 11:45 - 12:45 WIB).</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('pelatihans.laporan-mengajar.export-pdf', $pelatihan) }}" class="h-[38px] px-3.5 bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                        <svg class="w-4 h-4 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                        <span>Download PDF Laporan Mengajar</span>
                    </a>

                    <a href="{{ route('pelatihans.matrik.export-pdf', $pelatihan) }}" class="h-[38px] px-3.5 bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                        <svg class="w-4 h-4 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                        <span>Download PDF Matrik</span>
                    </a>

                    <a href="{{ route('pelatihans.jadwals.export-csv', $pelatihan) }}" class="h-[38px] px-3.5 bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                        <svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Export Jadwal CSV</span>
                    </a>
                </div>
            </div>

            <div class="p-6">
                <div class="border border-slate-200/90 rounded-xl overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-100/90 border-b border-slate-200/90 text-xs font-semibold uppercase tracking-wider text-slate-700">
                                <th class="py-3.5 px-4">Tanggal &amp; Hari</th>
                                <th class="py-3.5 px-4">Total JP &amp; Durasi</th>
                                <th class="py-3.5 px-4">Unit Kompetensi</th>
                                <th class="py-3.5 px-4">Laporan Mengajar / Uraian Materi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80 text-xs text-slate-700 bg-white">
                            @forelse($laporanMengajar as $row)
                                <tr class="hover:bg-sky-50/40 transition-colors align-top">
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <div class="font-semibold text-slate-900 tabular-nums">{{ $row['tanggal_label'] }}</div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $row['hari'] }} ({{ $row['sesi_count'] }} sesi)</div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <div class="font-semibold text-slate-900 tabular-nums">{{ $row['total_jp'] }} / 10 JP</div>
                                        <div class="text-[11px] text-slate-500 tabular-nums mt-0.5">{{ $row['total_menit'] }} / 450 menit</div>
                                    </td>
                                    <td class="py-3.5 px-4 min-w-[200px]">
                                        @if(!empty($row['unit_kompetensis']))
                                            <div class="font-medium text-slate-900 space-y-1">
                                                @foreach($row['unit_kompetensis'] as $unit)
                                                    <div>{{ $unit }}</div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="text-slate-400">Belum ada unit kompetensi tertaut</div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 min-w-[240px]">
                                        @if(!empty($row['uraians']))
                                            <div class="font-medium text-slate-900 space-y-1">
                                                @foreach($row['uraians'] as $uraian)
                                                    <div>{{ $uraian }}</div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="text-slate-400">Belum ada uraian laporan mengajar</div>
                                        @endif

                                        @if(!empty($row['instrukturs']))
                                            <div class="text-[11px] text-slate-500 mt-1.5">
                                                Instruktur: {{ implode(', ', $row['instrukturs']) }}
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-6">
                                        <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-xs text-slate-500">
                                            Belum ada jadwal sesi yang tercatat untuk menyusun laporan kegiatan mengajar.
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
