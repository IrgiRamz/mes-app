<x-app-layout :title="$role->exists ? 'Ubah Role' : 'Tambah Role'">
    <x-card>
        <form method="POST" action="{{ $role->exists ? route('roles.update', $role) : route('roles.store') }}">
            @csrf
            @if ($role->exists)
                @method('PUT')
            @endif
            <x-form.input name="name" label="Nama Role" :value="$role->name" required :readonly="$role->exists && \App\Enums\RoleName::isSystem($role->name)" />
            <label class="form-label">Permission</label>
            @php($selected = old('permissions', $role->exists ? $role->permissions->pluck('name')->all() : []))
            <div class="row mb-3">
                @foreach ($permissions as $permission)
                    <div class="col-md-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}" id="permission-{{ $permission->id }}" @checked(in_array($permission->name, $selected))>
                            <label class="form-check-label" for="permission-{{ $permission->id }}">{{ $permission->name }}</label>
                        </div>
                    </div>
                @endforeach
            </div>
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ route('roles.index') }}" class="btn btn-light">Batal</a>
        </form>
    </x-card>
</x-app-layout>
