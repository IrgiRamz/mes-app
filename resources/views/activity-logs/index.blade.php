<x-app-layout title="Activity Log">
    <x-card title="Riwayat Aktivitas">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-sm-3">
                <select name="event" class="form-select">
                    <option value="">Semua kejadian</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}" @selected(request('event') === $event)>{{ $event }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-3"><input type="date" name="date" value="{{ request('date') }}" class="form-control"></div>
            <div class="col-auto"><button class="btn btn-light" type="submit">Filter</button></div>
        </form>
        @if ($activities->count() === $limit)
            <p class="text-muted">Menampilkan {{ $limit }} aktivitas terbaru. Pakai filter tanggal untuk melihat yang lebih lama.</p>
        @endif
        <x-table data-datatable data-sort="desc">
            <x-slot:head><tr><th>Waktu</th><th>Pelaku</th><th>Kejadian</th><th>Objek</th><th class="text-center" data-orderable="false">Aksi</th></tr></x-slot:head>
            @foreach ($activities as $activity)
                <tr>
                    <td class="text-nowrap" data-order="{{ $activity->id }}">{{ $activity->created_at->format('d-m-Y H:i:s') }}</td>
                    <td>{{ $activity->causer?->name ?? ($activity->causer_id ? 'User #'.$activity->causer_id.' (dihapus)' : 'Sistem') }}</td>
                    <td><span class="badge bg-primary-subtle text-primary">{{ $activity->event }}</span></td>
                    <td>{{ $activity->subject_type ? class_basename($activity->subject_type).' #'.$activity->subject_id : '-' }} {{ $activity->subject?->name }}</td>
                    <td class="text-center"><a href="{{ route('activity-logs.show', $activity) }}" class="btn btn-sm btn-soft-primary">Detail</a></td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</x-app-layout>
