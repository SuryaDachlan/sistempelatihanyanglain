    @if($canEditIdentitas)
    <template x-teleport="body">
    <div x-show="editIdentitasModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="editIdentitasModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Edit Identitas Pelatihan</h3>
                <button @click="editIdentitasModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('pelatihans.update', $pelatihan) }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                @method('PUT')
                <input type="hidden" name="tab" :value="tab">
                <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                    @if($errors->any())
                        <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">ID Pelatihan</label>
                            <div class="h-[42px] px-3.5 border border-slate-200 rounded-lg bg-slate-50 flex items-center font-mono text-[13px] font-semibold text-slate-900 tabular-nums">#{{ $pelatihan->id_pelatihan }}</div>
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kejuruan <span class="text-rose-600">*</span></label>
                            <select name="kejuruan_id" required class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                @foreach($kejuruans as $kejuruan)
                                    <option value="{{ $kejuruan->id_kejuruan }}" {{ old('kejuruan_id', $pelatihan->id_kejuruan) == $kejuruan->id_kejuruan ? 'selected' : '' }}>{{ $kejuruan->nama_kejuruan }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nama Pelatihan <span class="text-rose-600">*</span></label>
                        <input type="text" name="nama_pelatihan" value="{{ old('nama_pelatihan', $pelatihan->nama_pelatihan) }}" required placeholder="Contoh: Pelatihan Web Development"
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Penanggung Jawab</label>
                        @if($canManagePJ)
                            <select name="penanggung_jawab_id" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Belum Ditunjuk --</option>
                                @foreach($pjUsers as $pjUser)
                                    <option value="{{ $pjUser->id_user }}" {{ old('penanggung_jawab_id', $pelatihan->id_penanggung_jawab) == $pjUser->id_user ? 'selected' : '' }}>{{ $pjUser->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        @else
                            <div class="h-[42px] px-3.5 border border-slate-200 rounded-lg bg-slate-50 flex items-center text-[13px] font-semibold text-slate-900">
                                {{ $pelatihan->penanggungJawab->nama_lengkap ?? 'Belum Ditunjuk' }}
                            </div>
                        @endif
                        <p class="text-[11px] text-slate-500 mt-1">Penunjukan PJ hanya dapat diubah oleh Ketua Kejuruan.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kepala UPT</label>
                            <select name="kepala_upt_id" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Belum Ditunjuk --</option>
                                @foreach($manajemens as $manajemen)
                                    <option value="{{ $manajemen->id_user }}" {{ old('kepala_upt_id', $pelatihan->id_kepala_upt) == $manajemen->id_user ? 'selected' : '' }}>{{ $manajemen->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kepala KASI</label>
                            <select name="kepala_kasi_id" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Belum Ditunjuk --</option>
                                @foreach($manajemens as $manajemen)
                                    <option value="{{ $manajemen->id_user }}" {{ old('kepala_kasi_id', $pelatihan->id_kasi_ps) == $manajemen->id_user ? 'selected' : '' }}>{{ $manajemen->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Instruktur</label>
                        <div class="min-h-[42px] px-3.5 py-2 border border-slate-200 rounded-lg bg-slate-50 flex flex-wrap items-center gap-1.5">
                            @forelse($instrukturList as $instruktur)
                                <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20 text-[11px] font-medium">{{ $instruktur->nama_lengkap }}</span>
                            @empty
                                <span class="text-xs text-slate-500 italic">Belum ada instruktur</span>
                            @endforelse
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Instruktur mengikuti jadwal pelajaran yang ditetapkan pengelola.</p>
                    </div>
                </div>

                <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button @click="editIdentitasModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                    <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    </template>
    @endif

    @if($canManageTimModule || $canManageJadwal || $canManageBarang || $canManageSiswa)
    <template x-teleport="body">
    <div x-show="editKurikulumInfoModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="editKurikulumInfoModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Edit Info Dokumen Kurikulum</h3>
                <button @click="editKurikulumInfoModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('pelatihans.kurikulum-info.update', $pelatihan) }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                @method('PUT')
                <input type="hidden" name="tab" value="kurikulum">
                <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kualifikasi / Jenjang Pelatihan</label>
                        <input type="text" name="kualifikasi_jenjang" value="{{ old('kualifikasi_jenjang', $pelatihan->kualifikasi_jenjang ?? '-') }}" placeholder="Contoh: -"
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tahap</label>
                        <input type="text" name="tahap" value="{{ old('tahap', $pelatihan->tahap) }}" placeholder="Contoh: Tahap I"
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Jenis Pendanaan</label>
                            <select name="jenis_pendanaan" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Pilih Pendanaan --</option>
                                @foreach(['APBD', 'APBN', 'Mandiri'] as $pendanaanOpt)
                                    <option value="{{ $pendanaanOpt }}" {{ old('jenis_pendanaan', $pelatihan->jenis_pendanaan) === $pendanaanOpt ? 'selected' : '' }}>{{ $pendanaanOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tahun Anggaran</label>
                            <input type="text" name="tahun_anggaran" value="{{ old('tahun_anggaran', $pelatihan->tahun_anggaran ?? ($pelatihan->tanggal_mulai?->format('Y') ?? date('Y'))) }}" placeholder="Contoh: 2026"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                    </div>
                </div>

                <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button @click="editKurikulumInfoModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                    <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Simpan Info Kurikulum</button>
                </div>
            </form>
        </div>
    </div>
    </template>

    <template x-teleport="body">
    <div x-show="addKurikulumModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="addKurikulumModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Tambah Item Kurikulum</h3>
                <button @click="addKurikulumModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('kurikulums.store', $pelatihan) }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" name="tab" value="kurikulum">
                <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kelompok Kurikulum <span class="text-rose-600">*</span></label>
                        <select name="kelompok" x-model="addKurikulumForm.kelompok" required class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            <option value="unit_kompetensi">I. Kelompok Unit Kompetensi (SKKNI)</option>
                            <option value="non_unit_kompetensi">II. Kelompok Non Unit Kompetensi</option>
                            <option value="ojt">III. On The Job Training (OJT)</option>
                        </select>
                    </div>

                    <div x-show="addKurikulumForm.kelompok === 'unit_kompetensi'">
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Pilih Unit Kompetensi SKKNI</label>
                        <select name="unit_kompetensi_id" x-model="addKurikulumForm.unit_kompetensi_id" @change="applyAddUnitSelection($event.target.value)" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            <option value="">-- Pilih dari Master SKKNI (opsional) --</option>
                            @foreach($unitKompetensis as $uk)
                                    <option value="{{ $uk->id_uk }}">{{ $uk->kode_unit }} - {{ $uk->nama_uk }}@if(! $pelatihan->skkni && $uk->skkni) ({{ $uk->skkni->nomor_skkni }})@endif</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kode Unit <span class="text-rose-600">*</span></label>
                            <input type="text" name="kode_materi" x-model="addKurikulumForm.kode_materi" required placeholder="Contoh: J.620100.001 / FMD"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 font-mono focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Unit Kompetensi / Materi <span class="text-rose-600">*</span></label>
                            <input type="text" name="nama_materi" x-model="addKurikulumForm.nama_materi" required placeholder="Contoh: Soft Skill / Menggunakan Struktur Data"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Pilih Instruktur 1</label>
                            <select name="id_instruktur" x-model="addKurikulumForm.id_instruktur" @change="syncInstructorName(addKurikulumForm, $event.target.value, 'nama_instruktur')" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Pilih Instruktur 1 --</option>
                                @foreach($instructors as $inst)
                                    <option value="{{ $inst->id_user }}">{{ $inst->nama_lengkap }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="nama_instruktur" x-model="addKurikulumForm.nama_instruktur">
                            <p class="mt-1 text-[11px] text-slate-500" x-show="addKurikulumForm.nama_instruktur">Terpilih: <span class="font-semibold text-slate-700" x-text="addKurikulumForm.nama_instruktur"></span></p>
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Pilih Instruktur 2</label>
                            <select name="id_instruktur_2" x-model="addKurikulumForm.id_instruktur_2" @change="syncInstructorName(addKurikulumForm, $event.target.value, 'nama_instruktur_2')" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Pilih Instruktur 2 (opsional) --</option>
                                @foreach($instructors as $inst)
                                    <option value="{{ $inst->id_user }}">{{ $inst->nama_lengkap }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="nama_instruktur_2" x-model="addKurikulumForm.nama_instruktur_2">
                            <p class="mt-1 text-[11px] text-slate-500" x-show="addKurikulumForm.nama_instruktur_2">Terpilih: <span class="font-semibold text-slate-700" x-text="addKurikulumForm.nama_instruktur_2"></span></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">JP Teori (T)</label>
                            <input type="number" name="teori_jam" x-model.number="addKurikulumForm.teori_jam" min="0"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">JP Praktik (P)</label>
                            <input type="number" name="praktek_jam" x-model.number="addKurikulumForm.praktek_jam" min="0"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Total JP</label>
                            <input type="number" name="total_jam" :value="computedTotalJp(addKurikulumForm.teori_jam, addKurikulumForm.praktek_jam, addKurikulumForm.total_jam)" @input="addKurikulumForm.total_jam = Number($event.target.value)" min="0"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-slate-50 text-[13px] font-bold text-sky-700 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Uraian Materi / Keterangan</label>
                        <textarea name="pokok_bahasan" x-model="addKurikulumForm.pokok_bahasan" rows="2" placeholder="Ringkasan materi atau catatan pelaksanaan..."
                            class="simpel-form-textarea w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 resize-y focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition"></textarea>
                    </div>
                </div>

                <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button @click="addKurikulumModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                    <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Simpan Kurikulum</button>
                </div>
            </form>
        </div>
    </div>
    </template>

    <template x-teleport="body">
    <div x-show="addJadwalModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="addJadwalModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Jadwalkan Sesi Pelajaran</h3>
                <button @click="addJadwalModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('jadwals.store', $pelatihan) }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" name="tab" value="jadwal">
                <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Materi Kurikulum</label>
                            <select name="kurikulum_id" x-model="addJadwalForm.kurikulum_id" @change="applyJadwalInstructorFromKurikulum(addJadwalForm, $event.target.value)" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Pilih Materi Kurikulum --</option>
                                @foreach($pelatihan->kurikulums as $kuri)
                                    <option value="{{ $kuri->id_kurikulum }}">{{ $kuri->kode_materi }} - {{ $kuri->nama_materi }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Instruktur Pengajar</label>
                            <select name="instruktur_id" x-model="addJadwalForm.instruktur_id" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Pilih Instruktur Pengampu --</option>
                                @foreach($instructors as $inst)
                                    <option value="{{ $inst->id_user }}">{{ $inst->nama_lengkap }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[11px] text-slate-500">Terisi otomatis dari instruktur materi (bisa diubah).</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tanggal <span class="text-rose-600">*</span></label>
                            <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" required
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">JP Mulai <span class="text-rose-600">*</span></label>
                            <select name="jp_mulai" x-model.number="addJadwalForm.jp_mulai" required
                                class="simpel-form-control w-full h-[42px] px-3 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                @foreach(\App\Support\JadwalSlotService::SLOTS as $jp => $slot)
                                    <option value="{{ $jp }}">JP {{ $jp }} ({{ $slot['mulai'] }} - {{ $slot['selesai'] }})</option>
                                    @if($jp === \App\Support\JadwalSlotService::ISOMA['after_jp'])
                                        <option value="" disabled>ISOMA ({{ \App\Support\JadwalSlotService::ISOMA['mulai'] }} - {{ \App\Support\JadwalSlotService::ISOMA['selesai'] }} WIB)</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">JP Selesai <span class="text-rose-600">*</span></label>
                            <select name="jp_selesai" x-model.number="addJadwalForm.jp_selesai" required
                                class="simpel-form-control w-full h-[42px] px-3 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                @foreach(\App\Support\JadwalSlotService::SLOTS as $jp => $slot)
                                    <option value="{{ $jp }}">JP {{ $jp }} ({{ $slot['mulai'] }} - {{ $slot['selesai'] }})</option>
                                    @if($jp === \App\Support\JadwalSlotService::ISOMA['after_jp'])
                                        <option value="" disabled>ISOMA ({{ \App\Support\JadwalSlotService::ISOMA['mulai'] }} - {{ \App\Support\JadwalSlotService::ISOMA['selesai'] }} WIB)</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200/90 bg-slate-50/80 px-4 py-3 text-xs text-slate-700"
                        x-data="{ get preview() { return slotPreview(addJadwalForm.jp_mulai, addJadwalForm.jp_selesai); } }">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-slate-900 tabular-nums" x-text="preview.waktu"></span>
                            <span class="font-semibold text-sky-700 tabular-nums" x-show="preview.valid"
                                x-text="preview.jumlahJp + ' JP (' + preview.durasiMenit + ' menit)'"></span>
                        </div>
                        <div class="text-[11px] text-slate-500 mt-1">
                            Standar 1 JP = 45 menit. Jeda ISOMA: 11:45 - 12:45 WIB (antara JP 5 dan JP 6).
                        </div>
                        <div x-show="preview.includesIsoma" class="mt-1.5 inline-flex items-center px-2 py-0.5 rounded bg-amber-50 ring-1 ring-inset ring-amber-600/20 text-amber-700 text-[11px] font-medium">
                            Sesi melewati jeda ISOMA 11:45 - 12:45 WIB (istirahat tidak dihitung ke total JP).
                        </div>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Ruangan / Lab <span class="text-rose-600">*</span></label>
                        <input type="text" name="ruangan" value="{{ old('ruangan') }}" required placeholder="Contoh: Lab Komputer 01"
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Deskripsi / Uraian Laporan Mengajar</label>
                        <textarea name="topik" rows="2" placeholder="Contoh: Pengenalan dan praktik instalasi komponen dasar"
                            class="simpel-form-control w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">{{ old('topik') }}</textarea>
                    </div>
                </div>

                <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button @click="addJadwalModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                    <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>
    </template>

    <template x-teleport="body">
    <div x-show="addBarangModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="addBarangModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Catat Kebutuhan Penggunaan Barang</h3>
                <button @click="addBarangModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('barangs.store', $pelatihan) }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" name="tab" value="barang">
                <input type="hidden" name="redirect_context" value="pelatihan">
                <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nama Barang / Peralatan <span class="text-rose-600">*</span></label>
                            <input type="text" name="nama_barang" value="{{ old('nama_barang') }}" required placeholder="Contoh: Switch Hub 24 Port Gigabit"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kategori <span class="text-rose-600">*</span></label>
                            <select name="kategori" required class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="alat" {{ old('kategori') === 'alat' ? 'selected' : '' }}>Alat Utama</option>
                                <option value="bahan_habis_pakai" {{ old('kategori') === 'bahan_habis_pakai' ? 'selected' : '' }}>Bahan Habis Pakai</option>
                                <option value="atk" {{ old('kategori') === 'atk' ? 'selected' : '' }}>ATK &amp; Modul</option>
                                <option value="sarana" {{ old('kategori') === 'sarana' ? 'selected' : '' }}>Sarana / Prasarana</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Jumlah <span class="text-rose-600">*</span></label>
                            <input type="number" name="jumlah" value="{{ old('jumlah', 1) }}" min="1" required
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Satuan <span class="text-rose-600">*</span></label>
                            <input type="text" name="satuan" value="{{ old('satuan', 'Unit') }}" required placeholder="Contoh: Unit / Pcs / Rim"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Status Ketersediaan</label>
                            <select name="status" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="diajukan" {{ old('status') === 'diajukan' ? 'selected' : '' }}>Diajukan</option>
                                <option value="disetujui" {{ old('status') === 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                                <option value="tersedia" {{ old('status') === 'tersedia' ? 'selected' : '' }}>Tersedia di Lab</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tautkan ke Unit Kompetensi (Opsional)</label>
                        <select name="id_kurikulum" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            <option value="">-- Umum / Tanpa Unit Kompetensi --</option>
                            @foreach($pelatihan->kurikulums as $kuri)
                                <option value="{{ $kuri->id_kurikulum }}" {{ (string) old('id_kurikulum') === (string) $kuri->id_kurikulum ? 'selected' : '' }}>
                                    {{ $kuri->unitKompetensi?->kode_unit ?? $kuri->kode_materi }} - {{ $kuri->nama_materi }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Spesifikasi Teknis</label>
                        <textarea name="spesifikasi" rows="2" placeholder="Merk, tipe, kapasitas, atau standar minimum..."
                            class="simpel-form-textarea w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 resize-y focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">{{ old('spesifikasi') }}</textarea>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Keterangan Penggunaan</label>
                        <input type="text" name="keterangan" value="{{ old('keterangan') }}" placeholder="Contoh: Untuk lab 01 atau pembagian peserta"
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>
                </div>

                <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button @click="addBarangModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                    <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Simpan Logistik</button>
                </div>
            </form>
        </div>
    </div>
    </template>

    <template x-teleport="body">
    <div x-show="editKurikulumModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="editKurikulumModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Edit Materi Kurikulum</h3>
                <button @click="editKurikulumModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <template x-if="selectedKurikulum">
                <form :action="'{{ url('/kurikulums') }}/' + selectedKurikulum.id_kurikulum" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="tab" value="kurikulum">
                    <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kelompok Kurikulum <span class="text-rose-600">*</span></label>
                            <select name="kelompok" x-model="selectedKurikulum.kelompok" required class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="unit_kompetensi">I. Kelompok Unit Kompetensi (SKKNI)</option>
                                <option value="non_unit_kompetensi">II. Kelompok Non Unit Kompetensi</option>
                                <option value="ojt">III. On The Job Training (OJT)</option>
                            </select>
                        </div>

                        <div x-show="selectedKurikulum.kelompok === 'unit_kompetensi'">
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tautkan ke Unit Kompetensi SKKNI</label>
                            <select name="unit_kompetensi_id" x-model="selectedKurikulum.id_uk" @change="applyEditUnitSelection($event.target.value)" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Tanpa Tautan Unit --</option>
                                @foreach($unitKompetensis as $uk)
                                        <option value="{{ $uk->id_uk }}">{{ $uk->kode_unit }} - {{ $uk->nama_uk }}@if(! $pelatihan->skkni && $uk->skkni) ({{ $uk->skkni->nomor_skkni }})@endif</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kode Unit <span class="text-rose-600">*</span></label>
                                <input type="text" name="kode_materi" x-model="selectedKurikulum.kode_materi" required placeholder="Contoh: MAT-01"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 font-mono focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Unit Kompetensi / Materi <span class="text-rose-600">*</span></label>
                                <input type="text" name="nama_materi" x-model="selectedKurikulum.nama_materi" required placeholder="Contoh: Pemrograman Framework Laravel"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Pilih Instruktur 1</label>
                                <select name="id_instruktur" x-model="selectedKurikulum.id_instruktur" @change="syncInstructorName(selectedKurikulum, $event.target.value, 'nama_instruktur')" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    <option value="">-- Pilih Instruktur 1 --</option>
                                    @foreach($instructors as $inst)
                                        <option value="{{ $inst->id_user }}">{{ $inst->nama_lengkap }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="nama_instruktur" x-model="selectedKurikulum.nama_instruktur">
                                <p class="mt-1 text-[11px] text-slate-500" x-show="selectedKurikulum.nama_instruktur">Terpilih: <span class="font-semibold text-slate-700" x-text="selectedKurikulum.nama_instruktur"></span></p>
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Pilih Instruktur 2</label>
                                <select name="id_instruktur_2" x-model="selectedKurikulum.id_instruktur_2" @change="syncInstructorName(selectedKurikulum, $event.target.value, 'nama_instruktur_2')" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    <option value="">-- Pilih Instruktur 2 (opsional) --</option>
                                    @foreach($instructors as $inst)
                                        <option value="{{ $inst->id_user }}">{{ $inst->nama_lengkap }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="nama_instruktur_2" x-model="selectedKurikulum.nama_instruktur_2">
                                <p class="mt-1 text-[11px] text-slate-500" x-show="selectedKurikulum.nama_instruktur_2">Terpilih: <span class="font-semibold text-slate-700" x-text="selectedKurikulum.nama_instruktur_2"></span></p>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">JP Teori (T)</label>
                                <input type="number" name="teori_jam" x-model.number="selectedKurikulum.teori_jam" min="0"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">JP Praktik (P)</label>
                                <input type="number" name="praktek_jam" x-model.number="selectedKurikulum.praktek_jam" min="0"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Total JP</label>
                                <input type="number" name="total_jam" :value="computedTotalJp(selectedKurikulum.teori_jam, selectedKurikulum.praktek_jam, selectedKurikulum.total_jam)" @input="selectedKurikulum.total_jam = Number($event.target.value)" min="0"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-slate-50 text-[13px] font-bold text-sky-700 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Uraian Materi / Keterangan</label>
                            <textarea name="pokok_bahasan" x-model="selectedKurikulum.uraian_materi" rows="2" placeholder="Ringkasan materi atau catatan pelaksanaan..."
                                class="simpel-form-textarea w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 resize-y focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition"></textarea>
                        </div>
                    </div>

                    <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                        <button @click="editKurikulumModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                        <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Perbarui Kurikulum</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
    </template>

    <template x-teleport="body">
    <div x-show="editJadwalModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="editJadwalModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Edit Jadwal Sesi Pelajaran</h3>
                <button @click="editJadwalModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <template x-if="selectedJadwal">
                <form :action="'{{ url('/jadwals') }}/' + selectedJadwal.id_jadwal" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="tab" value="jadwal">
                    <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Materi Kurikulum</label>
                                <select name="kurikulum_id" x-model="selectedJadwal.id_kurikulum" @change="applyJadwalInstructorFromKurikulum(selectedJadwal, $event.target.value)" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    <option value="">-- Pilih Materi Kurikulum --</option>
                                    @foreach($pelatihan->kurikulums as $kuri)
                                        <option value="{{ $kuri->id_kurikulum }}">{{ $kuri->kode_materi }} - {{ $kuri->nama_materi }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Instruktur Pengajar</label>
                                <select name="instruktur_id" x-model="selectedJadwal.id_instruktur" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    <option value="">-- Pilih Instruktur Pengampu --</option>
                                    @foreach($instructors as $inst)
                                        <option value="{{ $inst->id_user }}">{{ $inst->nama_lengkap }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-[11px] text-slate-500">Terisi otomatis dari instruktur materi (bisa diubah).</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tanggal <span class="text-rose-600">*</span></label>
                                <input type="date" name="tanggal" :value="selectedJadwal.tanggal" required
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">JP Mulai <span class="text-rose-600">*</span></label>
                                <select name="jp_mulai" x-model.number="selectedJadwal.jp_mulai" required
                                    class="simpel-form-control w-full h-[42px] px-3 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    @foreach(\App\Support\JadwalSlotService::SLOTS as $jp => $slot)
                                        <option value="{{ $jp }}">JP {{ $jp }} ({{ $slot['mulai'] }} - {{ $slot['selesai'] }})</option>
                                        @if($jp === \App\Support\JadwalSlotService::ISOMA['after_jp'])
                                            <option value="" disabled>ISOMA ({{ \App\Support\JadwalSlotService::ISOMA['mulai'] }} - {{ \App\Support\JadwalSlotService::ISOMA['selesai'] }} WIB)</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">JP Selesai <span class="text-rose-600">*</span></label>
                                <select name="jp_selesai" x-model.number="selectedJadwal.jp_selesai" required
                                    class="simpel-form-control w-full h-[42px] px-3 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    @foreach(\App\Support\JadwalSlotService::SLOTS as $jp => $slot)
                                        <option value="{{ $jp }}">JP {{ $jp }} ({{ $slot['mulai'] }} - {{ $slot['selesai'] }})</option>
                                        @if($jp === \App\Support\JadwalSlotService::ISOMA['after_jp'])
                                            <option value="" disabled>ISOMA ({{ \App\Support\JadwalSlotService::ISOMA['mulai'] }} - {{ \App\Support\JadwalSlotService::ISOMA['selesai'] }} WIB)</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200/90 bg-slate-50/80 px-4 py-3 text-xs text-slate-700"
                            x-data="{ get preview() { return slotPreview(selectedJadwal.jp_mulai, selectedJadwal.jp_selesai); } }">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900 tabular-nums" x-text="preview.waktu"></span>
                                <span class="font-semibold text-sky-700 tabular-nums" x-show="preview.valid"
                                    x-text="preview.jumlahJp + ' JP (' + preview.durasiMenit + ' menit)'"></span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1">
                                Standar 1 JP = 45 menit. Jeda ISOMA: 11:45 - 12:45 WIB (antara JP 5 dan JP 6).
                            </div>
                            <div x-show="preview.includesIsoma" class="mt-1.5 inline-flex items-center px-2 py-0.5 rounded bg-amber-50 ring-1 ring-inset ring-amber-600/20 text-amber-700 text-[11px] font-medium">
                                Sesi melewati jeda ISOMA 11:45 - 12:45 WIB (istirahat tidak dihitung ke total JP).
                            </div>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Ruangan / Lab <span class="text-rose-600">*</span></label>
                            <input type="text" name="ruangan" :value="selectedJadwal.ruangan" required placeholder="Contoh: Lab Komputer 01"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Deskripsi / Uraian Laporan Mengajar</label>
                            <textarea name="topik" rows="2" x-model="selectedJadwal.topik" placeholder="Contoh: Pengenalan dan praktik instalasi komponen dasar"
                                class="simpel-form-control w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition"></textarea>
                        </div>
                    </div>

                    <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                        <button @click="editJadwalModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                        <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Perbarui Jadwal</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
    </template>

    <template x-teleport="body">
    <div x-show="editBarangModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="editBarangModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Edit Penggunaan Barang</h3>
                <button @click="editBarangModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <template x-if="selectedBarang">
                <form :action="'{{ url('/barangs') }}/' + selectedBarang.id_bahan" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="tab" value="barang">
                    <input type="hidden" name="redirect_context" value="pelatihan">
                    <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="sm:col-span-2">
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nama Barang / Peralatan <span class="text-rose-600">*</span></label>
                                <input type="text" name="nama_barang" :value="selectedBarang.nama_bahan_baku" required placeholder="Contoh: Switch Hub 24 Port Gigabit"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kategori <span class="text-rose-600">*</span></label>
                                <select name="kategori" x-model="selectedBarang.kategori" required class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    <option value="alat">Alat Utama</option>
                                    <option value="bahan_habis_pakai">Bahan Habis Pakai</option>
                                    <option value="atk">ATK &amp; Modul</option>
                                    <option value="sarana">Sarana / Prasarana</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Jumlah <span class="text-rose-600">*</span></label>
                                <input type="number" name="jumlah" :value="selectedBarang.jumlah_pakai" min="1" required
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Satuan <span class="text-rose-600">*</span></label>
                                <input type="text" name="satuan" :value="selectedBarang.satuan" required placeholder="Contoh: Unit / Pcs / Rim"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Status Ketersediaan</label>
                                <select name="status" x-model="selectedBarang.status" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    <option value="diajukan">Diajukan</option>
                                    <option value="disetujui">Disetujui</option>
                                    <option value="tersedia">Tersedia di Lab</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tautkan ke Unit Kompetensi (Opsional)</label>
                            <select name="id_kurikulum" x-model="selectedBarang.id_kurikulum" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Umum / Tanpa Unit Kompetensi --</option>
                                @foreach($pelatihan->kurikulums as $kuri)
                                    <option value="{{ $kuri->id_kurikulum }}">
                                        {{ $kuri->unitKompetensi?->kode_unit ?? $kuri->kode_materi }} - {{ $kuri->nama_materi }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Spesifikasi Teknis</label>
                            <textarea name="spesifikasi" x-model="selectedBarang.spesifikasi" rows="2" placeholder="Merk, tipe, kapasitas, atau standar minimum..."
                                class="simpel-form-textarea w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 resize-y focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition"></textarea>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Keterangan Penggunaan</label>
                            <input type="text" name="keterangan" x-model="selectedBarang.keterangan" placeholder="Contoh: Untuk lab 01 atau pembagian peserta"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                        <button @click="editBarangModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                        <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Perbarui Logistik</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
    </template>

    <template x-teleport="body">
    <div x-show="addSiswaModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="addSiswaModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-md w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Daftarkan Siswa / Peserta Baru</h3>
                <button @click="addSiswaModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('siswas.store', $pelatihan) }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" name="tab" value="siswa">
                <input type="hidden" name="manage_siswa" value="1">
                <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">No. Induk <span class="text-rose-600">*</span></label>
                            <input type="text" name="nomor_induk" value="{{ old('nomor_induk', 'SIS-'.date('Y').'-'.rand(100, 999)) }}" required
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 font-mono uppercase tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nama Lengkap Siswa <span class="text-rose-600">*</span></label>
                            <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Contoh: Ahmad Fauzi"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="Contoh: siswa@mail.com"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">No. HP / WhatsApp</label>
                            <input type="text" name="telepon" value="{{ old('telepon') }}" placeholder="Contoh: 081234567890"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Asal Sekolah / Instansi</label>
                        <input type="text" name="instansi_asal" value="{{ old('instansi_asal') }}" placeholder="Contoh: SMK N 1 / Pencari Kerja Mandiri"
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>
                </div>

                <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button @click="addSiswaModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                    <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Daftarkan Siswa</button>
                </div>
            </form>
        </div>
    </div>
    </template>

    <template x-teleport="body">
    <div x-show="editSiswaModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="editSiswaModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-md w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Edit Data Siswa</h3>
                <button @click="editSiswaModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <template x-if="selectedSiswa">
                <form :action="'{{ url('/siswas') }}/' + selectedSiswa.id_siswa" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="tab" value="siswa">
                    <input type="hidden" name="manage_siswa" value="1">
                    <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">No. Induk <span class="text-rose-600">*</span></label>
                                <input type="text" name="nomor_induk" :value="selectedSiswa.nomor_induk" required
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 font-mono uppercase tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nama Lengkap Siswa <span class="text-rose-600">*</span></label>
                                <input type="text" name="nama" :value="selectedSiswa.nama" required
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Email</label>
                                <input type="email" name="email" :value="selectedSiswa.email || ''"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">No. HP / WhatsApp</label>
                                <input type="text" name="telepon" :value="selectedSiswa.telepon || ''"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Asal Sekolah / Instansi</label>
                            <input type="text" name="instansi_asal" :value="selectedSiswa.instansi_asal || ''"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                        <button @click="editSiswaModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                        <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Perbarui Siswa</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
    </template>
    @endif
