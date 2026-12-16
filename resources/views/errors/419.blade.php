<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesi Berakhir - SIMPEL</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-linear-to-br from-slate-900 via-blue-950 to-slate-900 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-8 text-center">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center text-2xl">
            <i class="fa-solid fa-clock-rotate-left"></i>
        </div>
        <h1 class="text-xl font-bold text-slate-800 mt-4">Sesi Halaman Berakhir</h1>
        <p class="text-sm text-slate-500 mt-2 leading-relaxed">
            Halaman ini sudah terlalu lama dibuka atau token keamanannya tidak valid.
            Silakan login kembali untuk melanjutkan.
        </p>
        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 mt-6 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl transition">
            <i class="fa-solid fa-right-to-bracket"></i>
            <span>Kembali ke Login</span>
        </a>
    </div>
</body>
</html>
