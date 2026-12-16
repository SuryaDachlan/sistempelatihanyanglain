    <div x-show="tab === 'barang'" x-data="{ barangFilterUnit: '', barangFilterStatus: '' }" x-cloak class="space-y-5">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Barang</p>
                <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $barangSummary['total'] }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Diajukan</p>
                <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $barangSummary['diajukan'] }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Disetujui</p>
                <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $barangSummary['disetujui'] }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Tersedia</p>
                <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $barangSummary['tersedia'] }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold tracking-tight text-slate-900">All Barang Pelatihan (Semua Unit)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Rekapitulasi kebutuhan alat dan bahan seluruh unit kompetensi dalam pelatihan ini.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('pelatihans.barangs.export-csv', $pelatihan) }}" class="h-[38px] px-3.5 bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                        <svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Export CSV</span>
                    </a>

                    <a href="{{ route('pelatihans.barangs.export-pdf', $pelatihan) }}" class="h-[38px] px-3.5 bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                        <svg class="w-4 h-4 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                        <span>Download PDF Bahan</span>
                    </a>

                    @if($canManageBarang)
                        <button @click="addBarangModal = true" type="button" class="h-[38px] px-3.5 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                            <span>Tambah Barang / Bahan</span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="p-6 space-y-5">
                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/90 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Filter Unit Kompetensi</label>
                        <select x-model="barangFilterUnit" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            <option value="">Semua Unit</option>
                            @foreach($pelatihan->kurikulums as $kuri)
                                <option value="{{ $kuri->id_kurikulum }}">
                                    {{ $kuri->unitKompetensi?->kode_unit ?? $kuri->kode_materi }} &ndash; {{ $kuri->nama_materi }}
                                </option>
                            @endforeach
                            <option value="none">Umum / Tanpa Unit</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Filter Ketersediaan</label>
                        <select x-model="barangFilterStatus" class="w-full h-10 px-3 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            <option value="">Semua Status</option>
                            <option value="diajukan">Diajukan</option>
                            <option value="disetujui">Disetujui</option>
                            <option value="tersedia">Tersedia di Lab</option>
                        </select>
                    </div>
                </div>

                <div class="border border-slate-200/90 rounded-xl overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-700">
                        <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                            <tr>
                                <th class="py-3.5 px-4">Nama Barang</th>
                                <th class="py-3.5 px-4">Unit Kompetensi (Matkul)</th>
                                <th class="py-3.5 px-4 text-center">Jumlah &amp; Satuan</th>
                                <th class="py-3.5 px-4">Keterangan</th>
                                <th class="py-3.5 px-4">Ketersediaan</th>
                                <th class="py-3.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80 bg-white">
                            @forelse($pelatihan->barangs as $brg)
                                <tr x-show="(barangFilterUnit === '' || barangFilterUnit === '{{ $brg->id_kurikulum ?? 'none' }}') && (barangFilterStatus === '' || barangFilterStatus === '{{ $brg->status }}')"
                                    class="hover:bg-sky-50/40 transition-colors align-top">
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-slate-900">{{ $brg->nama_bahan_baku }}</div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $brg->spesifikasi ?? '-' }}</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($brg->kurikulum)
                                            <div class="font-semibold text-slate-900">{{ $brg->kurikulum->unitKompetensi?->kode_unit ?? $brg->kurikulum->kode_materi }}</div>
                                            <div class="text-[11px] text-slate-500 mt-0.5">{{ $brg->kurikulum->unitKompetensi?->judul_unit ?? $brg->kurikulum->nama_materi }}</div>
                                        @else
                                            <span class="text-slate-500">Umum / Tanpa Unit</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                        {{ $brg->jumlah_pakai }} {{ $brg->satuan }}
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-700">
                                        {{ $brg->keterangan ?? '-' }}
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if($brg->status === 'disetujui')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                                Disetujui
                                            </span>
                                        @elseif($brg->status === 'tersedia')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20">
                                                Tersedia
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                                Diajukan
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-1.5">
                                            @if($canManageBarang)
                                                <button @click="selectedBarang = {{ \Illuminate\Support\Js::from(['id_bahan' => $brg->id_bahan, 'id_kurikulum' => $brg->id_kurikulum, 'nama_bahan_baku' => $brg->nama_bahan_baku, 'kategori' => $brg->kategori, 'jumlah_pakai' => $brg->jumlah_pakai, 'satuan' => $brg->satuan, 'spesifikasi' => $brg->spesifikasi, 'status' => $brg->status, 'keterangan' => $brg->keterangan]) }}; editBarangModal = true" type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] transition-all duration-150" title="Edit Barang">
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                                </button>
                                                <form action="{{ route('barangs.destroy', $brg) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="tab" value="barang">
                                                    <input type="hidden" name="redirect_context" value="pelatihan">
                                                    <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 active:scale-[0.98] transition-all duration-150" title="Hapus Barang">
                                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-6">
                                        <div class="max-w-md mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                            Belum ada kebutuhan barang yang dicatat. Silakan tambahkan kebutuhan bahan dari masing-masing Unit Kompetensi pada tab Kurikulum.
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
