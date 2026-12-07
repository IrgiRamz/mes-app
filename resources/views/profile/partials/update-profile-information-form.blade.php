<x-card title="Informasi Profil">
    @if (session('status') === 'profile-updated')
        <div class="alert alert-success">Profil tersimpan.</div>
    @endif
    <form method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PATCH')
        <x-form.input name="name" label="Nama" :value="$user->name" required autocomplete="name" />
        <x-form.input name="email" type="email" label="Email" placeholder="contoh: nama@email.com" :value="$user->email" required autocomplete="username" />
        <button type="submit" class="btn btn-primary">Simpan</button>
    </form>
</x-card>
