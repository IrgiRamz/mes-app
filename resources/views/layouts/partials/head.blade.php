<meta charset="utf-8">
{{-- Pasang tema tersimpan sebelum halaman tampil, supaya tidak berkedip putih. --}}
<script>
    document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('theme') || 'light');
</script>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ isset($title) ? $title.' | ' : '' }}{{ config('app.name') }}</title>
<link rel="shortcut icon" href="{{ asset('assets/images/favicon.ico') }}">
<link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet">
<link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet">
<link href="{{ asset('assets/css/custom.min.css') }}" rel="stylesheet">
<link href="{{ asset('assets/libs/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
<link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet">
<link href="{{ asset('assets/css/app-custom.css') }}" rel="stylesheet">
