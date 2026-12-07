<x-guest-layout title="Reset Password">
    <h5 class="text-primary text-center mb-4">Reset Password</h5>
    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-form.input name="email" type="email" label="Email" placeholder="contoh: nama@email.com" :value="$request->email" required autocomplete="username" />
        <x-form.input name="password" type="password" label="Password Baru" required autocomplete="new-password" />
        <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password" required autocomplete="new-password" />
        <button class="btn btn-success w-100" type="submit">Simpan Password</button>
    </form>
</x-guest-layout>
