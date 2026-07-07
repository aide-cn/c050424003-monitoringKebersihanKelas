<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #111827;
        }
        h1 {
            font-size: 18px;
            margin-bottom: 12px;
        }
        .meta {
            margin-bottom: 16px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 8px;
            vertical-align: top;
        }
        th {
            background: #f3f4f6;
            text-align: left;
        }
    </style>
</head>
<body>
    <h1>Rekapitulasi Jadwal Tugas Kebersihan</h1>
    <div class="meta">
        Dicetak pada: {{ now()->format('d M Y H:i') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Petugas</th>
                <th>Ruang Kelas</th>
                <th>Tanggal Tugas</th>
                    <th>Status</th>
                    <th>Rating</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $record)
                @php
                    $avgRating = $record->penilaian->avg('rating');
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $record->petugas?->name ?? '-' }}</td>
                    <td>{{ $record->ruangKelas?->nama_ruangan ?? '-' }}</td>
                    <td>{{ $record->tanggal_tugas?->format('d M Y') ?? '-' }}</td>
                    <td>{{ $record->status }}</td>
                    <td>{{ $avgRating ? number_format($avgRating, 1) . ' / 5' : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Tidak ada data yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>