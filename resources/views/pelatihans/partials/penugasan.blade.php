    <div x-show="tab === 'overview'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold tracking-tight text-slate-900">Identitas Pelatihan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Informasi dasar dan rujukan SKKNI pelatihan.</p>
                </div>
            </div>

            <div class="p-6 space-y-5">
                <p class="text-xs sm:text-[13px] text-slate-700 leading-relaxed">
                    {{ $pelatihan->deskripsi ?? 'Tidak ada uraian deskripsi tambahan untuk program pelatihan ini.' }}
                </p>

                <dl class="pt-4 border-t border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="rounded-xl bg-slate-50/80 border border-slate-200/80 p-3.5">
                        <dt class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">ID Pelatihan</dt>
                        <dd class="font-mono font-semibold text-slate-900 mt-1 tabular-nums">#{{ $pelatihan->id_pelatihan }}</dd>
                    </div>

                    <div class="rounded-xl bg-slate-50/80 border border-slate-200/80 p-3.5">
                        <dt class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Kejuruan</dt>
                        <dd class="font-semibold text-slate-900 mt-1">{{ $pelatihan->kejuruan->nama_kejuruan ?? '-' }}</dd>
                    </div>

                    <div class="rounded-xl bg-slate-50/80 border border-slate-200/80 p-3.5">
                        <dt class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Periode Pelaksanaan</dt>
                        <dd class="font-semibold text-slate-900 mt-1 tabular-nums">
                            {{ $pelatihan->tanggal_mulai?->format('d M Y') ?? '-' }} &ndash; {{ $pelatihan->tanggal_selesai?->format('d M Y') ?? '-' }}
                        </dd>
                    </div>

                    <div class="rounded-xl bg-slate-50/80 border border-slate-200/80 p-3.5">
                        <dt class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Dibuat Oleh</dt>
                        <dd class="font-semibold text-slate-900 mt-1">{{ $pelatihan->creator->nama_lengkap ?? '-' }}</dd>
                    </div>

                    <div class="sm:col-span-2 rounded-xl bg-slate-50/80 border border-slate-200/80 p-3.5">
                        <dt class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Standar Kompetensi (SKKNI)</dt>
                        <dd class="mt-1">
                            @if($pelatihan->skkni)
                                <a href="{{ route('skknis.show', $pelatihan->skkni) }}" class="font-semibold text-sky-700 hover:text-sky-800 hover:underline transition-colors">
                                    {{ $pelatihan->skkni->nomor_skkni }} &ndash; {{ $pelatihan->skkni->tentang }}
                                </a>
                            @else
                                <span class="text-slate-500 italic">Belum ditautkan ke SKKNI</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
                <h2 class="text-sm font-semibold tracking-tight text-slate-900">Tim Pelatihan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Struktur pejabat, penanggung jawab, dan instruktur.</p>
            </div>

            <div class="p-6 divide-y divide-slate-200/80 text-xs">
                <div class="pb-3.5">
                    <span class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold block">Ketua Kejuruan</span>
                    <span class="font-semibold text-slate-900 block mt-1">{{ $pelatihan->creator->nama_lengkap ?? '-' }}</span>
                </div>

                <div class="py-3.5 grid grid-cols-2 gap-3">
                    <div>
                        <span class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold block">Kepala UPT</span>
                        <span class="font-semibold text-slate-900 block mt-1">{{ $pelatihan->kepalaUpt->nama_lengkap ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold block">Kepala KASI</span>
                        <span class="font-semibold text-slate-900 block mt-1">{{ $pelatihan->kasiPs->nama_lengkap ?? '-' }}</span>
                    </div>
                </div>

                <div class="py-3.5 space-y-3">
                    <div>
                        <span class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold block">Penanggung Jawab</span>
                        <span class="font-semibold block mt-1 {{ $pelatihan->penanggungJawab ? 'text-slate-900' : 'text-amber-700 italic' }}">
                            {{ $pelatihan->penanggungJawab->nama_lengkap ?? 'Belum Ditunjuk' }}
                        </span>
                    </div>

                    @if($canManagePJ)
                        <form action="{{ route('pelatihans.assign-pj', $pelatihan) }}" method="POST" class="space-y-3 pt-1">
                            @csrf
                            <input type="hidden" name="tab" value="overview">
                            <select name="penanggung_jawab_id" required class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Pilih Penanggung Jawab --</option>
                                @foreach($pjUsers as $pjUser)
                                    <option value="{{ $pjUser->id_user }}" {{ $pelatihan->id_penanggung_jawab == $pjUser->id_user ? 'selected' : '' }}>
                                        {{ $pjUser->nama_lengkap }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="simpel-btn-primary w-full h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">
                                Tetapkan Penanggung Jawab
                            </button>
                        </form>
                    @endif
                </div>

                <div class="pt-3.5">
                    <span class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold block mb-2.5">Tim Pengajar</span>
                    <div class="space-y-2">
                        @forelse($instrukturList as $instruktur)
                            <div class="flex items-center justify-between gap-3 px-3.5 py-2 rounded-lg bg-slate-50/80 border border-slate-200/90">
                                <span class="text-[11px] font-semibold text-slate-500">Instruktur {{ $loop->iteration }}</span>
                                <span class="font-semibold text-slate-900 truncate">{{ $instruktur->nama_lengkap }}</span>
                            </div>
                        @empty
                            <span class="text-slate-500 italic">Belum ada instruktur</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-12 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
                <h2 class="text-sm font-semibold tracking-tight text-slate-900">Penugasan Sub Role</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Daftar penugasan mode kerja pengguna pada pelatihan ini.
                </p>
            </div>

            <div class="p-6 space-y-5">
                @if($penugasans->isNotEmpty())
                    <div class="border border-slate-200/90 rounded-xl overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-700">
                            <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                                <tr>
                                    <th class="py-3 px-4">Pengguna</th>
                                    <th class="py-3 px-4">Sub Role</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4">Ditunjuk Oleh</th>
                                    @if($canManagePenugasan)
                                        <th class="py-3 px-4 text-right">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/80 bg-white">
                                @foreach($penugasans as $penugasan)
                                    <tr class="hover:bg-sky-50/40 transition-colors">
                                        <td class="py-3 px-4 font-semibold text-slate-900">{{ $penugasan->user->nama_lengkap ?? '-' }}</td>
                                        <td class="py-3 px-4 text-slate-700 font-medium">{{ $penugasan->label() }}</td>
                                        <td class="py-3 px-4">
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium uppercase tracking-wide ring-1 ring-inset {{ $penugasan->status === 'aktif' ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-700 ring-slate-600/20' }}">
                                                {{ $penugasan->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-slate-600">{{ $penugasan->penunjuk->nama_lengkap ?? '-' }}</td>
                                        @if($canManagePenugasan)
                                            <td class="py-3 px-4 text-right">
                                                <form action="{{ route('penugasans.toggle-status', $penugasan) }}" method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="tab" value="overview">
                                                    <button type="submit" class="h-8 px-3 rounded-lg border text-[11px] font-semibold active:scale-[0.98] transition-all duration-150 {{ $penugasan->status === 'aktif' ? 'bg-white text-rose-700 border-slate-200/90 hover:bg-rose-50 hover:border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' }}">
                                                        {{ $penugasan->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                        Belum ada penugasan sub role pada pelatihan ini.
                    </div>
                @endif

                @if($canManagePenugasan)
                    <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/90">
                        <form action="{{ route('penugasans.store', $pelatihan) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                            @csrf
                            <input type="hidden" name="tab" value="overview">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Pengguna <span class="text-rose-600">*</span></label>
                                <select name="user_id" required class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    <option value="">-- Pilih Pengguna --</option>
                                    @foreach($pjUsers as $pjUser)
                                        <option value="{{ $pjUser->id_user }}" {{ old('user_id') == $pjUser->id_user ? 'selected' : '' }}>
                                            {{ $pjUser->nama_lengkap }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Sub Role <span class="text-rose-600">*</span></label>
                                <select name="sub_role" required class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    @foreach(config('access.assignments') as $key => $assignment)
                                        @if($canManagePJ || $key === 'tim')
                                            <option value="{{ $key }}" {{ old('sub_role', 'tim') === $key ? 'selected' : '' }}>{{ $assignment['label'] }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="simpel-btn-primary h-[42px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg inline-flex items-center justify-center gap-1.5 shadow-xs transition-all duration-150">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                                <span>Tambah Penugasan</span>
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
