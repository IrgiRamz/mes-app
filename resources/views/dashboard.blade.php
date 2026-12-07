<x-app-layout title="Dashboard">
    <div class="row">
        <div class="col-md-4">
            <x-card><p class="text-muted mb-1">Selamat datang</p><h4 class="mb-0">{{ auth()->user()->name }}</h4></x-card>
        </div>
        @if ($userCount !== null)
            <div class="col-md-4"><x-card><p class="text-muted mb-1">Total User</p><h4 class="mb-0">{{ $userCount }}</h4></x-card></div>
        @endif
        @if ($roleCount !== null)
            <div class="col-md-4"><x-card><p class="text-muted mb-1">Total Role</p><h4 class="mb-0">{{ $roleCount }}</h4></x-card></div>
        @endif
    </div>
    @if ($activities)
        <x-card title="Aktivitas Terbaru">
            <x-table>
                <x-slot:head><tr><th>Waktu</th><th>Pelaku</th><th>Aktivitas</th></tr></x-slot:head>
                @forelse ($activities as $activity)
                    <tr>
                        <td>{{ $activity->created_at->format('d-m-Y H:i') }}</td>
                        <td>{{ $activity->causer?->name ?? ($activity->causer_id ? 'User #'.$activity->causer_id.' (dihapus)' : 'Sistem') }}</td>
                        <td>{{ $activity->log_name }}: {{ $activity->event }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted">Belum ada aktivitas.</td></tr>
                @endforelse
            </x-table>
        </x-card>
    @endif
</x-app-layout>
