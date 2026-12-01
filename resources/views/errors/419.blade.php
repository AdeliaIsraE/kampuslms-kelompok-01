<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sesi Kedaluwarsa - KampusLMS</title>

    {{-- Style halaman error dimuat melalui Vite --}}
    @vite(['resources/css/errors/errors.css'])
</head>

<body>
    <div class="error-container">
        <div class="error-code">419</div>

        <h1>Sesi Kedaluwarsa</h1>

        <p>
            Maaf, sesi Anda telah berakhir.
            Silakan kembali ke halaman utama dan coba lagi.
        </p>

        <a href="{{ url('/') }}" class="back-button">
            Kembali ke Halaman Utama
        </a>
    </div>
</body>
</html>
