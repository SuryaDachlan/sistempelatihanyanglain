@extends('layouts.app')

@section('title', 'Daftar Kejuruan')

@section('content')
<div x-data="{ addModal: false, editModal: false, selectedKejuruan: null }" class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Daftar Kejuruan</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Klik kartu kejuruan untuk melihat daftar program pelatihan di dalamnya.
            </p>
        </div>

        @if(auth()->user()->isSuperAdmin())
            <button @click="addModal = true" type="button" class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg transition-all duration-150 inline-flex items-center gap-2 shadow-xs shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Tambah Kejuruan Baru</span>
            </button>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <form method="GET" action="{{ route('kejuruans.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <div class="flex-1">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau kode kejuruan..."
                        class="w-full h-10 px-3.5 text-xs text-slate-900 placeholder:text-slate-400 bg-white border border-slate-300 rounded-lg focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                </div>
                <div class="flex items-center gap-2.5">
                    <button type="submit" class="h-10 px-4 bg-white border border-slate-300 hover:bg-slate-50 active:scale-[0.98] text-slate-700 font-semibold text-xs rounded-lg shadow-2xs transition-all duration-150">
                        Cari
                    </button>
                    @if(request('search'))
                        <a href="{{ route('kejuruans.index') }}" class="h-10 px-3 inline-flex items-center text-xs font-medium text-slate-500 hover:text-slate-900 transition-colors">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($kejuruans as $k)
                <a href="{{ route('kejuruans.pelatihans.index', $k) }}"
                    class="group bg-white rounded-xl border border-slate-200/90 hover:border-sky-300 hover:shadow-sm shadow-xs transition-all duration-150 p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-semibold bg-slate-100 text-slate-900 ring-1 ring-inset ring-slate-200 tabular-nums">
                                {{ $k->kode_kejuruan }}
                            </span>

                            @if(auth()->user()->isSuperAdmin())
                                <div class="flex items-center gap-1.5" @click.stop>
                                    <button @click.prevent="selectedKejuruan = {{ \Illuminate\Support\Js::from($k) }}; editModal = true" type="button" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] transition-all duration-150" title="Edit Kejuruan">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                    </button>
                                    <form action="{{ route('kejuruans.destroy', $k) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini??')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200/90 bg-white text-slate-600 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 active:scale-[0.98] transition-all duration-150" title="Hapus Kejuruan">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>

                        <h2 class="text-base font-semibold tracking-tight text-slate-900 mb-3 group-hover:text-[#3192D3] transition-colors">
                            {{ $k->nama_kejuruan }}
                        </h2>

                        <div class="p-3 rounded-lg bg-slate-50/80 border border-slate-200/80 text-xs">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 mb-1">Kepala Kejuruan</div>
                            @if($k->ketua)
                                <div class="font-semibold text-slate-900">{{ $k->ketua->nama_lengkap }}</div>
                            @else
                                <span class="text-slate-500 italic">Belum ditunjuk</span>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-[#3192D3] group-hover:text-[#267CB8] transition-colors">
                        <span>Lihat Pelatihan</span>
                        <span>&rarr;</span>
                    </div>
                </a>
            @empty
                <div class="col-span-full rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-10 text-center text-slate-500 text-xs">
                    Belum ada data kejuruan yang terdaftar.
                </div>
            @endforelse
        </div>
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
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Tambah Kejuruan Baru</h3>
                <button @click="addModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('kejuruans.store') }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kode Kejuruan <span class="text-rose-600">*</span></label>
                            <input type="text" name="kode_kejuruan" required placeholder="Contoh: TIK-01"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 font-mono font-semibold uppercase focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nama Kejuruan <span class="text-rose-600">*</span></label>
                            <input type="text" name="nama_kejuruan" required placeholder="Contoh: Teknologi Informasi dan Komunikasi"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tunjuk Ketua Kejuruan</label>
                        <select name="ketua_id" class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            <option value="">-- Pilih User Sebagai Ketua --</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id_user }}">{{ $user->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Deskripsi &amp; Ruang Lingkup</label>
                        <textarea name="deskripsi" rows="3" placeholder="Jelaskan ruang lingkup bidang keahlian kejuruan..."
                            class="simpel-form-textarea w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 resize-y focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition"></textarea>
                    </div>
                </div>

                <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button @click="addModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                    <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Simpan Kejuruan</button>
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
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Edit Data Kejuruan</h3>
                <button @click="editModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <template x-if="selectedKejuruan">
                <form :action="'{{ url('/kejuruans') }}/' + selectedKejuruan.id_kejuruan" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')
                    <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kode Kejuruan <span class="text-rose-600">*</span></label>
                                <input type="text" name="kode_kejuruan" :value="selectedKejuruan.kode_kejuruan" required placeholder="Contoh: TIK-01"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 font-mono font-semibold uppercase focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nama Kejuruan <span class="text-rose-600">*</span></label>
                                <input type="text" name="nama_kejuruan" :value="selectedKejuruan.nama_kejuruan" required placeholder="Contoh: Teknologi Informasi dan Komunikasi"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tunjuk Ketua Kejuruan</label>
                            <select name="ketua_id" x-model="selectedKejuruan.id_ketua_kejuruan" class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Pilih User Sebagai Ketua --</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id_user }}">{{ $user->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Deskripsi &amp; Ruang Lingkup</label>
                            <textarea name="deskripsi" x-model="selectedKejuruan.deskripsi" rows="3" placeholder="Jelaskan ruang lingkup bidang keahlian kejuruan..."
                                class="simpel-form-textarea w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 resize-y focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition"></textarea>
                        </div>
                    </div>

                    <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                        <button @click="editModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                        <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Perbarui Kejuruan</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
    </template>
    @endif

</div>
@endsection
