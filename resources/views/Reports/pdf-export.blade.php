<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #0f172a; }
        .header { border-bottom: 2px solid #0284c7; padding-bottom: 8px; margin-bottom: 10px; }
        .brand { font-size: 11px; font-weight: bold; color: #0369a1; text-transform: uppercase; }
        .title { font-size: 15px; font-weight: bold; margin: 2px 0; }
        .meta { font-size: 8.5px; color: #475569; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: left; vertical-align: top; }
        th { background: #e0f2fe; color: #0c4a6e; font-weight: bold; }
        tr:nth-child(even) td { background: #f8fafc; }
        .note { margin-top: 8px; font-size: 8px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">EC-ASSET · PLN Nusantara Power — UPDK Bakaru</div>
        <div class="title">{{ $title }}</div>
        <div class="meta">
            Periode: {{ $periodLabel }} | Status Verifikasi: {{ $verificationLabel }} | Dicetak: {{ $generatedAt }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($headers as $col)
                    <th>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}" style="text-align: center;">Tidak ada data untuk filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($totalRows > count($rows))
        <div class="note">
            Menampilkan {{ count($rows) }} baris pertama dari {{ $totalRows }} baris. Gunakan Export XLSX untuk seluruh data.
        </div>
    @endif
</body>
</html>
