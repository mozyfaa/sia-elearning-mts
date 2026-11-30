<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 - Terjadi Kesalahan Server | Sistem Informasi Akademik MTs</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface font-sans text-ink min-h-screen flex items-center justify-center p-4">
    <x-page-loader />
    <div class="max-w-md w-full text-center card p-8 shadow-lg border border-line">
        <div class="size-20 rounded-full bg-danger-soft text-danger flex items-center justify-center mx-auto mb-6">
            <x-icon name="server" class="size-10" />
        </div>

        <h1 class="text-4xl font-extrabold text-danger mb-2">500</h1>
        <h2 class="text-lg font-bold text-ink mb-2">Terjadi Gangguan Server</h2>
        <p class="text-xs text-muted leading-relaxed mb-6">
            Terjadi kendala internal pada sistem kami. Tim teknis sedang berupaya menangani masalah ini. Silakan coba kembali beberapa saat lagi.
        </p>

        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <button onclick="window.history.back()" class="btn-outline text-xs justify-center">
                <span>Kembali</span>
            </button>
            <a href="{{ url('/') }}" class="btn-primary text-xs justify-center">
                <span>Halaman Utama</span>
            </a>
        </div>
    </div>
</body>
</html>
