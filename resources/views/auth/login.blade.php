<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SIMPEL Sistem Manajemen Pelatihan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        @keyframes meshFloat {
            0%, 100% {
                transform: translate3d(0px, 0px, 0px) scale(1);
            }
            50% {
                transform: translate3d(24px, -18px, 0px) scale(1.06);
            }
        }

        @keyframes meshFloatReverse {
            0%, 100% {
                transform: translate3d(0px, 0px, 0px) scale(1);
            }
            50% {
                transform: translate3d(-22px, 16px, 0px) scale(1.05);
            }
        }

        @keyframes mascotBob {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-10px);
            }
        }

        @keyframes mascotShadow {
            0%, 100% {
                transform: scaleX(1);
                opacity: 0.28;
            }
            50% {
                transform: scaleX(0.84);
                opacity: 0.16;
            }
        }

        @keyframes bubbleFloat {
            0%, 100% {
                transform: translateY(0px) rotate(-1deg);
            }
            50% {
                transform: translateY(-4px) rotate(1deg);
            }
        }

        .bg-login-backdrop {
            background: linear-gradient(135deg, #257BB8 0%, #3192D3 100%);
        }

        .mesh-orb-1 {
            animation: meshFloat 14s ease-in-out infinite;
        }

        .mesh-orb-2 {
            animation: meshFloatReverse 17s ease-in-out infinite;
        }

        .brand-panel {
            position: relative;
            overflow: hidden;
            background-color: #3192D3;
        }

        .mascot-bob {
            animation: mascotBob 4s ease-in-out infinite;
        }

        .mascot-shadow {
            animation: mascotShadow 4s ease-in-out infinite;
        }

        .bubble-float {
            animation: bubbleFloat 3.6s ease-in-out infinite;
        }
    </style>
</head>
<body class="min-h-screen font-sans antialiased bg-login-backdrop relative overflow-x-hidden flex items-center justify-center p-4 sm:p-6 lg:p-8">

    <div class="fixed inset-0 pointer-events-none" data-topo-bg data-topo-opacity="0.16"></div>
    <div class="fixed -top-24 -left-24 w-96 h-96 rounded-full bg-sky-300/20 blur-3xl pointer-events-none mesh-orb-1"></div>
    <div class="fixed -bottom-28 -right-24 w-[28rem] h-[28rem] rounded-full bg-indigo-400/25 blur-3xl pointer-events-none mesh-orb-2"></div>
    <div class="fixed top-1/2 left-1/3 w-72 h-72 rounded-full bg-cyan-300/10 blur-3xl pointer-events-none"></div>

    <div class="relative z-10 w-full max-w-5xl rounded-3xl shadow-2xl border border-white/15 backdrop-blur-md bg-white/95 overflow-hidden grid grid-cols-1 lg:grid-cols-12">

        <div class="brand-panel lg:col-span-5 p-7 sm:p-9 flex flex-col justify-between text-white relative overflow-hidden">
            <div class="relative z-10 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-sm flex items-center justify-center shadow-sm shrink-0">
                    <i class="fa-solid fa-graduation-cap text-base text-white"></i>
                </div>
                <div>
                    <span class="text-lg font-extrabold tracking-tight text-white block leading-none">SIMPEL</span>
                    <span class="text-[11px] font-medium text-white/85 block mt-1 leading-none">Sistem Manajemen Pelatihan BLK</span>
                </div>
            </div>

            <div class="relative z-10 my-7 lg:my-6 flex flex-col items-center text-center">
                <div class="bubble-float mb-2.5 inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white text-[#1E6FA8] text-xs font-bold shadow-lg shadow-slate-900/15 relative">
                    <span>Selamat Datang</span>
                    <span class="w-2.5 h-2.5 bg-white rotate-45 absolute -bottom-1 left-1/2 -translate-x-1/2 rounded-[1px]"></span>
                </div>

                <div class="relative flex flex-col items-center justify-center py-2">
                    <img
                        src="{{ asset('images/robot-chibi.png') }}"
                        alt="Maskot Robot SIMPEL"
                        class="mascot-bob w-40 h-40 sm:w-48 sm:h-48 object-contain drop-shadow-[0_14px_22px_rgba(15,23,42,0.28)] select-none"
                        onerror="this.style.display='none'; document.getElementById('mascotFallback').classList.remove('hidden');"
                    >
                    <div id="mascotFallback" class="hidden mascot-bob w-36 h-36 sm:w-44 sm:h-44 rounded-3xl bg-white/15 border border-white/30 backdrop-blur-sm flex flex-col items-center justify-center text-white shadow-xl">
                        <i class="fa-solid fa-robot text-5xl mb-2"></i>
                        <span class="text-xs font-semibold text-white/90">SIMPEL Bot</span>
                    </div>
                    <div class="mascot-shadow w-28 h-3.5 rounded-full bg-slate-950/45 blur-[5px] mt-1"></div>
                </div>
            </div>

            <div class="relative z-10 text-center lg:text-left">
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                    Selamat Datang Kembali!
                </h1>
                <p class="text-xs sm:text-[13px] text-white/85 mt-2 leading-relaxed">
                    Kelola standar kompetensi SKKNI, jadwal pelatihan vokasi, peserta, dan penilaian dalam satu workspace yang rapi dan terpadu.
                </p>
            </div>
        </div>

        <div class="lg:col-span-7 bg-white p-6 sm:p-10 lg:p-12 flex flex-col justify-center">
            <div class="max-w-md w-full mx-auto">
                <div class="mb-7">
                    <h2 class="text-2xl sm:text-[26px] font-extrabold tracking-tight text-[#0F172A]">
                        Masuk ke Akun Anda
                    </h2>
                    <p class="text-xs sm:text-sm text-[#64748B] mt-1.5 font-medium">
                        Akses cepat ke Sistem Manajemen Pelatihan
                    </p>
                </div>

                @if(session('info'))
                    <div class="mb-5 p-3.5 rounded-2xl bg-blue-50 border border-blue-200 text-blue-800 text-xs font-medium flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-info text-[#2563EB] text-sm mt-0.5 shrink-0"></i>
                        <span>{{ session('info') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-5 p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-start gap-2.5 shadow-xs">
                        <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm mt-0.5 shrink-0"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-5 p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-start gap-2.5 shadow-xs">
                        <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm mt-0.5 shrink-0"></i>
                        <div class="space-y-0.5">
                            @foreach($errors->all() as $error)
                                <p class="font-semibold">{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="username" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Nama Lengkap / Username</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                                <i class="fa-solid fa-user text-xs"></i>
                            </span>
                            <input
                                id="username"
                                type="text"
                                name="username"
                                value="{{ old('username') }}"
                                required
                                autofocus
                                autocomplete="username"
                                class="w-full pl-10 pr-3.5 py-2.5 text-xs sm:text-[13px] text-[#0F172A] placeholder:text-slate-400 bg-slate-50/50 border border-slate-300 rounded-xl focus:bg-blue-50/30 focus:border-blue-400 focus:ring-2 focus:ring-blue-400/25 outline-none transition"
                                placeholder="Masukkan username Anda"
                            >
                        </div>
                        @error('username')
                            <p class="text-rose-600 text-[11px] font-medium mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Password</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                                <i class="fa-solid fa-lock text-xs"></i>
                            </span>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                class="w-full pl-10 pr-10 py-2.5 text-xs sm:text-[13px] text-[#0F172A] placeholder:text-slate-400 bg-slate-50/50 border border-slate-300 rounded-xl focus:bg-blue-50/30 focus:border-blue-400 focus:ring-2 focus:ring-blue-400/25 outline-none transition"
                                placeholder="••••••••"
                            >
                            <button
                                type="button"
                                onclick="togglePasswordVisibility()"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-[#0F172A] transition"
                                aria-label="Tampilkan atau sembunyikan password"
                            >
                                <i id="passwordToggleIcon" class="fa-regular fa-eye text-xs"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="text-rose-600 text-[11px] font-medium mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between pt-0.5 text-xs">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-[#3192D3] focus:ring-[#3192D3]">
                            <span class="text-[#64748B] font-medium">Ingat saya</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-3 px-4 bg-gradient-to-r from-[#3192D3] to-[#2563EB] hover:from-[#257AB5] hover:to-[#1D4ED8] text-white font-bold text-xs sm:text-[13px] rounded-xl shadow-md shadow-blue-500/20 hover:shadow-lg hover:shadow-blue-500/25 hover:scale-[1.01] active:scale-[0.99] transition duration-200 flex items-center justify-center gap-2"
                    >
                        <span>Masuk Sekarang</span>
                        <i class="fa-solid fa-arrow-right text-[11px]"></i>
                    </button>
                </form>

                <div class="mt-7 pt-5 border-t border-slate-100 text-center">
                    <p class="text-xs text-[#64748B] leading-relaxed">
                        Lupa kata sandi? <span class="font-semibold text-[#0F172A]">Temui Tim SIMPEL</span> di Ruang TIK.
                    </p>
                </div>
            </div>
        </div>

    </div>

    <script>
        function togglePasswordVisibility() {
            const input = document.getElementById('password');
            const icon = document.getElementById('passwordToggleIcon');
            if (!input || !icon) return;

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>

    <script src="{{ asset('js/topografi.js') }}"></script>
</body>
</html>
