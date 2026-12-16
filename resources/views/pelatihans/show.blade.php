@extends('layouts.app')

@section('title', 'Detail Pelatihan - ' . $pelatihan->nama_pelatihan)

@section('content')
@php
    $user = auth()->user();
    $canManagePJ = $user->can('tunjuk-pj', $pelatihan);
    $canEditIdentitas = $user->can('edit-identitas-pelatihan', $pelatihan);
    $canManageTimModule = $user->can('kelola-kurikulum', $pelatihan);
    $canManageJadwal = $user->can('kelola-jadwal', $pelatihan);
    $canManageBarang = $user->can('kelola-barang', $pelatihan);
    $canGrade = $user->can('grade-siswa', $pelatihan) && ($canGradePelatihan ?? $pelatihan->canGradeBy($user));
    // Instruktur 1 dapat mendaftarkan/mengelola siswa pada pelatihan yang
    // diajarinya; PJ/Tim tetap bisa melalui ability kelola-siswa.
    $canManageSiswa = $user->can('kelola-siswa', $pelatihan) || $canGrade;
    $canManagePenugasan = $user->can('kelola-penugasan', $pelatihan);
    $showEditIdentitasModal = $errors->hasAny(['kejuruan_id', 'nama_pelatihan', 'penanggung_jawab_id', 'kepala_upt_id', 'kepala_kasi_id']);
    $openManageSiswa = $errors->hasAny(['nomor_induk', 'nama', 'email', 'telepon', 'instansi_asal', 'kurikulum_id', 'status_kompetensi', 'catatan'])
        || old('manage_siswa') === '1'
        || session('manage_siswa') === true;
    $instructorNameMap = $instructors->mapWithKeys(fn ($inst): array => [(int) $inst->id_user => $inst->nama_lengkap]);
    $unitCatalogPayload = $unitKompetensis->map(fn ($uk): array => [
        'id_uk' => (int) $uk->id_uk,
        'kode_unit' => (string) ($uk->kode_unit ?? '-'),
        'nama_uk' => (string) $uk->nama_uk,
    ])->values();
@endphp

<div x-data="{
    tab: {{ \Illuminate\Support\Js::from($activeTab) }},
    init() {
        this.$watch('tab', (value) => {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', value);
            window.history.replaceState({}, '', url.toString());
        });
    },
    editIdentitasModal: {{ $showEditIdentitasModal ? 'true' : 'false' }},
    editKurikulumInfoModal: false,
    addKurikulumModal: false,
    editKurikulumModal: false,
    selectedKurikulum: null,
    unitCatalog: {{ \Illuminate\Support\Js::from($unitCatalogPayload) }},
    instructorNameMap: {{ \Illuminate\Support\Js::from($instructorNameMap) }},
    addKurikulumForm: {
        kelompok: {{ \Illuminate\Support\Js::from(old('kelompok', 'unit_kompetensi')) }},
        unit_kompetensi_id: {{ \Illuminate\Support\Js::from((string) old('unit_kompetensi_id', '')) }},
        kode_materi: {{ \Illuminate\Support\Js::from(old('kode_materi', '')) }},
        nama_materi: {{ \Illuminate\Support\Js::from(old('nama_materi', '')) }},
        id_instruktur: {{ \Illuminate\Support\Js::from((string) old('id_instruktur', '')) }},
        id_instruktur_2: {{ \Illuminate\Support\Js::from((string) old('id_instruktur_2', '')) }},
        nama_instruktur: {{ \Illuminate\Support\Js::from(old('nama_instruktur', '')) }},
        nama_instruktur_2: {{ \Illuminate\Support\Js::from(old('nama_instruktur_2', '')) }},
        teori_jam: {{ (int) old('teori_jam', 0) }},
        praktek_jam: {{ (int) old('praktek_jam', 0) }},
        total_jam: {{ (int) old('total_jam', 0) }},
        pokok_bahasan: {{ \Illuminate\Support\Js::from(old('pokok_bahasan', '')) }}
    },
    resetAddKurikulumForm() {
        this.addKurikulumForm = {
            kelompok: 'unit_kompetensi',
            unit_kompetensi_id: '',
            kode_materi: '',
            nama_materi: '',
            id_instruktur: '',
            id_instruktur_2: '',
            nama_instruktur: '',
            nama_instruktur_2: '',
            teori_jam: 0,
            praktek_jam: 0,
            total_jam: 0,
            pokok_bahasan: ''
        };
    },
    applyAddUnitSelection(unitId) {
        const found = this.unitCatalog.find((u) => String(u.id_uk) === String(unitId));
        if (found) {
            this.addKurikulumForm.kode_materi = found.kode_unit;
            this.addKurikulumForm.nama_materi = found.nama_uk;
        }
    },
    applyEditUnitSelection(unitId) {
        if (!this.selectedKurikulum) return;
        const found = this.unitCatalog.find((u) => String(u.id_uk) === String(unitId));
        if (found) {
            this.selectedKurikulum.kode_materi = found.kode_unit;
            this.selectedKurikulum.nama_materi = found.nama_uk;
        }
    },
    syncInstructorName(target, userId, field = 'nama_instruktur') {
        if (!target) return;
        const mapped = this.instructorNameMap?.[Number(userId)];
        if (mapped) {
            target[field] = mapped;
        } else if (!userId) {
            target[field] = '';
        }
    },
    kurikulumInstructorPayload() {
        return (this.kurikulumPayload || []).map((k) => ({
            id: Number(k.id_kurikulum),
            id_instruktur: k.id_instruktur ? Number(k.id_instruktur) : '',
            id_instruktur_2: k.id_instruktur_2 ? Number(k.id_instruktur_2) : '',
            nama_instruktur: k.nama_instruktur || '',
            nama_instruktur_2: k.nama_instruktur_2 || '',
        }));
    },
    findKurikulumMeta(id) {
        return this.kurikulumInstructorPayload().find((k) => Number(k.id) === Number(id)) || null;
    },
    applyJadwalInstructorFromKurikulum(target, kurikulumId) {
        if (!target) return;
        const meta = this.findKurikulumMeta(kurikulumId);
        if (!meta) return;
        // Prefer primary instructor from kurikulum setup
        if (meta.id_instruktur) {
            target.id_instruktur = String(meta.id_instruktur);
        }
    },
    computedTotalJp(teori, praktek, fallbackTotal = 0) {
        const sum = (Number(teori) || 0) + (Number(praktek) || 0);
        return sum > 0 ? sum : (Number(fallbackTotal) || 0);
    },
    addJadwalModal: false,
    editJadwalModal: false,
    selectedJadwal: null,
    addBarangModal: false,
    editBarangModal: false,
    selectedBarang: null,
    addSiswaModal: false,
    editSiswaModal: false,
    selectedSiswa: null,
    manageSiswaMode: {{ $openManageSiswa ? 'true' : 'false' }},
    activeKukUnitId: {{ \Illuminate\Support\Js::from($activeKukUnitId ?? null) }},
    jadwalSlots: {{ \Illuminate\Support\Js::from($jadwalSlots) }},
    kurikulumPayload: {{ \Illuminate\Support\Js::from($pelatihan->kurikulums->map(fn ($k) => [
        'id_kurikulum' => $k->id_kurikulum,
        'id_instruktur' => $k->id_instruktur,
        'id_instruktur_2' => $k->id_instruktur_2,
        'nama_instruktur' => $k->nama_instruktur,
        'nama_instruktur_2' => $k->nama_instruktur_2,
    ])->values()) }},
    addJadwalForm: {
        kurikulum_id: {{ \Illuminate\Support\Js::from((string) old('kurikulum_id', '')) }},
        instruktur_id: {{ \Illuminate\Support\Js::from((string) old('instruktur_id', '')) }},
        jp_mulai: {{ (int) old('jp_mulai', 1) }},
        jp_selesai: {{ (int) old('jp_selesai', 4) }}
    },
    slotPreview(jpMulai, jpSelesai) {
        const start = Number(jpMulai);
        const end = Number(jpSelesai);
        const startSlot = this.jadwalSlots?.slots?.[start];
        const endSlot = this.jadwalSlots?.slots?.[end];
        if (!startSlot || !endSlot || start > end) {
            return {
                valid: false,
                waktu: 'Rentang slot tidak valid',
                jumlahJp: 0,
                durasiMenit: 0,
                includesIsoma: false
            };
        }
        const jumlahJp = (end - start) + 1;
        const minutesPerJp = Number(this.jadwalSlots?.minutes_per_jp ?? 45);
        const afterJp = Number(this.jadwalSlots?.isoma?.after_jp ?? 5);
        return {
            valid: true,
            waktu: `${startSlot.mulai} - ${endSlot.selesai} WIB`,
            jumlahJp: jumlahJp,
            durasiMenit: jumlahJp * minutesPerJp,
            includesIsoma: start <= afterJp && end > afterJp
        };
    }
}" class="space-y-6">

    <div class="bg-white border border-slate-200/90 shadow-xs rounded-xl overflow-hidden">
        <div class="p-6 space-y-4">
            <div class="flex items-center flex-wrap gap-2 text-xs text-slate-500">
                <a href="{{ route('kejuruans.index') }}" class="hover:text-slate-900 font-medium transition-colors">Kejuruan</a>
                <span class="text-slate-300">/</span>
                @if($pelatihan->kejuruan)
                    <a href="{{ route('kejuruans.pelatihans.index', $pelatihan->kejuruan) }}" class="hover:text-slate-900 font-medium transition-colors">{{ $pelatihan->kejuruan->nama_kejuruan }}</a>
                    <span class="text-slate-300">/</span>
                @endif
                <span class="font-semibold text-slate-900">{{ $pelatihan->nama_pelatihan }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                        {{ $pelatihan->nama_pelatihan }}
                    </h1>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                        <span class="font-mono font-semibold text-slate-900 bg-slate-100 ring-1 ring-inset ring-slate-200 px-2.5 py-0.5 rounded-md tabular-nums">{{ $pelatihan->kode_pelatihan }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium uppercase tracking-wide ring-1 ring-inset
                            @if($pelatihan->status === 'berjalan') bg-emerald-50 text-emerald-700 ring-emerald-600/20
                            @elseif($pelatihan->status === 'selesai') bg-sky-50 text-sky-700 ring-sky-600/20
                            @else bg-slate-100 text-slate-700 ring-slate-600/20 @endif">
                            {{ $pelatihan->status }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 tabular-nums text-slate-600 font-medium">
                            <span class="text-slate-300">|</span>
                            <span>{{ $pelatihan->tanggal_mulai?->format('d M Y') ?? '-' }} &ndash; {{ $pelatihan->tanggal_selesai?->format('d M Y') ?? '-' }}</span>
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium pt-0.5">
                        <span class="px-2.5 py-0.5 rounded-md ring-1 ring-inset {{ $canManagePJ ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-50 text-slate-600 ring-slate-200' }}">
                            Tunjuk PJ: {{ $canManagePJ ? 'Bisa' : 'Kunci' }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-md ring-1 ring-inset {{ $canManageTimModule ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-50 text-slate-600 ring-slate-200' }}">
                            Kurikulum & Logistik: {{ $canManageTimModule ? 'Bisa' : 'Kunci' }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-md ring-1 ring-inset {{ $canGrade ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-50 text-slate-600 ring-slate-200' }}">
                            Penilaian Siswa: {{ $canGrade ? 'Bisa' : 'Kunci' }}
                        </span>
                    </div>
                </div>

                @if($canEditIdentitas)
                    <button id="edit-identitas-button" @click="editIdentitasModal = true" type="button" class="h-[38px] px-4 rounded-lg bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-xs transition-all duration-150 shrink-0 self-start sm:self-center">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                        <span>Edit Identitas</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="border-t border-slate-200/80 bg-slate-50/60 overflow-x-auto">
            <div class="min-w-full w-max border-b border-slate-200/90 px-3 sm:px-5">
                <nav class="flex items-center gap-1 whitespace-nowrap -mb-px" aria-label="Navigasi modul pelatihan">
                    <button @click="tab = 'overview'" type="button" :aria-selected="tab === 'overview'" class="px-3.5 py-3 text-xs border-b-2 transition-colors duration-150 active:scale-[0.98] shrink-0 inline-flex items-center gap-2 rounded-t-lg"
                        :class="tab === 'overview' ? 'border-sky-600 text-sky-700 font-semibold bg-white shadow-2xs' : 'border-transparent font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'">
                        <span>Ringkasan &amp; PJ</span>
                    </button>

                    <button @click="tab = 'kurikulum'" type="button" :aria-selected="tab === 'kurikulum'" class="px-3.5 py-3 text-xs border-b-2 transition-colors duration-150 active:scale-[0.98] shrink-0 inline-flex items-center gap-2 rounded-t-lg tabular-nums"
                        :class="tab === 'kurikulum' ? 'border-sky-600 text-sky-700 font-semibold bg-white shadow-2xs' : 'border-transparent font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'">
                        <span>Kurikulum &amp; Silabus</span>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-medium" :class="tab === 'kurikulum' ? 'bg-sky-100 text-sky-700' : 'bg-slate-200/80 text-slate-600'">{{ $pelatihan->kurikulums->count() }}</span>
                    </button>

                    <button @click="tab = 'jadwal'" type="button" :aria-selected="tab === 'jadwal'" class="px-3.5 py-3 text-xs border-b-2 transition-colors duration-150 active:scale-[0.98] shrink-0 inline-flex items-center gap-2 rounded-t-lg tabular-nums"
                        :class="tab === 'jadwal' ? 'border-sky-600 text-sky-700 font-semibold bg-white shadow-2xs' : 'border-transparent font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'">
                        <span>Jadwal Pelajaran</span>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-medium" :class="tab === 'jadwal' ? 'bg-sky-100 text-sky-700' : 'bg-slate-200/80 text-slate-600'">{{ $pelatihan->jadwals->count() }}</span>
                    </button>

                    <button @click="tab = 'laporan'" type="button" :aria-selected="tab === 'laporan'" class="px-3.5 py-3 text-xs border-b-2 transition-colors duration-150 active:scale-[0.98] shrink-0 inline-flex items-center gap-2 rounded-t-lg tabular-nums"
                        :class="tab === 'laporan' ? 'border-sky-600 text-sky-700 font-semibold bg-white shadow-2xs' : 'border-transparent font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'">
                        <span>Laporan Mengajar</span>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-medium" :class="tab === 'laporan' ? 'bg-sky-100 text-sky-700' : 'bg-slate-200/80 text-slate-600'">{{ $laporanSummary['total_hari'] }} Hari</span>
                    </button>

                    <button @click="tab = 'siswa'" type="button" :aria-selected="tab === 'siswa'" class="px-3.5 py-3 text-xs border-b-2 transition-colors duration-150 active:scale-[0.98] shrink-0 inline-flex items-center gap-2 rounded-t-lg tabular-nums"
                        :class="tab === 'siswa' ? 'border-sky-600 text-sky-700 font-semibold bg-white shadow-2xs' : 'border-transparent font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'">
                        <span>Siswa &amp; Penilaian</span>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-medium" :class="tab === 'siswa' ? 'bg-sky-100 text-sky-700' : 'bg-slate-200/80 text-slate-600'">{{ $pelatihan->siswas->count() }}</span>
                    </button>

                    <button @click="tab = 'barang'" type="button" :aria-selected="tab === 'barang'" class="px-3.5 py-3 text-xs border-b-2 transition-colors duration-150 active:scale-[0.98] shrink-0 inline-flex items-center gap-2 rounded-t-lg tabular-nums"
                        :class="tab === 'barang' ? 'border-sky-600 text-sky-700 font-semibold bg-white shadow-2xs' : 'border-transparent font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'">
                        <span>Logistik &amp; Barang</span>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-medium" :class="tab === 'barang' ? 'bg-sky-100 text-sky-700' : 'bg-slate-200/80 text-slate-600'">{{ $pelatihan->barangs->count() }}</span>
                    </button>
                </nav>
            </div>
        </div>
    </div>

    @include('pelatihans.partials.penugasan')

    @include('pelatihans.partials.kurikulum')

    @include('pelatihans.partials.jadwal')

    @include('pelatihans.partials.laporan_mengajar')

    @include('pelatihans.partials.barang')

    @include('pelatihans.partials.siswa')

    @include('pelatihans.partials.modals')

</div>
@endsection
