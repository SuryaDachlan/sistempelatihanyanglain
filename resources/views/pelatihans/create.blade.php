@extends('layouts.app')

@section('title', 'Buat Pelatihan Baru')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <div class="flex items-center gap-2 text-xs text-slate-500">
        <a href="{{ route('pelatihans.index') }}" class="hover:text-slate-900 font-medium transition-colors">Pelatihan</a>
        <span class="text-slate-300">/</span>
        <span class="font-semibold text-slate-900">Buat Program Baru</span>
    </div>

    <div>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Buat Program Pelatihan Baru</h1>
        <p class="text-xs sm:text-sm text-slate-600 mt-1">
            Tentukan identitas pelatihan, periode pelaksanaan, dan tunjuk Penanggung Jawab tim pelaksana.
        </p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <h2 class="text-sm font-semibold tracking-tight text-slate-900">Identitas &amp; Jadwal Pelatihan</h2>
        </div>

        <form action="{{ route('pelatihans.store') }}" method="POST">
            @csrf

            <div class="p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Bidang Kejuruan <span class="text-rose-600">*</span></label>
                        <select name="kejuruan_id" required class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            <option value="">-- Pilih Kejuruan --</option>
                            @foreach($kejuruans as $k)
                                <option value="{{ $k->id_kejuruan }}" {{ old('kejuruan_id', request('kejuruan_id')) == $k->id_kejuruan ? 'selected' : '' }}>
                                    {{ $k->nama_kejuruan }} ({{ $k->kode_kejuruan }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kode Pelatihan <span class="text-rose-600">*</span></label>
                        <input type="text" name="kode_pelatihan" value="{{ old('kode_pelatihan', 'PLT-' . date('Y') . '-00' . (rand(10, 99))) }}" required placeholder="Contoh: PLT-2026-001"
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 font-mono uppercase tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>
                </div>

                <div>
                    <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nama Lengkap Program Pelatihan <span class="text-rose-600">*</span></label>
                    <input type="text" name="nama_pelatihan" value="{{ old('nama_pelatihan') }}" required
                        class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition"
                        placeholder="Contoh: Pelatihan Fullstack Web Developer Berbasis Laravel">
                </div>

                @can('tunjuk-pj')
                    <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/90">
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1">Tunjuk Penanggung Jawab Pelatihan</label>
                        <p class="text-[11px] text-slate-500 mb-2.5">
                            Ketua Kejuruan menunjuk satu pengguna yang bertanggung jawab mengelola dan mengawal jalannya pelatihan.
                        </p>
                        <select name="penanggung_jawab_id" class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            <option value="">-- Tunjuk Penanggung Jawab (Atau Tetapkan Nanti) --</option>
                            @foreach($pjUsers as $pjUser)
                                <option value="{{ $pjUser->id_user }}" {{ old('penanggung_jawab_id') == $pjUser->id_user ? 'selected' : '' }}>
                                    {{ $pjUser->nama_lengkap }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endcan

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tanggal Mulai <span class="text-rose-600">*</span></label>
                        <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', date('Y-m-d')) }}" required
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Tanggal Selesai <span class="text-rose-600">*</span></label>
                        <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', date('Y-m-d', strtotime('+30 days'))) }}" required
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Status Awal</label>
                        <select name="status" class="simpel-form-control w-full h-[42px] px-3.5 bg-white border border-slate-300 rounded-lg text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            <option value="draft" {{ old('status') == 'draft' ? 'selected' : '' }}>Draf Persiapan</option>
                            <option value="berjalan" {{ old('status') == 'berjalan' ? 'selected' : '' }}>Langsung Berjalan</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Uraian &amp; Sasaran Pelatihan</label>
                    <textarea name="deskripsi" rows="3"
                        class="simpel-form-textarea w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 resize-y focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition"
                        placeholder="Jelaskan tujuan pelatihan, kriteria peserta, dan target capaian kompetensi...">{{ old('deskripsi') }}</textarea>
                </div>
            </div>

            <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5">
                <a href="{{ route('pelatihans.index') }}" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 inline-flex items-center transition-all duration-150">
                    Batal
                </a>
                <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs inline-flex items-center transition-all duration-150">
                    Buat Pelatihan &amp; Buka Workspace
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
