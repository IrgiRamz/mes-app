<x-guest-layout title="Daftar">
    <h5 class="text-primary text-center mb-4">Buat Akun</h5>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <x-form.input name="name" label="Nama" required autofocus autocomplete="name" />
        <x-form.input name="email" type="email" label="Email" placeholder="contoh: nama@email.com" required autocomplete="username" />
        <x-form.input name="password" type="password" label="Password" required autocomplete="new-password" />
        <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password" required autocomplete="new-password" />
        <button class="btn btn-success w-100" type="submit">Daftar</button>
    </form>
    <p class="mt-4 mb-0 text-center">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
</x-guest-layout>
