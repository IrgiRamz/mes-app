<x-guest-layout title="Masuk">
    <div class="text-center mb-4">
        <h5 class="text-primary">Selamat Datang</h5>
        <p class="text-muted">Masuk untuk melanjutkan.</p>
    </div>
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-form.input name="login" label="Email atau Nama" placeholder="contoh: admin atau nama@email.com" required autofocus autocomplete="username" />
        <x-form.input name="password" type="password" label="Password" required autocomplete="current-password" />
        <div class="d-flex justify-content-between mb-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember">Ingat saya</label>
            </div>
            <a href="{{ route('password.request') }}" class="text-muted">Lupa password?</a>
        </div>
        <button class="btn btn-success w-100" type="submit">Masuk</button>
    </form>
    <p class="mt-4 mb-0 text-center">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
</x-guest-layout>
