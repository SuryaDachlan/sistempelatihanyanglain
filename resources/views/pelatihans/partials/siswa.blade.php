    <div x-show="tab === 'siswa'" x-cloak class="space-y-5">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold tracking-tight text-slate-900">KUK Nilai</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Klik unit kompetensi (Kelompok I SKKNI) untuk membuka dan mengisi matriks penilaian KUK (3x uji) langsung di halaman ini.</p>
                </div>
            </div>

            <div class="divide-y divide-slate-200/80">
                @forelse($kukKurikulums as $kuri)
                    @php
                        $unitKuk = $kukUnitData[$kuri->id_kurikulum] ?? ['elemenList' => collect(), 'kriteriaList' => collect(), 'penilaianKukByKey' => []];
                        $elemenList = $unitKuk['elemenList'];
                        $kriteriaList = $unitKuk['kriteriaList'];
                        $penilaianKukByKey = $unitKuk['penilaianKukByKey'];
                        $unitNilaiMap = $penilaianByKurikulumSiswa[$kuri->id_kurikulum] ?? [];
                    @endphp
                    <div>
                        <div class="px-6 py-4 flex flex-col md:flex-row md:items-center justify-between gap-3 hover:bg-sky-50/40 transition-colors">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-mono font-semibold text-sky-700 bg-sky-50 ring-1 ring-inset ring-sky-600/20 px-2.5 py-0.5 rounded-md tabular-nums">
                                        {{ $kuri->unitKompetensi?->kode_unit ?? $kuri->kode_materi }}
                                    </span>
                                    <span class="text-xs sm:text-sm font-semibold text-slate-900">{{ $kuri->nama_materi }}</span>
                                    <span class="text-[11px] font-semibold text-slate-600 tabular-nums">&middot; {{ $kuri->total_jam }} JP</span>
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    @if($kuri->unitKompetensi)
                                        SKKNI: {{ $kuri->unitKompetensi->nama_uk }}
                                    @else
                                        Kelompok I (Unit Kompetensi)
                                    @endif
                                    &bull; Instruktur: {{ $kuri->resolvedInstrukturName($instrukturByKurikulum) }}
                                    &bull; {{ $kriteriaList->count() }} KUK
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button @click="activeKukUnitId = (activeKukUnitId === {{ $kuri->id_kurikulum }} ? null : {{ $kuri->id_kurikulum }})"
                                    type="button"
                                    class="h-8 px-3 rounded-lg text-[11px] font-semibold active:scale-[0.98] transition-all duration-150 inline-flex items-center gap-1.5"
                                    :class="activeKukUnitId === {{ $kuri->id_kurikulum }} ? 'bg-slate-800 text-white shadow-xs' : '{{ $canGrade ? 'bg-[#3192D3] hover:bg-[#267CB8] text-white shadow-xs' : 'bg-white border border-slate-300 hover:bg-slate-50 text-slate-700' }}'">
                                    <span x-text="activeKukUnitId === {{ $kuri->id_kurikulum }} ? 'Tutup Matriks KUK' : '{{ $canGrade ? 'Penilaian Unit' : 'Lihat Penilaian Unit' }}'"></span>
                                </button>
                                <a href="{{ route('pelatihans.units.penilaian.export-pdf', [$pelatihan, $kuri]) }}" class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-[11px] shadow-2xs transition-all duration-150 inline-flex items-center gap-1.5">
                                    <span>Download PDF Penilaian</span>
                                </a>
                            </div>
                        </div>

                        <div x-show="activeKukUnitId === {{ $kuri->id_kurikulum }}" x-cloak class="border-t border-slate-200/80 bg-slate-50/70 p-6 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-xs sm:text-sm font-semibold text-slate-900">
                                        Matriks Penilaian KUK (3x Uji) &ndash; {{ $kuri->unitKompetensi?->kode_unit ?? $kuri->kode_materi }}
                                    </h3>
                                    <p class="text-[11px] text-slate-500">Hasil Akhir otomatis Kompeten (K) jika seluruh KUK bernilai K pada kesempatan terakhir yang terisi.</p>
                                </div>
                                <a href="{{ route('pelatihans.units.penilaian.export-pdf', [$pelatihan, $kuri]) }}" class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 active:scale-[0.98] text-slate-700 border border-slate-300 font-semibold text-[11px] shadow-2xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                                    <span>Download PDF Penilaian</span>
                                </a>
                            </div>

                            @if($kriteriaList->isNotEmpty())
                                <div class="space-y-2 text-xs text-slate-700">
                                    <div class="font-semibold text-slate-900 text-xs uppercase tracking-wider">Daftar Elemen Kompetensi &amp; KUK</div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        @foreach($elemenList as $ek)
                                            <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 space-y-1.5">
                                                <div class="font-semibold text-slate-900">{{ $ek['kode'] }}: {{ $ek['nama_elemen'] }}</div>
                                                <ul class="space-y-1 text-[11px] text-slate-600">
                                                    @foreach($ek['kuks'] as $kuk)
                                                        <li><span class="font-mono font-semibold text-sky-700">{{ $kuk['kode'] }}</span> &ndash; {{ $kuk['deskripsi'] }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="bg-white rounded-xl border border-slate-200/90 overflow-hidden shadow-xs">
                                    @if($canGrade)
                                        <form action="{{ route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kuri]) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="tab" value="siswa">
                                            <input type="hidden" name="redirect_context" value="pelatihan">
                                            <input type="hidden" name="active_kuk_unit_id" value="{{ $kuri->id_kurikulum }}">
                                    @endif

                                    <div class="overflow-x-auto">
                                        <table class="w-full text-left text-xs text-slate-700 border-collapse">
                                            <thead class="bg-slate-100/90 text-slate-800 text-[11px] font-semibold">
                                                <tr class="border-b border-slate-300">
                                                    <th rowspan="3" class="py-2.5 px-3 border-r border-slate-300 text-center align-middle w-10">No</th>
                                                    <th rowspan="3" class="py-2.5 px-4 border-r border-slate-300 align-middle min-w-[180px] sticky left-0 bg-slate-100 z-10">Nama Peserta</th>
                                                    @foreach($elemenList as $ek)
                                                        <th colspan="{{ $ek['kuks']->count() * 3 }}" class="py-2 px-3 border-r border-slate-300 text-center">{{ $ek['kode'] }}</th>
                                                    @endforeach
                                                    <th rowspan="2" class="py-2 px-3 text-center align-middle min-w-[115px]">Hasil Akhir</th>
                                                </tr>
                                                <tr class="border-b border-slate-300">
                                                    @foreach($kriteriaList as $kuk)
                                                        <th colspan="3" class="py-1.5 px-2 border-r border-slate-300 text-center font-mono text-sky-700">{{ $kuk['kode'] }}</th>
                                                    @endforeach
                                                </tr>
                                                <tr class="border-b border-slate-300 text-[10px] text-slate-600">
                                                    @foreach($kriteriaList as $kuk)
                                                        <th class="py-1.5 px-1.5 border-r border-slate-300 text-center min-w-[54px]">1</th>
                                                        <th class="py-1.5 px-1.5 border-r border-slate-300 text-center min-w-[54px]">2</th>
                                                        <th class="py-1.5 px-1.5 border-r border-slate-300 text-center min-w-[54px]">3</th>
                                                    @endforeach
                                                    <th class="py-1.5 px-3 text-center">K / BK</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-200 bg-white">
                                                @forelse($pelatihan->siswas as $siswa)
                                                    @php($nilai = $unitNilaiMap[$siswa->id_siswa] ?? null)
                                                    <tr class="hover:bg-sky-50/40 transition-colors">
                                                        <td class="py-2.5 px-3 border-r border-slate-200 text-center font-semibold text-slate-900 tabular-nums">{{ $loop->iteration }}</td>
                                                        <td class="py-2.5 px-4 border-r border-slate-200 sticky left-0 bg-white z-10">
                                                            <div class="font-semibold text-slate-900">{{ $siswa->nama }}</div>
                                                            <div class="text-[10px] font-mono text-slate-500 tabular-nums">{{ $siswa->nomor_induk }}</div>
                                                        </td>
                                                        @foreach($kriteriaList as $kuk)
                                                            @php($rec = $penilaianKukByKey[$siswa->id_siswa][$kuk['id_kriteria']] ?? null)
                                                            @foreach([1, 2, 3] as $attempt)
                                                                @php($fieldName = 'percobaan_'.$attempt)
                                                                @php($val = $rec?->$fieldName)
                                                                <td class="py-2 px-1 border-r border-slate-200 text-center">
                                                                    @if($canGrade)
                                                                        <select name="penilaian[{{ $siswa->id_siswa }}][{{ $kuk['id_kriteria'] }}][{{ $fieldName }}]"
                                                                            class="w-full h-7 px-1 rounded border border-slate-300 bg-white text-[11px] font-semibold text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                                                            <option value="" {{ $val === null ? 'selected' : '' }}>-</option>
                                                                            <option value="K" {{ $val === 'K' ? 'selected' : '' }}>K</option>
                                                                            <option value="BK" {{ $val === 'BK' ? 'selected' : '' }}>BK</option>
                                                                        </select>
                                                                    @else
                                                                        @if($val === 'K')
                                                                            <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 text-[10px] font-bold">K</span>
                                                                        @elseif($val === 'BK')
                                                                            <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 text-[10px] font-bold">BK</span>
                                                                        @else
                                                                            <span class="text-slate-400">-</span>
                                                                        @endif
                                                                    @endif
                                                                </td>
                                                            @endforeach
                                                        @endforeach
                                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                                            @if($nilai === null)
                                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-600/20">-</span>
                                                            @elseif($nilai->isKompeten())
                                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">K — Kompeten</span>
                                                            @else
                                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">BK — Belum Kompeten</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="{{ 3 + ($kriteriaList->count() * 3) }}" class="p-6">
                                                            <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                                                Belum ada peserta yang terdaftar pada pelatihan ini.
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>

                                    @if($canGrade && $pelatihan->siswas->isNotEmpty())
                                        <div class="px-5 py-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                                            <p class="text-[11px] text-slate-500">Simpan seluruh perubahan nilai percobaan 1, 2, dan 3 untuk menyinkronkan status akhir K / BK.</p>
                                            <button type="submit" class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg shadow-xs transition-all duration-150">
                                                Simpan Matriks KUK
                                            </button>
                                        </div>
                                        </form>
                                    @elseif($canGrade)
                                        </form>
                                    @endif
                                </div>
                            @else
                                <div class="p-4 rounded-xl bg-white border border-slate-200/90 text-xs text-slate-500">
                                    Unit kompetensi ini belum memiliki daftar Elemen Kompetensi &amp; KUK pada master SKKNI.
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-6">
                        <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-xs text-slate-500">
                            Belum ada unit kompetensi (Kelompok I SKKNI) pada kurikulum pelatihan ini.
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold tracking-tight text-slate-900">Daftar Penilaian Siswa</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Ringkasan data peserta pelatihan serta pengelolaan biodata siswa dan penilaian kompetensi per unit.</p>
                </div>

                @if($canManageSiswa || $canGrade)
                    <div class="flex items-center gap-2 shrink-0">
                        <button x-show="! manageSiswaMode" @click="manageSiswaMode = true" type="button" class="h-[38px] px-3.5 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                            <span>Ubah Data Siswa</span>
                        </button>
                        <button x-show="manageSiswaMode" x-cloak @click="manageSiswaMode = false" type="button" class="h-[38px] px-3.5 bg-white border border-slate-300 hover:bg-slate-50 active:scale-[0.98] text-slate-700 font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                            <span>Kembali ke Ringkas</span>
                        </button>
                    </div>
                @endif
            </div>

            <div x-show="! manageSiswaMode" class="p-6">
                <div class="border border-slate-200/90 rounded-xl overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-700">
                        <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                            <tr>
                                <th class="py-3.5 px-4">Nama</th>
                                <th class="py-3.5 px-4">Email</th>
                                <th class="py-3.5 px-4">No HP</th>
                                <th class="py-3.5 px-4">Asal Sekolah/Instansi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80 bg-white">
                            @forelse($pelatihan->siswas as $siswa)
                                <tr class="hover:bg-sky-50/40 transition-colors">
                                    <td class="py-3.5 px-4 font-semibold text-slate-900">{{ $siswa->nama }}</td>
                                    <td class="py-3.5 px-4 text-slate-700">{{ $siswa->email ?: '-' }}</td>
                                    <td class="py-3.5 px-4 text-slate-700 tabular-nums">{{ $siswa->telepon ?: '-' }}</td>
                                    <td class="py-3.5 px-4 text-slate-700">{{ $siswa->instansi_asal ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-6">
                                        <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                            Belum ada siswa / peserta yang didaftarkan pada pelatihan ini.
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div x-show="manageSiswaMode" x-cloak class="p-6 space-y-6">
                <div class="bg-slate-50/70 rounded-xl border border-slate-200/90 p-5 space-y-4">
                    <div class="pb-3.5 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h3 class="text-xs sm:text-sm font-semibold text-slate-900">Tabel Siswa</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Tambah, ubah biodata, atau hapus peserta pelatihan.</p>
                        </div>

                        @if($canManageSiswa)
                            <button @click="addSiswaModal = true" type="button" class="h-9 px-3.5 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-1.5 shrink-0">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                                <span>Daftarkan Siswa</span>
                            </button>
                        @endif
                    </div>

                    <div class="border border-slate-200/90 rounded-xl overflow-x-auto bg-white">
                        <table class="w-full text-left text-xs text-slate-700">
                            <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                                <tr>
                                    <th class="py-3 px-4">No. Induk</th>
                                    <th class="py-3 px-4">Nama</th>
                                    <th class="py-3 px-4">Email</th>
                                    <th class="py-3 px-4">No HP</th>
                                    <th class="py-3 px-4">Asal Sekolah/Instansi</th>
                                    @if($canManageSiswa)
                                        <th class="py-3 px-4 text-right">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/80 bg-white">
                                @forelse($pelatihan->siswas as $siswa)
                                    <tr class="hover:bg-sky-50/40 transition-colors">
                                        <td class="py-3 px-4 font-mono text-[11px] font-semibold text-sky-700 tabular-nums whitespace-nowrap">{{ $siswa->nomor_induk }}</td>
                                        <td class="py-3 px-4 font-semibold text-slate-900">{{ $siswa->nama }}</td>
                                        <td class="py-3 px-4">{{ $siswa->email ?: '-' }}</td>
                                        <td class="py-3 px-4 tabular-nums whitespace-nowrap">{{ $siswa->telepon ?: '-' }}</td>
                                        <td class="py-3 px-4">{{ $siswa->instansi_asal ?: '-' }}</td>
                                        @if($canManageSiswa)
                                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    <button @click="selectedSiswa = {{ \Illuminate\Support\Js::from(['id_siswa' => $siswa->id_siswa, 'nomor_induk' => $siswa->nomor_induk, 'nama' => $siswa->nama, 'email' => $siswa->email, 'telepon' => $siswa->telepon, 'instansi_asal' => $siswa->instansi_asal]) }}; editSiswaModal = true" type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] transition-all duration-150" title="Edit Siswa">
                                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                                    </button>
                                                    <form action="{{ route('siswas.destroy', $siswa) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini??')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="tab" value="siswa">
                                                        <input type="hidden" name="manage_siswa" value="1">
                                                        <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 active:scale-[0.98] transition-all duration-150" title="Hapus Siswa">
                                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canManageSiswa ? 6 : 5 }}" class="p-6">
                                            <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                                Belum ada siswa yang terdaftar pada pelatihan ini.
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-slate-50/70 rounded-xl border border-slate-200/90 p-5 space-y-4">
                    <div class="pb-3.5 border-b border-slate-200/80">
                        <h3 class="text-xs sm:text-sm font-semibold text-slate-900">Tabel Penilaian</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Rekapitulasi dan pembaruan status kompetensi (K / BK) siswa per unit.</p>
                    </div>

                    <div class="border border-slate-200/90 rounded-xl overflow-x-auto bg-white">
                        <table class="w-full text-left text-xs text-slate-700">
                            <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                                <tr>
                                    <th class="py-3 px-4">Siswa</th>
                                    <th class="py-3 px-4">Rekapitulasi Kompetensi Unit</th>
                                    @if($canGrade && $kukKurikulums->isNotEmpty())
                                        <th class="py-3 px-4">Perbarui Penilaian (K / BK)</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/80 bg-white">
                                @forelse($pelatihan->siswas as $siswa)
                                    <tr class="hover:bg-sky-50/40 transition-colors align-top">
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="font-semibold text-slate-900">{{ $siswa->nama }}</div>
                                            <div class="text-[11px] font-mono text-slate-500 tabular-nums mt-0.5">{{ $siswa->nomor_induk }}</div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            @if($siswa->penilaians->count() > 0)
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                                    @foreach($siswa->penilaians as $nilai)
                                                        <div class="bg-slate-50/80 p-3 rounded-xl border border-slate-200/90 text-xs space-y-1.5">
                                                            <div class="flex items-start justify-between gap-2">
                                                                <span class="font-semibold text-slate-900 leading-snug">{{ $nilai->kurikulum->nama_materi ?? 'Materi' }}</span>
                                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-medium uppercase tracking-wide shrink-0 ring-1 ring-inset
                                                                    {{ $nilai->isKompeten() ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-rose-50 text-rose-700 ring-rose-600/20' }}">
                                                                    {{ $nilai->label_kompetensi }}
                                                                </span>
                                                            </div>
                                                            @if($nilai->kurikulum)
                                                                <div class="flex items-center gap-2 text-[11px]">
                                                                    <a href="{{ route('pelatihans.units.show', [$pelatihan, $nilai->kurikulum]) }}?from=siswa" class="text-sky-700 hover:underline font-medium">Buka Unit / KUK</a>
                                                                    <span class="text-slate-300">|</span>
                                                                    <a href="{{ route('pelatihans.units.penilaian.export-pdf', [$pelatihan, $nilai->kurikulum]) }}" class="text-sky-700 hover:underline font-medium">PDF Penilaian</a>
                                                                </div>
                                                            @endif
                                                            @if($nilai->catatan)
                                                                <div class="text-[11px] text-slate-500 italic">"{{ $nilai->catatan }}"</div>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="text-xs text-slate-500 italic">Belum ada penilaian kompetensi untuk siswa ini.</span>
                                            @endif
                                        </td>
                                        @if($canGrade && $kukKurikulums->isNotEmpty())
                                            <td class="py-3.5 px-4 min-w-[260px]">
                                                <form action="{{ route('penilaians.store', $siswa) }}" method="POST" class="space-y-2">
                                                    @csrf
                                                    <input type="hidden" name="tab" value="siswa">
                                                    <input type="hidden" name="manage_siswa" value="1">
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                        <select name="kurikulum_id" required class="h-9 px-2.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                                            @foreach($kukKurikulums as $kuri)
                                                                <option value="{{ $kuri->id_kurikulum }}">{{ $kuri->kode_materi }} - {{ $kuri->nama_materi }}</option>
                                                            @endforeach
                                                        </select>
                                                        <select name="status_kompetensi" required class="h-9 px-2.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                                            <option value="K">K — Kompeten</option>
                                                            <option value="BK">BK — Belum Kompeten</option>
                                                        </select>
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <input type="text" name="catatan" placeholder="Catatan evaluasi (opsional)" class="flex-1 h-9 px-2.5 border border-slate-300 rounded-lg text-xs text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                                        <button type="submit" class="h-9 px-3 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150 shrink-0">Simpan Status</button>
                                                    </div>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ ($canGrade && $kukKurikulums->isNotEmpty()) ? 3 : 2 }}" class="p-6">
                                            <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                                Belum ada peserta yang dapat dinilai pada pelatihan ini.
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
    </div>
