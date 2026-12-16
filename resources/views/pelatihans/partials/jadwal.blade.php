    <div x-show="tab === 'jadwal'" x-cloak>
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold tracking-tight text-slate-900">Jadwal Pelajaran &amp; Sesi Pelatihan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Agenda harian 10 JP x 45 menit (08:00 - 16:30 WIB, jeda ISOMA 11:45 - 12:45 WIB), unit kompetensi, ruangan lab, dan instruktur pengajar.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('pelatihans.jadwals.export-csv', $pelatihan) }}" class="h-[38px] px-3.5 bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                        <svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Export CSV</span>
                    </a>

                    <a href="{{ route('pelatihans.jadwals.export-pdf', $pelatihan) }}" class="h-[38px] px-3.5 bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                        <svg class="w-4 h-4 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                        <span>Download PDF</span>
                    </a>

                    <a href="{{ route('pelatihans.matrik.export-pdf', $pelatihan) }}" class="h-[38px] px-3.5 bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                        <svg class="w-4 h-4 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                        <span>Download PDF Matrik</span>
                    </a>

                    @if($canManageJadwal)
                        <button @click="addJadwalModal = true" type="button" class="h-[38px] px-3.5 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                            <span>Tambah Jadwal Sesi</span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="p-6">
                <div class="border border-slate-200/90 rounded-xl overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-700">
                        <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                            <tr>
                                <th class="py-3.5 px-4">Tanggal &amp; Waktu</th>
                                <th class="py-3.5 px-4">Unit Kompetensi</th>
                                <th class="py-3.5 px-4">Ruangan</th>
                                <th class="py-3.5 px-4">Instruktur Pengajar</th>
                                @if($canManageJadwal)
                                    <th class="py-3.5 px-4 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80 bg-white">
                            @forelse($pelatihan->jadwals as $jadwal)
                                @php
                                    $sesiWaktu = $jadwal->sesiWaktuLabel();
                                    $sesiBadgeClass = match ($sesiWaktu) {
                                        'Pagi' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
                                        'Siang' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                                        default => 'bg-slate-100 text-slate-700 ring-slate-600/20',
                                    };
                                    $unitKomp = $jadwal->kurikulum?->unitKompetensi;
                                    $unitNama = $unitKomp?->nama_uk ?? $jadwal->kurikulum?->nama_materi ?? 'Umum';
                                    $unitKode = $unitKomp?->kode_unit ?? $jadwal->kurikulum?->kode_materi;
                                @endphp
                                <tr class="hover:bg-sky-50/40 transition-colors">
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-slate-900 tabular-nums">{{ $jadwal->tanggal ? $jadwal->tanggal->format('d M Y') : '-' }}</span>
                                            @if($sesiWaktu)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold ring-1 ring-inset {{ $sesiBadgeClass }}">
                                                    {{ $sesiWaktu }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] font-mono text-sky-700 font-semibold tabular-nums mt-0.5">
                                            {{ $jadwal->slotLabel() }} &middot; {{ substr($jadwal->waktu_mulai, 0, 5) }} - {{ substr($jadwal->waktu_selesai, 0, 5) }} WIB
                                        </div>
                                        <div class="text-[11px] text-slate-500 tabular-nums mt-0.5">
                                            {{ $jadwal->effectiveJp() }} JP ({{ $jadwal->effectiveDurationMinutes() }} menit)
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-slate-900">{{ $unitNama }}</div>
                                        @if($unitKode)
                                            <div class="text-[11px] font-mono text-slate-500 mt-0.5">{{ $unitKode }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 font-medium text-slate-900">
                                        {{ $jadwal->ruangan }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="font-semibold text-slate-900">{{ $jadwal->instruktur->nama_lengkap ?? 'Belum Ditentukan' }}</span>
                                    </td>
                                    @if($canManageJadwal)
                                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button @click="selectedJadwal = {{ \Illuminate\Support\Js::from(['id_jadwal' => $jadwal->id_jadwal, 'id_kurikulum' => $jadwal->id_kurikulum, 'id_instruktur' => $jadwal->id_instruktur, 'tanggal' => optional($jadwal->tanggal)->format('Y-m-d'), 'jp_mulai' => $jadwal->jp_mulai ?? 1, 'jp_selesai' => $jadwal->jp_selesai ?? 4, 'waktu_mulai' => $jadwal->waktu_mulai, 'waktu_selesai' => $jadwal->waktu_selesai, 'ruangan' => $jadwal->ruangan, 'topik' => $jadwal->topik, 'metode' => $jadwal->metode]) }}; editJadwalModal = true" type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] transition-all duration-150" title="Edit Jadwal">
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                                </button>
                                                <form action="{{ route('jadwals.destroy', $jadwal) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini??')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="tab" value="jadwal">
                                                    <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 active:scale-[0.98] transition-all duration-150" title="Hapus Jadwal">
                                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canManageJadwal ? 5 : 4 }}" class="p-6">
                                        <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                            Belum ada sesi pelajaran yang dijadwalkan.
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
