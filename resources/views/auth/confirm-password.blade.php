<x-guest-layout title="Konfirmasi Password">
    <p class="text-muted">Konfirmasi password Anda sebelum melanjutkan.</p>
    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <x-form.input name="password" type="password" label="Password" required autocomplete="current-password" />
        <button class="btn btn-success w-100" type="submit">Konfirmasi</button>
    </form>
</x-guest-layout>
