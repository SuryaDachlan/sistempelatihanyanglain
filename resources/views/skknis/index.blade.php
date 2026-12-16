@extends('layouts.app')

@section('title', 'Katalog SKKNI & Unit Kompetensi')

@section('content')
@php($showAddModal = $errors->hasAny(['nomor_skkni', 'judul', 'tahun', 'kejuruan_id', 'deskripsi']))
<div x-data="{ addModal: {{ $showAddModal ? 'true' : 'false' }}, editModal: false, selectedSkkni: null }" class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Standar Kompetensi Kerja Nasional Indonesia (SKKNI)</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Kumpulan rujukan kurikulum dan unit kompetensi nasional untuk setiap program kejuruan pelatihan.
            </p>
        </div>

        @if(auth()->user()->isSuperAdmin())
            <button @click="addModal = true" type="button" class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-2 shadow-xs shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Tambah SKKNI</span>
            </button>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <form method="GET" action="{{ route('skknis.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul SKKNI atau nomor penetapan..."
                        class="w-full h-10 px-3.5 text-xs text-slate-900 placeholder:text-slate-400 bg-white border border-slate-300 rounded-lg focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                </div>

                <div>
                    <select name="kejuruan_id" class="w-full h-10 px-3.5 text-xs text-slate-900 bg-white border border-slate-300 rounded-lg focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        <option value="">-- Semua Kejuruan --</option>
                        @foreach($kejuruans as $k)
                            <option value="{{ $k->id_kejuruan }}" {{ request('kejuruan_id') == $k->id_kejuruan ? 'selected' : '' }}>{{ $k->nama_kejuruan }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2.5 sm:justify-end">
                    <button type="submit" class="h-10 px-4 bg-white border border-slate-300 hover:bg-slate-50 active:scale-[0.98] text-slate-700 font-semibold text-xs rounded-lg shadow-2xs transition-all duration-150">
                        Filter
                    </button>
                    @if(request()->hasAny(['search', 'kejuruan_id', 'status']))
                        <a href="{{ route('skknis.index') }}" class="h-10 px-3 inline-flex items-center text-xs font-medium text-slate-500 hover:text-slate-900 transition-colors">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                    <tr>
                        <th class="py-3.5 px-5">Nomor</th>
                        <th class="py-3.5 px-5">Tahun</th>
                        <th class="py-3.5 px-5">Tentang</th>
                        <th class="py-3.5 px-5">Status</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/80 bg-white">
                    @forelse($skknis as $s)
                        <tr class="hover:bg-sky-50/40 transition-colors">
                            <td class="py-3.5 px-5 font-mono font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                {{ $s->nomor_skkni }}
                            </td>
                            <td class="py-3.5 px-5 font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                {{ $s->tahun }}
                            </td>
                            <td class="py-3.5 px-5 font-medium text-slate-900">
                                {{ $s->tentang }}
                            </td>
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium uppercase tracking-wide ring-1 ring-inset
                                    @if($s->status === 'berlaku') bg-emerald-50 text-emerald-700 ring-emerald-600/20
                                    @elseif($s->status === 'tidak berlaku') bg-rose-50 text-rose-700 ring-rose-600/20
                                    @else bg-slate-100 text-slate-600 ring-slate-600/20 @endif">
                                    {{ $s->status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('skknis.show', $s) }}" class="h-8 px-3 rounded-lg bg-white border border-slate-200/90 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] text-slate-700 text-[11px] font-semibold transition-all duration-150 inline-flex items-center gap-1.5">
                                        <span>Detail Unit</span>
                                    </a>
                                    @if(auth()->user()->isSuperAdmin())
                                        <button type="button"
                                            @click="selectedSkkni = {{ Illuminate\Support\Js::from([
                                                "id_skkni" => $s->id_skkni,
                                                "kejuruan_id" => $s->id_kejuruan,
                                                "nomor_skkni" => $s->nomor_skkni,
                                                "judul" => $s->tentang,
                                                "tahun" => $s->tahun,
                                                "status" => $s->status,
                                                "deskripsi" => $s->deskripsi,
                                            ]) }}; editModal = true"
                                            class="h-8 px-3 rounded-lg bg-white border border-slate-200/90 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] text-slate-700 text-[11px] font-semibold transition-all duration-150 inline-flex items-center gap-1.5"
                                            title="Edit SKKNI">
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                            <span>Edit</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6">
                                <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                    Belum ada SKKNI yang terdaftar.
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

    @if(auth()->user()->isSuperAdmin())
    <template x-teleport="body">
    <div x-show="addModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="addModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Tambah SKKNI</h3>
                <button @click="addModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('skknis.store') }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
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

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nomor Penetapan SKKNI <span class="text-rose-600">*</span></label>
                            <input type="text" name="nomor_skkni" value="{{ old('nomor_skkni') }}" required placeholder="Contoh: KEP.123/MEN/V/2024"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 font-mono focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tahun <span class="text-rose-600">*</span></label>
                            <input type="number" name="tahun" value="{{ old('tahun', date('Y')) }}" required placeholder="Contoh: {{ date('Y') }}"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tentang / Judul SKKNI <span class="text-rose-600">*</span></label>
                        <input type="text" name="judul" value="{{ old('judul') }}" required placeholder="Contoh: Pengoperasian Komputer dan Jaringan Dasar"
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Bidang Kejuruan <span class="text-rose-600">*</span></label>
                        <select name="kejuruan_id" required class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            <option value="">-- Pilih Kejuruan --</option>
                            @foreach($kejuruans as $k)
                                <option value="{{ $k->id_kejuruan }}" {{ old('kejuruan_id') == $k->id_kejuruan ? 'selected' : '' }}>{{ $k->nama_kejuruan }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Deskripsi</label>
                        <textarea name="deskripsi" rows="3" placeholder="Uraian singkat ruang lingkup standar kompetensi..."
                            class="simpel-form-textarea w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 resize-y focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">{{ old('deskripsi') }}</textarea>
                    </div>
                </div>

                <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button @click="addModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                    <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Simpan SKKNI</button>
                </div>
            </form>
        </div>
    </div>
    </template>

    <template x-teleport="body">
    <div x-show="editModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="editModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Edit SKKNI</h3>
                <button @click="editModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <template x-if="selectedSkkni">
                <form :action="'{{ url('/skknis') }}/' + selectedSkkni.id_skkni" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')

                    <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="sm:col-span-2">
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nomor Penetapan SKKNI <span class="text-rose-600">*</span></label>
                                <input type="text" name="nomor_skkni" x-model="selectedSkkni.nomor_skkni" required placeholder="Contoh: KEP.123/MEN/V/2024"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 font-mono focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tahun <span class="text-rose-600">*</span></label>
                                <input type="number" name="tahun" x-model="selectedSkkni.tahun" required
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tentang / Judul SKKNI <span class="text-rose-600">*</span></label>
                            <input type="text" name="judul" x-model="selectedSkkni.judul" required placeholder="Contoh: Pengoperasian Komputer dan Jaringan Dasar"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Bidang Kejuruan <span class="text-rose-600">*</span></label>
                                <select name="kejuruan_id" x-model="selectedSkkni.kejuruan_id" required class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    @foreach($kejuruans as $k)
                                        <option value="{{ $k->id_kejuruan }}">{{ $k->nama_kejuruan }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Status <span class="text-rose-600">*</span></label>
                                <select name="status" x-model="selectedSkkni.status" required class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 font-semibold focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                    <option value="draft">Draf</option>
                                    <option value="berlaku">Berlaku</option>
                                    <option value="tidak berlaku">Tidak Berlaku</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Deskripsi</label>
                            <textarea name="deskripsi" x-model="selectedSkkni.deskripsi" rows="3" placeholder="Uraian singkat ruang lingkup standar kompetensi..."
                                class="simpel-form-textarea w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 resize-y focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition"></textarea>
                        </div>
                    </div>

                    <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                        <button @click="editModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                        <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Simpan Perubahan</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
    </template>
    @endif

</div>
@endsection
