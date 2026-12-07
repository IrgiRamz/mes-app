<x-app-layout title="Manajemen Role">
    <x-card title="Daftar Role">
        <x-slot:actions>
            @can('roles.create')
                <a class="btn btn-primary" href="{{ route('roles.create') }}"><i class="ri-add-line"></i> Tambah Role</a>
            @endcan
        </x-slot:actions>
        <x-table data-datatable>
            <x-slot:head><tr><th>Role</th><th>Permission</th><th>Jumlah User</th><th class="text-center" data-orderable="false">Aksi</th></tr></x-slot:head>
            @foreach ($roles as $role)
                @php($isAdmin = $role->name === \App\Enums\RoleName::Admin->value)
                <tr>
                    <td class="fw-medium">{{ $role->name }}</td>
                    <td>
                        @if ($isAdmin)
                            <span class="badge bg-success">Semua akses</span>
                        @else
                            @forelse ($role->permissions as $permission)
                                <span class="badge bg-info-subtle text-info">{{ $permission->name }}</span>
                            @empty
                                <span class="text-muted">-</span>
                            @endforelse
                        @endif
                    </td>
                    <td>{{ $role->users_count }}</td>
                    <td class="text-center text-nowrap">
                        @unless ($isAdmin)
                            @can('roles.update')
                                <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-soft-primary" title="Ubah"><i class="ri-pencil-line"></i></a>
                            @endcan
                        @endunless
                        @unless (\App\Enums\RoleName::isSystem($role->name))
                            @can('roles.delete')
                                <button type="button" class="btn btn-sm btn-soft-danger btn-delete" title="Hapus" data-action="{{ route('roles.destroy', $role) }}" data-name="{{ $role->name }}"><i class="ri-delete-bin-line"></i></button>
                            @endcan
                        @endunless
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
    <x-confirm-delete />
</x-app-layout>
