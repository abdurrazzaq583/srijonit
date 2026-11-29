<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Vouchers - {{ $batch ?? 'Batch' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #fff;
            color: #1a1a1a;
            padding: 10mm;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
        }
        .print-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #1a1a1a;
        }
        .print-header h1 {
            font-size: 16px;
            font-weight: 700;
        }
        .print-header p {
            font-size: 11px;
            color: #666;
        }
        .print-actions {
            margin-bottom: 16px;
            text-align: right;
        }
        .print-btn {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .print-btn:hover { background: #1d4ed8; }
        .vouchers-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8mm;
        }
        .voucher-card {
            border: 1.5px solid #333;
            border-radius: 6px;
            padding: 5mm;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .voucher-top {
            text-align: center;
            padding-bottom: 3mm;
            border-bottom: 1px dashed #999;
            margin-bottom: 3mm;
        }
        .company-name {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .voucher-package {
            font-size: 11px;
            color: #444;
            margin-top: 1mm;
        }
        .voucher-code {
            text-align: center;
            margin: 3mm 0;
        }
        .voucher-code span {
            font-family: 'Courier New', Courier, monospace;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 2px;
            background: #f0f0f0;
            padding: 2mm 4mm;
            border-radius: 3px;
            display: inline-block;
        }
        .voucher-scratch {
            text-align: center;
            margin: 2mm 0;
        }
        .voucher-scratch .label {
            font-size: 9px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .voucher-scratch code {
            font-family: 'Courier New', Courier, monospace;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 1.5px;
            display: block;
            margin-top: 1mm;
        }
        .voucher-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 3mm;
            border-top: 1px dashed #999;
            margin-top: 3mm;
            font-size: 10px;
            color: #555;
        }
        .voucher-price {
            font-weight: 700;
            font-size: 14px;
            color: #1a1a1a;
        }
        @media print {
            .vouchers-grid { gap: 5mm; }
            .voucher-card { border-color: #000; }
            .voucher-top, .voucher-bottom { border-color: #000; }
            .voucher-code span { background: #eee; }
        }
    </style>
</head>
<body>
    <div class="no-print print-actions">
        <button class="print-btn" onclick="window.print()">Print Vouchers</button>
    </div>

    <div class="no-print print-header">
        <div>
            <h1>{{ $companyName ?? config('app.name', 'Hotspot Manager') }}</h1>
            <p>Batch: {{ $batch ?? 'N/A' }} | Generated: {{ now()->format('d M Y, h:i A') }}</p>
        </div>
        <p>{{ count($vouchers ?? []) }} voucher(s)</p>
    </div>

    <div class="vouchers-grid">
        @forelse($vouchers as $voucher)
            <div class="voucher-card">
                <div class="voucher-top">
                    <div class="company-name">{{ $companyName ?? config('app.name', 'Hotspot Manager') }}</div>
                    <div class="voucher-package">{{ $voucher->sellingPackage->name ?? $voucher->package->name ?? 'Hotspot Access' }}</div>
                </div>
                <div class="voucher-code">
                    <span>{{ $voucher->voucher_code }}</span>
                </div>
                <div class="voucher-scratch">
                    <div class="label">Scratch Code</div>
                    <code>{{ $voucher->scratch_code }}</code>
                </div>
                <div class="voucher-bottom">
                    <span class="voucher-price">Price: ৳{{ number_format($voucher->price, 2) }}</span>
                    <span>Valid: {{ $voucher->package?->getDurationText() ?? '' }}</span>
                </div>
            </div>
        @empty
            <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #888;">
                No vouchers to print.
            </div>
        @endforelse
    </div>
</body>
</html>
