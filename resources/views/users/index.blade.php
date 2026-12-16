@extends('layouts.app')

@section('title', 'Manajemen User & Hak Akses')

@section('content')
<div x-data="{ addModal: {{ $editUser ? 'false' : ($errors->any() ? 'true' : 'false') }}, editModal: {{ $editUser ? 'true' : 'false' }}, selectedUser: {{ $editUserData ? \Illuminate\Support\Js::from($editUserData) : 'null' }}, newNamaLengkap: {{ \Illuminate\Support\Js::from(old('nama_lengkap', '')) }} }" class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 uppercase tracking-wide inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-shield-halved text-[10px]"></i>
                    <span>Khusus Super Admin</span>
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Manajemen Pengguna &amp; Penugasan Role</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Username mengikuti Nama Lengkap. Tabel hanya menampilkan akun aktif; gunakan filter Nonaktif untuk mengaktifkan kembali.
            </p>
        </div>

        <button @click="addModal = true" type="button" class="h-[38px] px-4 bg-[#3192D3] hover:bg-[#267CB8] active:scale-[0.98] text-white font-semibold text-xs rounded-lg shadow-xs transition-all duration-150 inline-flex items-center gap-2 shrink-0">
            <i class="fa-solid fa-user-plus text-xs"></i>
            <span>Tambah User Baru</span>
        </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <form method="GET" action="{{ route('users.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau username..."
                        class="w-full h-10 px-3.5 text-xs text-slate-900 placeholder:text-slate-400 bg-white border border-slate-300 rounded-lg focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                </div>

                <div>
                    <select name="role" class="w-full h-10 px-3.5 text-xs text-slate-900 bg-white border border-slate-300 rounded-lg focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        <option value="">-- Semua Role Utama --</option>
                        @foreach($roleUtamaOptions as $roleUtama)
                            <option value="{{ $roleUtama }}" {{ request('role') === $roleUtama ? 'selected' : '' }}>
                                {{ $roleUtama === 'Manajemen' ? 'Manajemen (View Only)' : $roleUtama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <select name="status" class="w-full h-10 px-3.5 text-xs text-slate-900 bg-white border border-slate-300 rounded-lg focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        <option value="Aktif" {{ request('status', 'Aktif') === 'Aktif' ? 'selected' : '' }}>Akun Aktif</option>
                        <option value="Nonaktif" {{ request('status') === 'Nonaktif' ? 'selected' : '' }}>Akun Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 sm:justify-end">
                    <button type="submit" class="h-10 px-4 bg-white hover:bg-slate-50 active:scale-[0.98] border border-slate-300 text-slate-700 font-semibold text-xs rounded-lg shadow-2xs transition-all duration-150">
                        Filter Data
                    </button>
                    @if(request()->hasAny(['search', 'role', 'status', 'kejuruan_id']))
                        <a href="{{ route('users.index') }}" class="h-10 px-3 inline-flex items-center text-xs font-medium text-slate-500 hover:text-slate-900 transition-colors">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-100/90 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200/90">
                    <tr>
                        <th class="py-3.5 px-5">Nama &amp; Akun</th>
                        <th class="py-3.5 px-5">Role Utama</th>
                        <th class="py-3.5 px-5">Kejuruan</th>
                        <th class="py-3.5 px-5">Status</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/80 bg-white">
                    @forelse($users as $u)
                        <tr class="hover:bg-sky-50/40 transition-colors">
                            <td class="py-3.5 px-5">
                                <div class="font-bold text-slate-900 text-sm">{{ $u->nama_lengkap }}</div>
                                <div class="text-slate-500 text-[11px] mt-0.5">Username: <span class="font-medium text-slate-700">{{ $u->username }}</span> &bull; Password: &bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</div>
                            </td>
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium uppercase tracking-wide ring-1 ring-inset
                                    @if($u->isSuperAdmin()) bg-indigo-50 text-indigo-700 ring-indigo-600/20
                                    @elseif($u->isManajemen()) bg-amber-50 text-amber-700 ring-amber-600/20
                                    @else bg-sky-50 text-sky-700 ring-sky-600/20 @endif">
                                    {{ $u->role_utama }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5 font-medium text-slate-700">
                                {{ $u->kejuruan->nama_kejuruan ?? '-' }}
                            </td>
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                @if($u->status_aktif)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        <span>Nonaktif</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button @click="selectedUser = {{ \Illuminate\Support\Js::from($u) }}; editModal = true" type="button" class="h-8 px-2.5 text-slate-700 bg-white border border-slate-200/90 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 active:scale-[0.98] rounded-lg text-[11px] font-semibold transition-all duration-150 inline-flex items-center gap-1.5" title="Edit User">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                        <span>Edit</span>
                                    </button>

                                    @if($u->id_user !== auth()->id())
                                        <form action="{{ route('users.toggle-status', $u) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin mengubah status akun ini?')">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="w-8 h-8 rounded-lg border text-[11px] font-semibold active:scale-[0.98] transition-all duration-150 inline-flex items-center justify-center
                                                {{ $u->status_aktif ? 'text-slate-600 bg-white border-slate-200/90 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200' : 'text-emerald-700 bg-emerald-50 border-emerald-200 hover:bg-emerald-100' }}"
                                                title="{{ $u->status_aktif ? 'Nonaktifkan User' : 'Aktifkan User' }}">
                                                <i class="fa-solid {{ $u->status_aktif ? 'fa-user-slash' : 'fa-user-check' }} text-[11px]"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6">
                                <div class="max-w-sm mx-auto rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center text-slate-500 text-xs">
                                    Tidak ada user ditemukan.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="px-6 py-3.5 border-t border-slate-200/80 bg-slate-50/40">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <template x-teleport="body">
    <div x-show="addModal" x-cloak class="simpel-modal-backdrop fixed inset-0 z-50 overflow-y-auto bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div @click.away="addModal = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            class="simpel-modal-panel bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200/90 shadow-xl">
            <div class="simpel-modal-header px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-4 shrink-0">
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Tambah Akun Pengguna Baru</h3>
                <button @click="addModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('users.store') }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-600">*</span></label>
                        <input type="text" name="nama_lengkap" x-model="newNamaLengkap" required placeholder="Contoh: Budi Santoso"
                            class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        @error('nama_lengkap')
                            <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Username (untuk login)</label>
                            <div class="h-[42px] px-3.5 border border-slate-200 rounded-lg bg-slate-50 text-[13px] font-semibold text-slate-900 flex items-center truncate" x-text="newNamaLengkap || 'Mengikuti Nama Lengkap'"></div>
                            <p class="text-[11px] text-slate-500 mt-1">Username sama persis dengan Nama Lengkap; boleh memakai spasi.</p>
                        </div>
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kata Sandi <span class="text-rose-600">*</span></label>
                            <input type="password" name="password" required placeholder="Minimal 6 karakter"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Role Utama <span class="text-rose-600">*</span></label>
                        <select name="role" required class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            @foreach($roleUtamaOptions as $roleUtama)
                                <option value="{{ $roleUtama }}" {{ old('role') === $roleUtama ? 'selected' : '' }}>
                                    {{ $roleUtama === 'Manajemen' ? 'Manajemen (View Only)' : $roleUtama }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1">
                            Sub role tidak dipilih di sini; sub role mengikuti penugasan yang diberikan.
                        </p>
                    </div>

                    <div>
                        <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kejuruan (Opsional)</label>
                        <select name="kejuruan_id" class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            <option value="">-- Tanpa Kejuruan --</option>
                            @foreach($kejuruans as $k)
                                <option value="{{ $k->id_kejuruan }}" {{ (string) old('kejuruan_id') === (string) $k->id_kejuruan ? 'selected' : '' }}>{{ $k->nama_kejuruan }}</option>
                            @endforeach
                        </select>
                    </div>

                    <p class="text-[11px] text-slate-500">
                        Password hanya dapat diatur/diubah oleh Super Admin. Tidak ada fitur lupa password.
                    </p>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" name="is_active" value="1" id="is_active_add" {{ old('_token') ? (old('is_active') ? 'checked' : '') : 'checked' }} class="w-4 h-4 rounded border-slate-300 text-[#3192D3] focus:ring-sky-500">
                        <label for="is_active_add" class="text-[13px] text-slate-700 font-medium">Akun langsung aktif</label>
                    </div>
                </div>

                <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button @click="addModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                    <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Simpan User</button>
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
                <h3 class="simpel-modal-title text-base font-semibold tracking-tight text-slate-900">Edit Akun Pengguna</h3>
                <button @click="editModal = false" type="button" class="simpel-modal-close w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup modal">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <template x-if="selectedUser">
                <form :action="'{{ url('/users') }}/' + selectedUser.id_user" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="edit_user_id" :value="selectedUser.id_user">
                    <div class="simpel-modal-body p-6 space-y-4 overflow-y-auto flex-1">
                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-600">*</span></label>
                            <input type="text" name="nama_lengkap" x-model="selectedUser.nama_lengkap" required placeholder="Contoh: Budi Santoso"
                                class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            @error('nama_lengkap')
                                <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Username (untuk login)</label>
                                <div class="h-[42px] px-3.5 border border-slate-200 rounded-lg bg-slate-50 text-[13px] font-semibold text-slate-900 flex items-center truncate" x-text="selectedUser.nama_lengkap"></div>
                                <p class="text-[11px] text-slate-500 mt-1">Username sama persis dengan Nama Lengkap.</p>
                            </div>
                            <div>
                                <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Ganti Password (Opsional)</label>
                                <input type="password" name="password" placeholder="Kosongkan jika tetap"
                                    class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Role Utama <span class="text-rose-600">*</span></label>
                            <select name="role" x-model="selectedUser.role_utama" required class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                @foreach($roleUtamaOptions as $roleUtama)
                                    <option value="{{ $roleUtama }}">
                                        {{ $roleUtama === 'Manajemen' ? 'Manajemen (View Only)' : $roleUtama }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-slate-500 mt-1">
                                Hanya ada tiga role utama. Sub role tidak mengubah role utama.
                            </p>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Sub Role</label>
                            <div class="h-[42px] px-3.5 border border-slate-200 rounded-lg bg-slate-50 text-[13px] font-semibold text-slate-900 flex items-center truncate"
                                x-text="selectedUser.sub_role_label || 'Tidak ada sub role'"></div>
                            <p class="text-[11px] text-slate-500 mt-1">
                                Sub role ditentukan dari penugasan yang diberikan dan tidak diubah di sini.
                            </p>
                        </div>

                        <div>
                            <label class="simpel-form-label block text-[13px] font-semibold text-slate-700 mb-1.5">Kejuruan</label>
                            <select name="kejuruan_id" x-model="selectedUser.kejuruan_id" class="simpel-form-control w-full h-[42px] px-3.5 border border-slate-300 rounded-lg bg-white text-[13px] text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                                <option value="">-- Tanpa Kejuruan --</option>
                                @foreach($kejuruans as $k)
                                    <option value="{{ $k->id_kejuruan }}">{{ $k->nama_kejuruan }}</option>
                                @endforeach
                            </select>
                        </div>

                        <p class="text-[11px] text-slate-500">
                            Password hanya dapat diubah oleh Super Admin. Tidak ada fitur lupa password.
                        </p>

                        <div class="flex items-center gap-2 pt-1">
                            <input type="checkbox" name="is_active" value="1" :checked="selectedUser.status_aktif" id="is_active_edit" class="w-4 h-4 rounded border-slate-300 text-[#3192D3] focus:ring-sky-500">
                            <label for="is_active_edit" class="text-[13px] text-slate-700 font-medium">Status Akun Aktif</label>
                        </div>
                    </div>

                    <div class="simpel-modal-footer bg-slate-50/80 border-t border-slate-200 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                        <button @click="editModal = false" type="button" class="simpel-btn-cancel h-[38px] px-4 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:scale-[0.98] text-xs font-semibold text-slate-700 transition-all duration-150">Batal</button>
                        <button type="submit" class="simpel-btn-primary h-[38px] px-4 bg-[#3192D3] hover:bg-[#257AB5] active:scale-[0.98] text-white text-xs font-semibold rounded-lg shadow-xs transition-all duration-150">Perbarui Data</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
    </template>

</div>
@endsection
