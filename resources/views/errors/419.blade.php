<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>419 - Sesi Kedaluwarsa | Sistem Informasi Akademik MTs</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface font-sans text-ink min-h-screen flex items-center justify-center p-4">
    <x-page-loader />
    <div class="max-w-md w-full text-center card p-8 shadow-lg border border-line">
        <div class="size-20 rounded-full bg-warning-soft text-accent flex items-center justify-center mx-auto mb-6">
            <x-icon name="clock" class="size-10" />
        </div>

        <h1 class="text-4xl font-extrabold text-accent mb-2">419</h1>
        <h2 class="text-lg font-bold text-ink mb-2">Sesi Halaman Kedaluwarsa</h2>
        <p class="text-xs text-muted leading-relaxed mb-6">
            Halaman formulir telah kedaluwarsa karena tidak ada aktivitas dalam beberapa waktu. Buka kembali formulir melalui halaman utama atau masuk ulang sebelum mengirim data.
        </p>

        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ url('/') }}" class="btn-primary text-xs justify-center">
                <span>Buka Halaman Utama</span>
            </a>
            <a href="{{ route('login') }}" class="btn-outline text-xs justify-center">
                <span>Masuk Ulang</span>
            </a>
        </div>
    </div>
</body>
</html>
