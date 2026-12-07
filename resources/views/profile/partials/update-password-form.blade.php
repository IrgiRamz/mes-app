<x-card title="Ganti Password">
    @if (session('status') === 'password-updated')
        <div class="alert alert-success">Password diperbarui.</div>
    @endif
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        @method('PUT')
        <x-form.input name="current_password" type="password" label="Password Saat Ini" bag="updatePassword" autocomplete="current-password" />
        <x-form.input name="password" type="password" label="Password Baru" bag="updatePassword" autocomplete="new-password" />
        <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password" bag="updatePassword" autocomplete="new-password" />
        <button type="submit" class="btn btn-primary">Simpan</button>
    </form>
</x-card>
