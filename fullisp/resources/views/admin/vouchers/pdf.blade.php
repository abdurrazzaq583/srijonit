<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 10px; color: #333; }
        .page { width: 210mm; padding: 10mm; }
        .vouchers { display: flex; flex-wrap: wrap; gap: 6mm; }
        .voucher {
            width: 90mm;
            height: 52mm;
            border: 2px solid #333;
            border-radius: 4mm;
            padding: 4mm;
            position: relative;
            overflow: hidden;
            page-break-inside: avoid;
        }
        .voucher-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px dashed #999;
            padding-bottom: 2mm;
            margin-bottom: 3mm;
        }
        .voucher-title {
            font-size: 11px;
            font-weight: bold;
            color: #1a56db;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .voucher-price {
            font-size: 16px;
            font-weight: bold;
            color: #dc2626;
        }
        .voucher-body { margin-bottom: 2mm; }
        .voucher-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1.5mm;
        }
        .voucher-label { font-size: 8px; color: #666; text-transform: uppercase; font-weight: bold; }
        .voucher-value { font-size: 10px; font-weight: bold; color: #111; }
        .voucher-code {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 1.5px;
            background: #f0f0f0;
            padding: 2mm 3mm;
            text-align: center;
            border: 1px solid #ccc;
            margin-top: 2mm;
        }
        .scratch-code {
            font-family: 'Courier New', monospace;
            font-size: 9px;
            letter-spacing: 1px;
            color: #555;
        }
        .voucher-footer {
            border-top: 1px dashed #999;
            padding-top: 2mm;
            margin-top: 2mm;
            text-align: center;
            font-size: 7px;
            color: #888;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 40px;
            font-weight: bold;
            color: rgba(0,0,0,0.03);
            white-space: nowrap;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="vouchers">
            @foreach($vouchers as $voucher)
                <div class="voucher">
                    <div class="watermark">HOTSPOT</div>
                    <div class="voucher-header">
                        <div class="voucher-title">Hotspot Voucher</div>
                        <div>
                            <div style="font-size: 7px; text-align: right; color: #888; text-transform: uppercase;">Price</div>
                            <div class="voucher-price">৳{{ number_format($voucher->price, 2) }}</div>
                        </div>
                    </div>
                    <div class="voucher-body">
                        <div class="voucher-row">
                            <div>
                                <div class="voucher-label">Package</div>
                                <div class="voucher-value">{{ $voucher->sellingPackage->name ?? $voucher->package->name ?? 'N/A' }}</div>
                            </div>
                            <div style="text-align: right;">
                                <div class="voucher-label">Duration</div>
                                <div class="voucher-value">{{ $voucher->package?->getDurationText() ?? '' }}</div>
                            </div>
                        </div>
                        <div class="voucher-row">
                            <div>
                                <div class="voucher-label">Voucher Code</div>
                                <div class="voucher-code">{{ $voucher->voucher_code }}</div>
                            </div>
                        </div>
                        <div class="voucher-row" style="margin-top: 2mm;">
                            <div>
                                <div class="voucher-label">Scratch Code</div>
                                <div class="scratch-code">{{ $voucher->scratch_code }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="voucher-footer">
                        Batch: {{ $batchId }} | #{{ $loop->iteration }}
                        @if($voucher->expires_at) | Expires: {{ $voucher->expires_at->format('d M Y') }} @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</body>
</html>
