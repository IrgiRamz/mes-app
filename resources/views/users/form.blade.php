<x-app-layout :title="$user->exists ? 'Ubah User' : 'Tambah User'">
    <x-card>
        <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
            @csrf
            @if ($user->exists)
                @method('PUT')
            @endif
            <div class="row">
                <div class="col-md-6"><x-form.input name="name" label="Nama" :value="$user->name" required /></div>
                <div class="col-md-6"><x-form.input name="email" type="email" label="Email" placeholder="contoh: nama@email.com" :value="$user->email" required /></div>
                <div class="col-md-6"><x-form.input name="password" type="password" :label="$user->exists ? 'Password (kosongkan jika tidak diubah)' : 'Password'" autocomplete="new-password" /></div>
                <div class="col-md-6"><x-form.input name="password_confirmation" type="password" label="Konfirmasi Password" autocomplete="new-password" /></div>
            </div>
            <div class="mb-3">
                <label class="form-label d-block">Role</label>
                @php($selected = old('roles', $user->exists ? $user->roles->pluck('name')->all() : []))
                @foreach ($roles as $role)
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role }}" id="role-{{ $loop->index }}" @checked(in_array($role, $selected))>
                        <label class="form-check-label" for="role-{{ $loop->index }}">{{ $role }}</label>
                    </div>
                @endforeach
                @error('roles')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="form-check form-switch mb-3">
                <input type="hidden" name="is_active" value="0">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $user->is_active))>
                <label class="form-check-label" for="is_active">Akun aktif</label>
            </div>
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ route('users.index') }}" class="btn btn-light">Batal</a>
        </form>
    </x-card>
</x-app-layout>
