<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Label Barcode - EC-ASSET</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, Helvetica, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            max-width: 960px;
            margin: 0 auto 20px;
            padding: 12px 16px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 0;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary { background: #0284c7; color: #fff; }
        .btn-secondary { background: #e2e8f0; color: #0f172a; }
        .grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            max-width: 960px;
            margin: 0 auto;
        }
        .label-card {
            background: #ffffff;
            border: 1.5px solid #0f172a;
            border-radius: 6px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 136px;
            break-inside: avoid;
        }
        .label-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin-bottom: 6px;
            font-size: 10px;
            font-weight: 700;
            color: #0369a1;
            text-transform: uppercase;
        }
        .label-barcode {
            text-align: center;
            font-family: "Courier New", Courier, monospace;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 1.5px;
            padding: 6px 4px;
            background: #f8fafc;
            border: 1px dashed #64748b;
            border-radius: 4px;
            margin: 4px 0 6px;
            word-break: break-all;
        }
        .label-desc {
            font-size: 11px;
            font-weight: 700;
            line-height: 1.3;
            max-height: 2.6em;
            overflow: hidden;
        }
        .label-meta {
            margin-top: 6px;
            font-size: 9.5px;
            color: #334155;
            display: flex;
            justify-content: space-between;
            gap: 6px;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .grid { max-width: none; gap: 8px; }
            .label-card { border-width: 1px; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <strong>Pratinjau Label Barcode Aset</strong>
            <div style="font-size: 12px; color: #475569;">Jumlah label: {{ $items->count() }} · EC-ASSET PLN UPDK Bakaru</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Label</button>
            <a href="/admin/assets" class="btn btn-secondary">Kembali ke Data Aset</a>
        </div>
    </div>

    <div class="grid">
        @forelse ($items as $item)
            <div class="label-card">
                <div class="label-header">
                    <span>PLN Nusantara Power</span>
                    <span>#{{ $item['id'] }}</span>
                </div>
                <div class="label-barcode">{{ $item['barcode'] }}</div>
                <div class="label-desc">{{ $item['description'] }}</div>
                <div class="label-meta">
                    <span>{{ \Illuminate\Support\Str::limit($item['location'], 28) }}</span>
                    <span>Thn {{ $item['period'] }}</span>
                </div>
            </div>
        @empty
            <p>Tidak ada data aset untuk dicetak.</p>
        @endforelse
    </div>
</body>
</html>
