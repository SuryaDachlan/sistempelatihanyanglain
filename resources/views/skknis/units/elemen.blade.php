@extends('layouts.app')

@section('title', 'Edit Elemen Kompetensi - ' . $unitKompetensi->nama_uk)

@section('content')
<div class="space-y-6"
    x-data='{
        rows: @json($elemen, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT),
        addElemen() {
            this.rows.push({
                nama_elemen: "",
                urutan: this.rows.length + 1,
                kriteria: [{ deskripsi: "", urutan: 1 }]
            });
        },
        removeElemen(index) {
            this.rows.splice(index, 1);
        },
        addKriteria(index) {
            const elemen = this.rows[index];
            elemen.kriteria.push({ deskripsi: "", urutan: elemen.kriteria.length + 1 });
        },
        removeKriteria(elemenIndex, kriteriaIndex) {
            this.rows[elemenIndex].kriteria.splice(kriteriaIndex, 1);
        }
    }'>

    <div class="flex items-center flex-wrap gap-2 text-xs text-slate-500">
        <a href="{{ route('skknis.index') }}" class="hover:text-slate-900 font-medium transition-colors">SKKNI</a>
        <span class="text-slate-300">/</span>
        @if($unitKompetensi->skkni)
            <a href="{{ route('skknis.show', $unitKompetensi->skkni) }}" class="hover:text-slate-900 font-semibold transition-colors">{{ $unitKompetensi->skkni->nomor_skkni }}</a>
            <span class="text-slate-300">/</span>
        @endif
        <a href="{{ route('skknis.units.show', $unitKompetensi) }}" class="hover:text-slate-900 font-semibold transition-colors">{{ $unitKompetensi->kode_unit }}</a>
        <span class="text-slate-300">/</span>
        <span class="font-semibold text-slate-900">Edit Elemen</span>
    </div>

    <div>
        <span class="inline-block font-mono font-semibold text-xs text-sky-700 bg-sky-50 ring-1 ring-inset ring-sky-600/20 px-2.5 py-0.5 rounded-md mb-1.5">{{ $unitKompetensi->kode_unit }}</span>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">{{ $unitKompetensi->nama_uk }}</h1>
        <p class="text-xs sm:text-sm text-slate-600 mt-1">Ubah nomor/uraian, tambah atau hapus elemen dan kriteria, lalu simpan.</p>
    </div>

    <form action="{{ route('skknis.units.elemen.update', $unitKompetensi) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-sm font-semibold tracking-tight text-slate-900">Tabel Elemen Kompetensi &amp; Kriteria Unjuk Kerja</h2>
                <button type="button" @click="addElemen()"
                    class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white font-semibold text-xs rounded-lg shadow-xs inline-flex items-center gap-1.5 shrink-0 transition-all duration-150">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Tambah Elemen</span>
                </button>
            </div>

            <div class="p-6 space-y-4">
                <template x-if="rows.length === 0">
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-10 text-center text-xs text-slate-500">
                        Belum ada elemen. Klik <strong>Tambah Elemen</strong> untuk mulai mengisi tabel.
                    </div>
                </template>

                <div class="space-y-4">
                    <template x-for="(elemen, elemenIndex) in rows" :key="elemenIndex">
                        <div class="rounded-xl border border-slate-200/90 bg-slate-50/70 p-5 space-y-4">
                            <div class="grid grid-cols-12 gap-3 items-end">
                                <div class="col-span-3 sm:col-span-2">
                                    <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nomor</label>
                                    <input type="number" min="0" x-model="elemen.urutan" :name="`elemen[${elemenIndex}][urutan]`" placeholder="1"
                                        class="simpel-form-control w-full h-[42px] px-3.5 text-[13px] text-slate-900 bg-white border border-slate-300 rounded-lg tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                </div>
                                <div class="col-span-7 sm:col-span-8">
                                    <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Elemen Kompetensi</label>
                                    <input type="text" x-model="elemen.nama_elemen" :name="`elemen[${elemenIndex}][nama_elemen]`"
                                        placeholder="Contoh: Mengidentifikasi kebutuhan antarmuka pengguna"
                                        class="simpel-form-control w-full h-[42px] px-3.5 text-[13px] text-slate-900 placeholder:text-slate-400 bg-white border border-slate-300 rounded-lg font-semibold focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                </div>
                                <div class="col-span-2 text-right">
                                    <button type="button" @click="removeElemen(elemenIndex)" title="Hapus Elemen"
                                        class="h-[42px] w-[42px] inline-flex items-center justify-center border border-slate-200/90 bg-white text-slate-600 hover:text-rose-700 hover:bg-rose-50 hover:border-rose-200 active:scale-[0.98] rounded-lg transition-all duration-150">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div class="sm:ml-6 pl-3 sm:pl-4 border-l-2 border-slate-200 space-y-2.5">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kriteria Unjuk Kerja</p>

                                <template x-for="(kriteria, kriteriaIndex) in elemen.kriteria" :key="kriteriaIndex">
                                    <div class="grid grid-cols-12 gap-2 items-center">
                                        <div class="col-span-3 sm:col-span-2">
                                            <input type="number" min="0" x-model="kriteria.urutan" :name="`elemen[${elemenIndex}][kriteria][${kriteriaIndex}][urutan]`" placeholder="1"
                                                class="simpel-form-control w-full h-[42px] px-3.5 text-[13px] text-slate-900 bg-white border border-slate-300 rounded-lg tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                        </div>
                                        <div class="col-span-7 sm:col-span-9">
                                            <input type="text" x-model="kriteria.deskripsi" :name="`elemen[${elemenIndex}][kriteria][${kriteriaIndex}][deskripsi]`"
                                                placeholder="Contoh: Komponen tata letak ditentukan sesuai spesifikasi desain"
                                                class="simpel-form-control w-full h-[42px] px-3.5 text-[13px] text-slate-900 placeholder:text-slate-400 bg-white border border-slate-300 rounded-lg focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                        </div>
                                        <div class="col-span-2 sm:col-span-1 text-right">
                                            <button type="button" @click="removeKriteria(elemenIndex, kriteriaIndex)" title="Hapus Kriteria"
                                                class="h-[42px] w-[42px] inline-flex items-center justify-center border border-slate-200/90 bg-white text-slate-600 hover:text-rose-700 hover:bg-rose-50 hover:border-rose-200 active:scale-[0.98] rounded-lg transition-all duration-150">
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <button type="button" @click="addKriteria(elemenIndex)"
                                    class="text-xs font-semibold text-[#3192D3] hover:text-[#257AB5] inline-flex items-center gap-1 pt-1 transition-colors">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                                    <span>Tambah Kriteria</span>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5">
                <a href="{{ route('skknis.units.show', $unitKompetensi) }}"
                    class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 hover:bg-slate-50 active:scale-[0.98] text-slate-700 font-semibold text-xs rounded-lg inline-flex items-center transition-all duration-150">
                    Batal
                </a>
                <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white font-semibold text-xs rounded-lg shadow-xs inline-flex items-center gap-2 transition-all duration-150">
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </div>
    </form>

</div>
@endsection
