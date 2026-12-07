<x-app-layout title="Manajemen User">
    <x-card title="Daftar User">
        <x-slot:actions>
            @foreach (['xlsx' => 'Excel', 'csv' => 'CSV', 'pdf' => 'PDF'] as $format => $label)
                <a class="btn btn-soft-secondary" href="{{ route('users.export', $format) }}"><i class="ri-download-2-line"></i> {{ $label }}</a>
            @endforeach
            @can('users.create')
                <a class="btn btn-primary" href="{{ route('users.create') }}"><i class="ri-add-line"></i> Tambah User</a>
            @endcan
        </x-slot:actions>

        <x-table data-datatable>
            <x-slot:head><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th class="text-center" data-orderable="false">Aksi</th></tr></x-slot:head>
            @foreach ($users as $user)
                <tr>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>@foreach ($user->roles as $role)<span class="badge bg-info-subtle text-info">{{ $role->name }}</span> @endforeach</td>
                    <td><span class="badge {{ $user->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="text-center text-nowrap">
                        @can('users.update')
                            <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-soft-primary" title="Ubah"><i class="ri-pencil-line"></i></a>
                        @endcan
                        @can('users.delete')
                            @unless ($user->is(auth()->user()))
                                <button type="button" class="btn btn-sm btn-soft-danger btn-delete" title="Hapus" data-action="{{ route('users.destroy', $user) }}" data-name="{{ $user->name }}"><i class="ri-delete-bin-line"></i></button>
                            @endunless
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
    <x-confirm-delete />
</x-app-layout>
