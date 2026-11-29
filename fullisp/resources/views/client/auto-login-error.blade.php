<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WiFi Setup Pending - {{ $pageName ?? 'Hotspot' }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;background:#0f172a;color:#fff;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}.card{width:100%;max-width:420px;padding:28px;border:1px solid #334155;border-radius:20px;background:#1e293b;text-align:center}h1{font-size:22px;margin:0 0 12px}.paid{color:#4ade80;font-weight:700}.message{margin:18px 0;padding:14px;border-radius:12px;background:#7f1d1d;color:#fecaca;font-size:14px}.help{color:#cbd5e1;font-size:13px;line-height:1.5}
    </style>
</head>
<body>
    <div class="card">
        <div class="paid">Payment verified</div>
        <h1>WiFi setup could not finish</h1>
        <div class="message">{{ $message }}</div>
        <div class="help">Your payment is recorded. Please retry this page or contact hotspot support. Internet connection has not been confirmed yet.</div>
    </div>
</body>
</html>
