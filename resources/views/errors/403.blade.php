<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - Akses Ditolak | Sistem Informasi Akademik MTs</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface font-sans text-ink min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full text-center card p-8 shadow-lg border border-line">
        <div class="size-20 rounded-full bg-danger-soft text-danger flex items-center justify-center mx-auto mb-6">
            <x-icon name="shield-exclamation" class="size-10" />
        </div>

        <h1 class="text-4xl font-extrabold text-ink mb-2">403</h1>
        <h2 class="text-lg font-bold text-ink mb-2">Akses Terlarang / Ditolak</h2>
        <p class="text-xs text-muted leading-relaxed mb-6">
            {{ $exception->getMessage() ?: 'Mohon maaf, Anda tidak memiliki hak akses (otorisasi) untuk membuka halaman atau data ini.' }}
        </p>

        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ url('/') }}" class="btn-secondary text-xs justify-center">
                <span>Ke Halaman Utama</span>
            </a>
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary text-xs justify-center">
                    <span>Kembali ke Dashboard</span>
                </a>
            @else
                <a href="{{ route('login') }}" class="btn-primary text-xs justify-center">
                    <span>Masuk ke Akun</span>
                </a>
            @endauth
        </div>
    </div>
</body>
</html>
