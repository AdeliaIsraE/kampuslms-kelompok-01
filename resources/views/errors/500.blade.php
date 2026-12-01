<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kesalahan Server - KampusLMS</title>

    {{-- Style halaman error dimuat melalui Vite --}}
    @vite(['resources/css/errors/errors.css'])
</head>

<body>
    <div class="error-container">
        <div class="error-code">500</div>

        <h1>Terjadi Kesalahan Server</h1>

        <p>
            Maaf, terjadi kesalahan pada server.
            Silakan coba beberapa saat lagi.
        </p>

        <a href="{{ url('/') }}" class="back-button">
            Kembali ke Halaman Utama
        </a>
    </div>
</body>
</html>
