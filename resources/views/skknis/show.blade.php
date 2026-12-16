@extends('layouts.app')

@section('title', 'Detail SKKNI - ' . $skkni->tentang)

@section('content')
<div x-data="{ addUnitModal: {{ $errors->hasAny(['kode_unit', 'judul_unit', 'template']) ? 'true' : 'false' }}, editUnitModal: false, selectedUnit: null }" class="space-y-6">

    <div class="flex items-center gap-2 text-xs text-slate-500">
        <a href="{{ route('skknis.index') }}" class="hover:text-slate-900 font-medium transition-colors">SKKNI</a>
        <span class="text-slate-300">/</span>
        <span class="font-semibold text-slate-900">{{ $skkni->nomor_skkni }}</span>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="font-mono font-semibold text-xs text-sky-700 bg-sky-50 ring-1 ring-inset ring-sky-600/20 px-2.5 py-0.5 rounded-md tabular-nums">{{ $skkni->nomor_skkni }}</span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium uppercase tracking-wide ring-1 ring-inset
                    @if($skkni->status === 'berlaku') bg-emerald-50 text-emerald-700 ring-emerald-600/20
                    @elseif($skkni->status === 'tidak berlaku') bg-rose-50 text-rose-700 ring-rose-600/20
                    @else bg-slate-100 text-slate-600 ring-slate-600/20 @endif">
                    {{ $skkni->status }}
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">{{ $skkni->tentang }}</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 tabular-nums">
                Tahun Penetapan {{ $skkni->tahun }} &bull; {{ $skkni->unitKompetensis->count() }} Unit Kompetensi
            </p>
        </div>

        @if(auth()->user()->isSuperAdmin())
            <button @click="addUnitModal = true" type="button" class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-1.5 shadow-xs shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Tambah Unit Kompetensi</span>
            </button>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <h2 class="text-sm font-semibold tracking-tight text-slate-900">
                Daftar Unit Kompetensi (<span class="tabular-nums">{{ $skkni->unitKompetensis->count() }}</span>)
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Unit standar kompetensi kerja yang menjadi acuan kurikulum &amp; silabus pelatihan.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                    <tr>
                        <th class="py-3.5 px-5 w-16">Nomor</th>
                        <th class="py-3.5 px-5">Kode Unit</th>
                        <th class="py-3.5 px-5">Judul Unit</th>
                        @if(auth()->user()->isSuperAdmin())
                            <th class="py-3.5 px-5 text-right w-28">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/80 bg-white">
                    @forelse($skkni->unitKompetensis as $uk)
                        <tr @click="window.location.href = '{{ route('skknis.units.show', $uk) }}'"
                            class="hover:bg-sky-50/40 transition-colors cursor-pointer">
                            <td class="py-3.5 px-5 font-semibold text-slate-500 tabular-nums">
                                {{ $loop->iteration }}
                            </td>
                            <td class="py-3.5 px-5 font-mono font-semibold text-sky-700 whitespace-nowrap">
                                {{ $uk->kode_unit }}
                            </td>
                            <td class="py-3.5 px-5 font-semibold text-slate-900">
                                {{ $uk->nama_uk }}
                            </td>
                            @if(auth()->user()->isSuperAdmin())
                                <td class="py-3.5 px-5 text-right" @click.stop>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button @click="selectedUnit = {{ \Illuminate\Support\Js::from($uk) }}; editUnitModal = true" type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] transition-all duration-150" title="Edit Unit">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                        </button>
                                        <form action="{{ route('skknis.units.destroy', $uk) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini??')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 active:scale-[0.98] transition-all duration-150" title="Hapus Unit">
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isSuperAdmin() ? 4 : 3 }}" class="p-6">
                                <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                    Belum ada unit kompetensi dalam SKKNI ini.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if(auth()->user()->isSuperAdmin())
    <template x-teleport="body">
    <div x-show="addUnitModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="addUnitModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Tambah Unit Kompetensi</h3>
                <button @click="addUnitModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('skknis.units.store', $skkni) }}" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                    @if($errors->any())
                        <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-lg px-3 py-2 text-xs">
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kode Unit</label>
                        <input type="text" name="kode_unit" value="{{ old('kode_unit') }}" placeholder="Contoh: J.620100.001.01"
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 font-mono focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Judul Unit Kompetensi</label>
                        <input type="text" name="judul_unit" value="{{ old('judul_unit') }}" placeholder="Contoh: Mengembangkan Antarmuka Pengguna Web"
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>

                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/80 p-4 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-[13px] font-semibold text-slate-700">Upload Template Elemen &amp; KUK (opsional)</label>
                            <a href="{{ route('skknis.units.template') }}" class="text-[11px] font-semibold text-[#3192D3] hover:underline inline-flex items-center gap-1">
                                <span>Template .xlsx</span>
                            </a>
                        </div>
                        <input type="file" name="template" accept=".xlsx,.csv,.txt"
                            class="block w-full text-[11px] text-slate-600 border border-slate-300 bg-white rounded-lg p-2 cursor-pointer">
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Format <strong>.xlsx</strong> atau <strong>.csv</strong>. Jika template memuat <em>Kode Unit</em> / <em>Judul Unit</em>, nilai itu yang dipakai.
                            Tanpa template, unit dibuat kosong dan tabel elemen dapat diisi kemudian.
                        </p>
                    </div>
                </div>

                <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button @click="addUnitModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                    <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Simpan Unit</button>
                </div>
            </form>
        </div>
    </div>
    </template>

    <template x-teleport="body">
    <div x-show="editUnitModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="editUnitModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Edit Unit Kompetensi</h3>
                <button @click="editUnitModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <template x-if="selectedUnit">
                <form :action="'{{ url('/unit-kompetensis') }}/' + selectedUnit.id_uk" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')
                    <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kode Unit <span class="text-rose-600">*</span></label>
                                <input type="text" name="kode_unit" :value="selectedUnit.kode_unit" required placeholder="Contoh: J.620100.001.01"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 font-mono focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Judul Unit Kompetensi <span class="text-rose-600">*</span></label>
                                <input type="text" name="judul_unit" :value="selectedUnit.nama_uk" required placeholder="Contoh: Mengembangkan Antarmuka Pengguna Web"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                        </div>
                    </div>

                    <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                        <button @click="editUnitModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                        <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Perbarui Unit</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
    </template>
    @endif

</div>
@endsection
