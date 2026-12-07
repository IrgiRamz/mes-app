<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 5px; text-align: left; }
        th { background: #eee; }
    </style>
</head>
<body>
    <h2>Laporan Data User</h2>
    <p>Dicetak: {{ now()->format('d-m-Y H:i') }}</p>
    <table>
        <thead><tr><th>No</th><th>Nama</th><th>Email</th><th>Role</th><th>Status</th></tr></thead>
        <tbody>
            @foreach ($users as $user)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ $user->roles->pluck('name')->implode(', ') }}</td><td>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</td></tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
