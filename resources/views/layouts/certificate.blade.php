<!DOCTYPE html>
{{-- Layout minimal khusus halaman cetak sertifikat/piagam.
     Perlu diperbaiki? Edit file ini: resources/views/layouts/certificate.blade.php
     (+ styling di resources/css/certificate.css). --}}
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sertifikat/Piagam — Inlinesia')</title>
    @vite(['resources/css/certificate.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="certificate-print">
    @yield('content')
</body>
</html>
