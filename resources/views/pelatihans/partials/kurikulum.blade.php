    <div x-show="tab === 'kurikulum'" x-cloak class="space-y-5">
        @php
            $kurikulumGroups = $kurikulumData['groups'];
            $kurikulumTotals = $kurikulumData['totals'];
            $tahunLabel = $pelatihan->tahun_anggaran ?: ($pelatihan->tanggal_mulai?->format('Y') ?? date('Y'));
            $pendanaanParts = array_filter([$pelatihan->jenis_pendanaan, $pelatihan->tahun_anggaran]);
            $pendanaanLabel = $pendanaanParts !== [] ? implode(' ', $pendanaanParts) : '-';
        @endphp

        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold tracking-tight text-slate-900">Kurikulum Pelatihan Berbasis Kompetensi</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Struktur kurikulum 3 kelompok sesuai format resmi UPT Balai Latihan Kerja Surabaya.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if($canManageTimModule)
                        <button @click="editKurikulumInfoModal = true" type="button" class="h-[38px] px-3.5 bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                            <svg class="w-3.5 h-3.5 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                            <span>Edit Info Kurikulum</span>
                        </button>
                    @endif

                    @if($pelatihan->kurikulums->isNotEmpty())
                        <a href="{{ route('pelatihans.kurikulums.export-pdf', $pelatihan) }}" class="h-[38px] px-3.5 bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                            <svg class="w-4 h-4 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                            <span>Download PDF Kurikulum</span>
                        </a>
                    @endif

                    @if($canManageTimModule)
                        <button @click="resetAddKurikulumForm(); addKurikulumModal = true" type="button" class="h-[38px] px-3.5 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                            <span>Tambah Item Kurikulum</span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-px bg-slate-200 border border-slate-300/90 rounded-xl overflow-hidden text-xs">
                    <div class="lg:col-span-2 bg-slate-50/90 p-3.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Nama Pelatihan / Kode Program</span>
                        <span class="font-semibold text-slate-900 block mt-1">{{ $pelatihan->nama_pelatihan }} / {{ $pelatihan->kode_pelatihan }}</span>
                    </div>
                    <div class="bg-slate-50/90 p-3.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Kualifikasi / Jenjang Pelatihan</span>
                        <span class="font-semibold text-slate-900 block mt-1">{{ $pelatihan->kualifikasi_jenjang ?: '-' }}</span>
                    </div>
                    <div class="bg-slate-50/90 p-3.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Kejuruan</span>
                        <span class="font-semibold text-slate-900 block mt-1">{{ $pelatihan->kejuruan->nama_kejuruan ?? '-' }}</span>
                    </div>
                    <div class="bg-slate-50/90 p-3.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Jumlah Jam</span>
                        <span class="font-bold text-sky-700 tabular-nums block mt-1">{{ $kurikulumTotals['grand']['total'] }} JP @ 45 menit</span>
                    </div>
                    <div class="bg-slate-50/90 p-3.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Tahap</span>
                        <span class="font-semibold text-slate-900 block mt-1">{{ $pelatihan->tahap ?: '-' }}</span>
                    </div>
                    <div class="bg-slate-50/90 p-3.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Pendanaan</span>
                        <span class="font-semibold text-slate-900 block mt-1">{{ $pendanaanLabel }}</span>
                    </div>
                    <div class="bg-slate-50/90 p-3.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Tahun</span>
                        <span class="font-semibold text-slate-900 tabular-nums block mt-1">{{ $tahunLabel }}</span>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-300">
                    <table class="w-full text-left text-xs text-slate-700 border-collapse">
                        <thead class="bg-slate-100/95 text-slate-800 text-[11px] font-bold uppercase tracking-wider border-b-2 border-slate-400">
                            <tr>
                                <th rowspan="2" class="py-3 px-3 border border-slate-300 text-center align-middle w-14">NO.</th>
                                <th rowspan="2" class="py-3 px-4 border border-slate-300 text-left align-middle">UNIT KOMPETENSI</th>
                                <th rowspan="2" class="py-3 px-4 border border-slate-300 text-left align-middle w-40">KODE UNIT</th>
                                <th rowspan="2" class="py-3 px-4 border border-slate-300 text-left align-middle">NAMA INSTRUKTUR</th>
                                <th colspan="3" class="py-2 px-3 border border-slate-300 border-b-2 border-b-slate-400/70 text-center">PERKIRAAN WAKTU PELATIHAN (JP)</th>
                                @if($canManageTimModule)
                                    <th rowspan="2" class="py-3 px-3 border border-slate-300 text-center align-middle w-24">AKSI</th>
                                @endif
                            </tr>
                            <tr>
                                <th class="py-2 px-2.5 border border-slate-300 text-center align-middle w-20">
                                    <div>T</div>
                                    <div class="text-[10px] font-medium normal-case text-slate-500">(Teori)</div>
                                </th>
                                <th class="py-2 px-2.5 border border-slate-300 text-center align-middle w-20">
                                    <div>P</div>
                                    <div class="text-[10px] font-medium normal-case text-slate-500">(Praktik)</div>
                                </th>
                                <th class="py-2 px-2.5 border border-slate-300 text-center align-middle w-20">
                                    <div>Total</div>
                                    <div class="text-[10px] font-medium normal-case text-slate-500">(JP)</div>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach([
                                ['key' => \App\Models\Kurikulum::KELOMPOK_UNIT_KOMPETENSI, 'heading' => 'I. KELOMPOK UNIT KOMPETENSI', 'subtotalLabel' => 'Jumlah I', 'emptyText' => 'Belum ada data unit kompetensi SKKNI'],
                                ['key' => \App\Models\Kurikulum::KELOMPOK_NON_UNIT_KOMPETENSI, 'heading' => 'II. KELOMPOK NON UNIT KOMPETENSI', 'subtotalLabel' => 'Jumlah II', 'emptyText' => 'Belum ada data non unit kompetensi'],
                                ['key' => \App\Models\Kurikulum::KELOMPOK_OJT, 'heading' => 'III. ON THE JOB TRAINING (OJT)', 'subtotalLabel' => 'Jumlah III', 'emptyText' => 'Belum ada data OJT'],
                            ] as $section)
                                @php
                                    $rows = $kurikulumGroups[$section['key']] ?? [];
                                    $sub = $kurikulumTotals[$section['key']] ?? ['t' => 0, 'p' => 0, 'total' => 0];
                                @endphp
                                <tr class="bg-sky-50/80 font-bold text-slate-900">
                                    <td colspan="{{ $canManageTimModule ? 8 : 7 }}" class="py-2.5 px-4 border border-slate-300">{{ $section['heading'] }}</td>
                                </tr>
                                @forelse($rows as $row)
                                    @php($kuri = $row['model'])
                                    <tr class="bg-white hover:bg-sky-50/40 transition-colors">
                                        <td class="py-3 px-3 border border-slate-300 text-center font-semibold text-slate-800 tabular-nums">{{ $loop->iteration }}</td>
                                        <td class="py-3 px-4 border border-slate-300 text-left">
                                            <div class="font-semibold text-slate-900">{{ $row['unit_nama'] }}</div>
                                            @if($kuri->uraian_materi)
                                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $kuri->uraian_materi }}</div>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 border border-slate-300 text-left font-mono text-[11px] font-semibold text-sky-700">{{ $row['kode_unit'] }}</td>
                                        <td class="py-3 px-4 border border-slate-300 text-left text-slate-800">{{ $row['instruktur_nama'] }}</td>
                                        <td class="py-3 px-3 border border-slate-300 text-center font-medium text-slate-800 tabular-nums">{{ $row['teori_jam'] }}</td>
                                        <td class="py-3 px-3 border border-slate-300 text-center font-medium text-slate-800 tabular-nums">{{ $row['praktek_jam'] }}</td>
                                        <td class="py-3 px-3 border border-slate-300 text-center font-bold text-sky-700 tabular-nums">{{ $row['total_jam'] }}</td>
                                        @if($canManageTimModule)
                                            <td class="py-3 px-3 border border-slate-300 text-center whitespace-nowrap">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <button @click="selectedKurikulum = {{ \Illuminate\Support\Js::from(['id_kurikulum' => $kuri->id_kurikulum, 'kelompok' => $kuri->effectiveKelompok(), 'id_uk' => $kuri->id_uk, 'kode_materi' => $kuri->kode_materi, 'nama_materi' => $kuri->nama_materi, 'id_instruktur' => $kuri->id_instruktur, 'id_instruktur_2' => $kuri->id_instruktur_2, 'nama_instruktur' => $kuri->nama_instruktur, 'nama_instruktur_2' => $kuri->nama_instruktur_2, 'teori_jam' => $kuri->teori_jam, 'praktek_jam' => $kuri->praktek_jam, 'total_jam' => $kuri->total_jam, 'uraian_materi' => $kuri->uraian_materi]) }}; editKurikulumModal = true" type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] transition-all duration-150" title="Edit Item Kurikulum">
                                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                                    </button>
                                                    <form action="{{ route('kurikulums.destroy', $kuri) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini??')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="tab" value="kurikulum">
                                                        <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 active:scale-[0.98] transition-all duration-150" title="Hapus Item Kurikulum">
                                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr class="bg-slate-50/40">
                                        <td colspan="{{ $canManageTimModule ? 8 : 7 }}" class="py-4 px-4 border border-slate-300 text-center text-slate-500 italic">{{ $section['emptyText'] }}</td>
                                    </tr>
                                @endforelse
                                <tr class="bg-slate-100/90 font-semibold text-slate-800">
                                    <td colspan="4" class="py-2.5 px-4 border border-slate-300 text-right">{{ $section['subtotalLabel'] }}</td>
                                    <td class="py-2.5 px-3 border border-slate-300 text-center tabular-nums">{{ $sub['t'] }}</td>
                                    <td class="py-2.5 px-3 border border-slate-300 text-center tabular-nums">{{ $sub['p'] }}</td>
                                    <td class="py-2.5 px-3 border border-slate-300 text-center font-bold text-sky-700 tabular-nums">{{ $sub['total'] }}</td>
                                    @if($canManageTimModule)
                                        <td class="py-2.5 px-3 border border-slate-300"></td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-slate-400">
                            <tr class="bg-sky-50/90 font-bold text-slate-900">
                                <td colspan="4" class="py-3 px-4 border border-slate-300 text-right">Jumlah I s/d III</td>
                                <td class="py-3 px-3 border border-slate-300 text-center tabular-nums">{{ $kurikulumTotals['grand']['t'] }}</td>
                                <td class="py-3 px-3 border border-slate-300 text-center tabular-nums">{{ $kurikulumTotals['grand']['p'] }}</td>
                                <td class="py-3 px-3 border border-slate-300 text-center text-sky-800 tabular-nums">{{ $kurikulumTotals['grand']['total'] }}</td>
                                @if($canManageTimModule)
                                    <td class="py-3 px-3 border border-slate-300"></td>
                                @endif
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
