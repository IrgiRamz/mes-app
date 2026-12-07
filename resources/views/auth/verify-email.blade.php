<x-guest-layout title="Verifikasi Email">
    <p class="text-muted">Klik tautan verifikasi yang kami kirim ke email Anda.</p>
    @if (session('status') === 'verification-link-sent')
        <div class="alert alert-success">Tautan verifikasi baru sudah dikirim.</div>
    @endif
    <form method="POST" action="{{ route('verification.send') }}" class="mb-2">
        @csrf
        <button class="btn btn-success w-100" type="submit">Kirim Ulang</button>
    </form>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-light w-100" type="submit">Keluar</button>
    </form>
</x-guest-layout>
