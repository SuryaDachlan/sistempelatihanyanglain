<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistem Manajemen Pelatihan') - SIMPEL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                    },
                    boxShadow: {
                        '2xs': '0 1px 2px 0 rgba(15, 23, 42, 0.04)',
                        'xs': '0 1px 2px 0 rgba(15, 23, 42, 0.06), 0 1px 3px 0 rgba(15, 23, 42, 0.04)',
                    },
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        [x-cloak] { display: none !important; }

        html, body, button, input, select, textarea, table {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
        }

        .tabular-nums, table td, table th, code {
            font-variant-numeric: tabular-nums;
        }

        .sidebar-topo {
            background: linear-gradient(180deg, #3192D3 0%, #267CB8 100%);
        }

        .simpel-modal-backdrop {
            overscroll-behavior: contain;
        }

        .simpel-modal-panel {
            overscroll-behavior: contain;
        }

        .simpel-btn-primary:active,
        .simpel-btn-cancel:active,
        .simpel-btn-danger:active {
            transform: scale(0.98);
        }

        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 9999px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94A3B8;
        }
    </style>
</head>
<body x-data="{
        mobileMenuOpen: false,
        desktopSidebarOpen: localStorage.getItem('simpel_sidebar_open') !== 'false',
        toggleSidebar() {
            if (window.innerWidth >= 1024) {
                this.desktopSidebarOpen = !this.desktopSidebarOpen;
                localStorage.setItem('simpel_sidebar_open', this.desktopSidebarOpen);
            } else {
                this.mobileMenuOpen = !this.mobileMenuOpen;
            }
        }
    }" class="bg-slate-100/75 font-sans text-slate-900 antialiased min-h-screen flex flex-col">

    @php
        $currentUser = auth()->user();
        $isBuatPelatihanMenuActive = request()->routeIs('pelatihans.create');
        $isKelolaPelatihanMenuActive = request()->routeIs('pelatihans.*') && ! $isBuatPelatihanMenuActive;
        $hasSwitchMode = ($availableAssignments ?? collect())->isNotEmpty();
    @endphp

    <header class="bg-white/95 backdrop-blur-md border-b border-slate-200/90 shadow-2xs sticky top-0 z-40">
        <div class="px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <button @click="toggleSidebar()" type="button" class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200/90 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900 hover:border-slate-300 active:scale-[0.98] transition-all duration-150" aria-label="Buka atau tutup navigasi">
                    <i class="fa-solid fa-bars text-sm"></i>
                </button>

                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                    <div class="w-9 h-9 rounded-lg bg-[#3192D3] group-hover:bg-[#267CB8] flex items-center justify-center text-white shadow-xs shrink-0 transition-colors duration-150">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                            <path d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5"/>
                        </svg>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-base font-bold tracking-tight text-slate-900 leading-none">SIMPEL</span>
                        <span class="hidden sm:inline text-[11px] text-slate-500 font-medium mt-1 leading-none">Sistem Manajemen Pelatihan</span>
                    </div>
                </a>
            </div>

            <div class="flex items-center gap-3 sm:gap-4">
                @if($hasSwitchMode)
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" type="button" class="h-9 flex items-center gap-2.5 px-3 rounded-lg border border-slate-200/90 bg-slate-50/80 text-slate-900 hover:bg-slate-100 hover:border-slate-300 active:scale-[0.98] transition-all duration-150">
                            <i class="fa-solid fa-shuffle text-[11px] text-slate-500"></i>
                            <span class="hidden sm:inline text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Mode</span>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold {{ ($activeAssignment ?? null) ? 'bg-[#3192D3] text-white shadow-2xs' : 'bg-white ring-1 ring-inset ring-slate-200 text-slate-800' }}">
                                {{ $activeModeLabel ?? $currentUser->role_label }}
                            </span>
                            <i class="fa-solid fa-chevron-down text-[9px] text-slate-500 transition-transform duration-150" :class="open ? 'rotate-180' : ''"></i>
                        </button>

                        <div x-show="open" @click.away="open = false"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            x-cloak class="absolute right-0 mt-2 w-72 bg-white rounded-xl shadow-lg border border-slate-200/90 py-1.5 z-50 origin-top-right">
                            <div class="px-3.5 py-2 border-b border-slate-100">
                                <p class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider">Pilih Mode Kerja</p>
                            </div>
                            <form action="{{ route('mode.normal') }}" method="POST" class="px-1.5 pt-1.5">
                                @csrf
                                <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-xs hover:bg-slate-50 flex items-center gap-2.5 transition-colors duration-150 {{ ! ($activeAssignment ?? null) ? 'text-sky-700 font-semibold bg-sky-50/80 ring-1 ring-inset ring-sky-500/20' : 'text-slate-800 font-medium' }}">
                                    <i class="fa-solid fa-user {{ ! ($activeAssignment ?? null) ? 'text-sky-600' : 'text-slate-400' }} w-4 text-center"></i>
                                    <span>Normal ({{ $currentUser->role_label }})</span>
                                </button>
                            </form>
                            <div class="px-1.5 pb-1.5 pt-1 space-y-1">
                                @foreach($availableAssignments as $assignment)
                                    @php($isCurrentAssignment = ($activeAssignment ?? null) && $activeAssignment->id === $assignment->id)
                                    <form action="{{ route('mode.activate') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="assignment_id" value="{{ $assignment->id }}">
                                        <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-xs hover:bg-slate-50 flex items-start gap-2.5 transition-colors duration-150 {{ $isCurrentAssignment ? 'text-sky-700 font-semibold bg-sky-50/80 ring-1 ring-inset ring-sky-500/20' : 'text-slate-800 font-medium' }}">
                                            <i class="fa-solid fa-id-badge text-[#3192D3] w-4 text-center mt-0.5"></i>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate">{{ $assignment->label() }}</span>
                                                <span class="block text-[11px] text-slate-500 font-normal truncate mt-0.5">{{ $assignment->contextLabel() }}</span>
                                            </span>
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="hidden sm:block h-6 w-px bg-slate-200/90"></div>
                @endif

                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" type="button" class="flex items-center gap-3 py-1.5 px-2.5 rounded-xl hover:bg-slate-50 active:scale-[0.99] transition-all duration-150 border border-transparent hover:border-slate-200/90">
                        <div class="text-right hidden sm:block">
                            <p class="text-xs font-semibold text-slate-900 leading-tight">{{ $currentUser->nama_lengkap }}</p>
                            <p class="text-[11px] text-slate-500 font-medium leading-tight mt-0.5">{{ $currentUser->role_label }}</p>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-sky-50 ring-1 ring-inset ring-sky-600/20 text-sky-700 font-bold flex items-center justify-center text-xs shrink-0">
                            {{ strtoupper(substr($currentUser->nama_lengkap, 0, 1)) }}
                        </div>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-500 hidden sm:inline transition-transform duration-150" :class="open ? 'rotate-180' : ''"></i>
                    </button>

                    <div x-show="open" @click.away="open = false"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-95"
                        x-cloak class="absolute right-0 mt-2 w-64 bg-white rounded-xl shadow-lg border border-slate-200/90 py-1.5 z-50 origin-top-right">
                        <div class="px-4 py-3 border-b border-slate-100">
                            <p class="text-xs font-semibold text-slate-900 truncate">{{ $currentUser->nama_lengkap }}</p>
                            <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $currentUser->username }}</p>
                            <span class="mt-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wide ring-1 ring-inset
                                @if($currentUser->isSuperAdmin()) bg-indigo-50 text-indigo-700 ring-indigo-600/20
                                @elseif($currentUser->isManajemen()) bg-amber-50 text-amber-700 ring-amber-600/20
                                @else bg-sky-50 text-sky-700 ring-sky-600/20 @endif">
                                {{ $currentUser->role_label }}
                            </span>
                        </div>
                        <form action="{{ route('logout') }}" method="POST" class="mt-1 px-1.5 pb-0.5">
                            @csrf
                            <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-xs text-rose-600 hover:bg-rose-50 hover:text-rose-700 flex items-center gap-2.5 font-semibold transition-colors duration-150">
                                <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center"></i>
                                <span>Keluar / Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="flex-1 flex relative">
        <div x-show="mobileMenuOpen" @click="mobileMenuOpen = false" x-cloak class="fixed inset-0 bg-slate-900/45 backdrop-blur-[2px] z-40 lg:hidden"></div>

        <aside
            data-topo-bg
            data-topo-opacity="0.24"
            :class="[
                mobileMenuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                desktopSidebarOpen ? 'lg:w-64 lg:px-3.5 lg:border-r lg:opacity-100' : 'lg:w-0 lg:px-0 lg:border-r-0 lg:opacity-0 lg:pointer-events-none'
            ]"
            class="sidebar-topo fixed inset-y-0 left-0 z-50 lg:z-30 lg:sticky lg:top-16 lg:h-[calc(100vh-4rem)] w-64 shrink-0 border-r border-[#1F6B9E]/35 flex flex-col justify-between py-5 px-3.5 transition-all duration-300 ease-in-out overflow-hidden">
            <div class="relative z-10 flex items-center justify-between px-2.5 pb-3 mb-2 border-b border-white/15 lg:hidden">
                <span class="text-xs font-bold tracking-wider text-white uppercase">Navigasi</span>
                <button @click="mobileMenuOpen = false" type="button" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors duration-150" aria-label="Tutup navigasi">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <div class="relative z-10 flex-1 overflow-y-auto space-y-6 pr-0.5">
                @if($currentUser->isManajemen())
                <div>
                    <p class="px-3 text-[11px] font-semibold text-white/75 uppercase tracking-wider mb-2">Menu Utama</p>
                    <nav class="space-y-1" aria-label="Menu Utama">
                        <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] transition-all duration-150 ease-in-out {{ request()->routeIs('dashboard') ? 'bg-white text-[#1E6FA8] font-semibold shadow-sm ring-1 ring-white/80' : 'text-white/90 hover:bg-white/[0.14] hover:text-white font-medium' }}">
                            <i class="fa-solid fa-house w-4 text-center text-xs transition-colors duration-150 {{ request()->routeIs('dashboard') ? 'text-[#1E6FA8]' : 'text-white/75 group-hover:text-white' }}"></i>
                            <span>Beranda</span>
                        </a>

                        @php($manajemenKejuruanActive = request()->routeIs('kejuruans.*') || request()->routeIs('pelatihans.*') || request()->routeIs('skknis.*'))
                        <a href="{{ route('kejuruans.index') }}" @if($manajemenKejuruanActive) aria-current="page" @endif class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] transition-all duration-150 ease-in-out {{ $manajemenKejuruanActive ? 'bg-white text-[#1E6FA8] font-semibold shadow-sm ring-1 ring-white/80' : 'text-white/90 hover:bg-white/[0.14] hover:text-white font-medium' }}">
                            <i class="fa-solid fa-landmark w-4 text-center text-xs transition-colors duration-150 {{ $manajemenKejuruanActive ? 'text-[#1E6FA8]' : 'text-white/75 group-hover:text-white' }}"></i>
                            <span>Kejuruan</span>
                        </a>

                        <a href="{{ route('manajemen.skkni.all') }}" @if(request()->routeIs('manajemen.skkni.all')) aria-current="page" @endif class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] transition-all duration-150 ease-in-out {{ request()->routeIs('manajemen.skkni.all') ? 'bg-white text-[#1E6FA8] font-semibold shadow-sm ring-1 ring-white/80' : 'text-white/90 hover:bg-white/[0.14] hover:text-white font-medium' }}">
                            <i class="fa-solid fa-book-bookmark w-4 text-center text-xs transition-colors duration-150 {{ request()->routeIs('manajemen.skkni.all') ? 'text-[#1E6FA8]' : 'text-white/75 group-hover:text-white' }}"></i>
                            <span>SKKNI All</span>
                        </a>
                    </nav>
                </div>
                @else
                <div>
                    <p class="px-3 text-[11px] font-semibold text-white/75 uppercase tracking-wider mb-2">Menu Utama</p>
                    <nav class="space-y-1" aria-label="Menu Utama">
                        <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] transition-all duration-150 ease-in-out {{ request()->routeIs('dashboard') ? 'bg-white text-[#1E6FA8] font-semibold shadow-sm ring-1 ring-white/80' : 'text-white/90 hover:bg-white/[0.14] hover:text-white font-medium' }}">
                            <i class="fa-solid fa-{{ $currentUser->isInstruktur() ? 'house' : 'chart-pie' }} w-4 text-center text-xs transition-colors duration-150 {{ request()->routeIs('dashboard') ? 'text-[#1E6FA8]' : 'text-white/75 group-hover:text-white' }}"></i>
                            <span>{{ $currentUser->isInstruktur() ? 'Beranda' : 'Dashboard' }}</span>
                        </a>

                        @if(!$currentUser->isInstruktur() || $currentUser->active_mode === 'ketua_kejuruan')
                        <a href="{{ route('kejuruans.index') }}" @if(request()->routeIs('kejuruans.*')) aria-current="page" @endif class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] transition-all duration-150 ease-in-out {{ request()->routeIs('kejuruans.*') ? 'bg-white text-[#1E6FA8] font-semibold shadow-sm ring-1 ring-white/80' : 'text-white/90 hover:bg-white/[0.14] hover:text-white font-medium' }}">
                            <i class="fa-solid fa-landmark w-4 text-center text-xs transition-colors duration-150 {{ request()->routeIs('kejuruans.*') ? 'text-[#1E6FA8]' : 'text-white/75 group-hover:text-white' }}"></i>
                            <span>Kejuruan</span>
                        </a>
                        @endif

                        <a href="{{ route('skknis.index') }}" @if(request()->routeIs('skknis.*')) aria-current="page" @endif class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] transition-all duration-150 ease-in-out {{ request()->routeIs('skknis.*') ? 'bg-white text-[#1E6FA8] font-semibold shadow-sm ring-1 ring-white/80' : 'text-white/90 hover:bg-white/[0.14] hover:text-white font-medium' }}">
                            <i class="fa-solid fa-book-bookmark w-4 text-center text-xs transition-colors duration-150 {{ request()->routeIs('skknis.*') ? 'text-[#1E6FA8]' : 'text-white/75 group-hover:text-white' }}"></i>
                            <span>SKKNI &amp; Kompetensi</span>
                        </a>
                    </nav>
                </div>
                @endif

                @if($activeAssignment ?? null)
                    <div class="pt-5 border-t border-white/15">
                        <p class="px-3 text-[11px] font-semibold text-white/75 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                            <i class="fa-solid fa-id-badge text-[10px]"></i>
                            <span>Mode: {{ $activeAssignment->label() }}</span>
                        </p>
                        <nav class="space-y-1" aria-label="Menu Mode Kerja">
                            @can('create-pelatihan')
                                <a href="{{ route('pelatihans.create') }}" @if($isBuatPelatihanMenuActive) aria-current="page" @endif class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] transition-all duration-150 ease-in-out {{ $isBuatPelatihanMenuActive ? 'bg-white text-[#1E6FA8] font-semibold shadow-sm ring-1 ring-white/80' : 'text-white/90 hover:bg-white/[0.14] hover:text-white font-medium' }}">
                                    <i class="fa-solid fa-plus w-4 text-center text-xs transition-colors duration-150 {{ $isBuatPelatihanMenuActive ? 'text-[#1E6FA8]' : 'text-white/75 group-hover:text-white' }}"></i>
                                    <span>Buat Pelatihan</span>
                                </a>
                            @endcan
                            @can('kelola-pelatihan')
                                <a href="{{ route('pelatihans.index') }}" @if($isKelolaPelatihanMenuActive) aria-current="page" @endif class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] transition-all duration-150 ease-in-out {{ $isKelolaPelatihanMenuActive ? 'bg-white text-[#1E6FA8] font-semibold shadow-sm ring-1 ring-white/80' : 'text-white/90 hover:bg-white/[0.14] hover:text-white font-medium' }}">
                                    <i class="fa-solid fa-users-gear w-4 text-center text-xs transition-colors duration-150 {{ $isKelolaPelatihanMenuActive ? 'text-[#1E6FA8]' : 'text-white/75 group-hover:text-white' }}"></i>
                                    <span>Kelola Pelatihan</span>
                                </a>
                            @endcan
                        </nav>
                    </div>
                @endif

                @if($currentUser->isInstruktur() && ! ($activeAssignment ?? null))
                <div class="pt-5 border-t border-white/15">
                    <p class="px-3 text-[11px] font-semibold text-white/75 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                        <i class="fa-solid fa-user-tie text-[10px]"></i>
                        <span>{{ $currentUser->role_label }}</span>
                    </p>
                    <nav class="space-y-1" aria-label="Menu Instruktur">
                        @if($currentUser->canCreatePelatihan())
                        <a href="{{ route('pelatihans.create') }}" @if($isBuatPelatihanMenuActive) aria-current="page" @endif class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] transition-all duration-150 ease-in-out {{ $isBuatPelatihanMenuActive ? 'bg-white text-[#1E6FA8] font-semibold shadow-sm ring-1 ring-white/80' : 'text-white/90 hover:bg-white/[0.14] hover:text-white font-medium' }}">
                            <i class="fa-solid fa-plus w-4 text-center text-xs transition-colors duration-150 {{ $isBuatPelatihanMenuActive ? 'text-[#1E6FA8]' : 'text-white/75 group-hover:text-white' }}"></i>
                            <span>Buat Pelatihan</span>
                        </a>
                        @endif

                        @can('kelola-pelatihan')
                        <a href="{{ route('pelatihans.index') }}" @if($isKelolaPelatihanMenuActive) aria-current="page" @endif class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] transition-all duration-150 ease-in-out {{ $isKelolaPelatihanMenuActive ? 'bg-white text-[#1E6FA8] font-semibold shadow-sm ring-1 ring-white/80' : 'text-white/90 hover:bg-white/[0.14] hover:text-white font-medium' }}">
                            <i class="fa-solid fa-users-gear w-4 text-center text-xs transition-colors duration-150 {{ $isKelolaPelatihanMenuActive ? 'text-[#1E6FA8]' : 'text-white/75 group-hover:text-white' }}"></i>
                            <span>Kelola Pelatihan</span>
                        </a>
                        @endcan
                    </nav>
                </div>
                @endif

                @if($currentUser->isSuperAdmin())
                <div class="pt-5 border-t border-white/15">
                    <p class="px-3 text-[11px] font-semibold text-white/75 uppercase tracking-wider mb-2">Super Admin</p>
                    <nav class="space-y-1" aria-label="Menu Super Admin">
                        <a href="{{ route('users.index') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] transition-all duration-150 ease-in-out {{ request()->routeIs('users.*') ? 'bg-white text-[#1E6FA8] font-semibold shadow-sm ring-1 ring-white/80' : 'text-white/90 hover:bg-white/[0.14] hover:text-white font-medium' }}">
                            <i class="fa-solid fa-users-cog w-4 text-center text-xs transition-colors duration-150 {{ request()->routeIs('users.*') ? 'text-[#1E6FA8]' : 'text-white/75 group-hover:text-white' }}"></i>
                            <span>Kelola Akun User</span>
                        </a>
                    </nav>
                </div>
                @endif
            </div>

            <div class="relative z-10 bg-white/10 p-3.5 rounded-xl border border-white/20 backdrop-blur-sm mt-4 shrink-0">
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-300 ring-2 ring-emerald-300/30"></span>
                    <span class="text-xs font-semibold text-white">Status Sesi Aktif</span>
                </div>
                <p class="text-[11px] text-white/85 leading-relaxed">
                    Sistem Manajemen Pelatihan Berbasis SKKNI &amp; Multi-Role Workspace.
                </p>
            </div>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <div class="max-w-7xl mx-auto">
                    @if(session('success'))
                        <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.150ms role="status" class="mb-5 px-4 py-3.5 rounded-xl bg-white border border-slate-200/90 border-l-4 border-l-emerald-500 shadow-xs text-slate-800 flex items-center gap-3 text-xs sm:text-sm">
                            <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-500/20 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-check text-xs"></i>
                            </span>
                            <div class="flex-1 font-medium text-slate-800">{{ session('success') }}</div>
                            <button @click="show = false" type="button" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup notifikasi">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                            </button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.150ms role="alert" class="mb-5 px-4 py-3.5 rounded-xl bg-white border border-slate-200/90 border-l-4 border-l-rose-500 shadow-xs text-slate-800 flex items-center gap-3 text-xs sm:text-sm">
                            <span class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-500/20 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-circle-exclamation text-xs"></i>
                            </span>
                            <div class="flex-1 font-medium text-rose-900">{{ session('error') }}</div>
                            <button @click="show = false" type="button" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup notifikasi">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                            </button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.150ms role="alert" class="mb-5 p-4 rounded-xl bg-white border border-slate-200/90 border-l-4 border-l-amber-500 shadow-xs text-slate-800 flex items-start gap-3">
                            <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-500/20 flex items-center justify-center shrink-0 mt-0.5">
                                <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                            </span>
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-xs sm:text-sm text-slate-900 mb-1">Terdapat kesalahan pengisian formulir:</p>
                                <ul class="list-disc list-inside text-xs space-y-1 text-slate-700">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <button @click="show = false" type="button" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup notifikasi">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                            </button>
                        </div>
                    @endif

                    @if(session('warning'))
                        <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.150ms role="status" class="mb-5 px-4 py-3.5 rounded-xl bg-white border border-slate-200/90 border-l-4 border-l-amber-500 shadow-xs text-slate-800 flex items-center gap-3 text-xs sm:text-sm">
                            <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-500/20 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                            </span>
                            <div class="flex-1 font-medium text-slate-800">{{ session('warning') }}</div>
                            <button @click="show = false" type="button" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center shrink-0 transition-colors duration-150" aria-label="Tutup notifikasi">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                            </button>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>

            <footer class="bg-white/80 border-t border-slate-200/90 py-3.5 px-6 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} SIMPEL - Sistem Manajemen Pelatihan.
            </footer>
        </div>
    </div>

    <script src="{{ asset('js/topografi.js') }}"></script>
</body>
</html>
