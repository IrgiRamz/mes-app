<x-app-layout title="Detail Aktivitas">
    @php
        $old = $activity->attribute_changes['old'] ?? [];
        $new = $activity->attribute_changes['attributes'] ?? [];
        $format = fn ($value) => match (true) {
            $value === null => '-',
            is_bool($value) => $value ? 'ya' : 'tidak',
            is_array($value) => implode(', ', $value) ?: '-',
            default => (string) $value,
        };
    @endphp
    <x-card title="Informasi">
        <dl class="row mb-0">
            <dt class="col-sm-3">Waktu</dt><dd class="col-sm-9">{{ $activity->created_at->format('d-m-Y H:i:s') }}</dd>
            <dt class="col-sm-3">Pelaku</dt><dd class="col-sm-9">{{ $activity->causer?->name ?? ($activity->causer_id ? 'User #'.$activity->causer_id.' (dihapus)' : 'Sistem') }} {{ $activity->causer?->email }}</dd>
            <dt class="col-sm-3">Kejadian</dt><dd class="col-sm-9">{{ $activity->event }} ({{ $activity->description }})</dd>
            <dt class="col-sm-3">Objek</dt><dd class="col-sm-9">{{ $activity->subject_type ? class_basename($activity->subject_type).' #'.$activity->subject_id : '-' }}</dd>
            <dt class="col-sm-3">IP</dt><dd class="col-sm-9">{{ $activity->properties['ip'] ?? '-' }}</dd>
            <dt class="col-sm-3">User Agent</dt><dd class="col-sm-9">{{ $activity->properties['user_agent'] ?? '-' }}</dd>
        </dl>
    </x-card>
    <x-card title="Perubahan Data">
        <x-table class="table-bordered">
            <x-slot:head><tr><th>Atribut</th><th>Data Lama</th><th>Data Baru</th></tr></x-slot:head>
            @forelse (array_keys($old + $new) as $key)
                <tr>
                    <td class="fw-medium">{{ $key }}</td>
                    <td class="change-value">{{ $format($old[$key] ?? null) }}</td>
                    <td class="change-value">{{ $format($new[$key] ?? null) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-center text-muted">Tidak ada perubahan data.</td></tr>
            @endforelse
        </x-table>
        <a href="{{ route('activity-logs.index') }}" class="btn btn-light mt-3">Kembali</a>
    </x-card>
</x-app-layout>
