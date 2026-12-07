<x-guest-layout title="Lupa Password">
    <h5 class="text-primary text-center">Lupa Password</h5>
    <p class="text-muted text-center">Masukkan email Anda, kami kirim tautan reset password.</p>
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-form.input name="email" type="email" label="Email" placeholder="contoh: nama@email.com" required autofocus />
        <button class="btn btn-success w-100" type="submit">Kirim Tautan Reset</button>
    </form>
    <p class="mt-4 mb-0 text-center"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
</x-guest-layout>
