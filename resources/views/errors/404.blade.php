<!doctype html>
<html lang="id" data-theme="default" data-theme-colors="default" data-bs-theme="light">
<head>
    @include('layouts.partials.head', ['title' => 'Halaman Tidak Ditemukan'])
</head>
<body>
    <div class="min-vh-100 d-flex align-items-center justify-content-center text-center">
        <div>
            <h1 class="display-1 text-primary">404</h1>
            <h4>Halaman Tidak Ditemukan</h4>
            <a href="{{ url('/') }}" class="btn btn-success mt-3">Kembali ke Beranda</a>
        </div>
    </div>
</body>
</html>
