# Report API contract

The app sends the diagnostic result to the endpoint configured in **Settings → Admin endpoint URL**. You implement this endpoint on your billing/admin server. It should:

1. Verify the `X-API-Key` header (if you set one).
2. Parse the JSON body and save it to a DB `reports` table.
3. Notify admin via Telegram bot and/or email.
4. Return a `2xx` JSON response.

## Request

```
POST <admin endpoint>
Content-Type: application/json; charset=utf-8
Accept: application/json
X-API-Key: <your secret key>      (only sent if configured in the app)
```

## JSON body (example)

```json
{
  "app": "net-doctor",
  "app_version": "1.0",
  "report_id": "ND-4F2A9C11",
  "checked_at": "2026-11-19T18:22:10Z",
  "device": {
    "model": "Redmi Note 12",
    "manufacturer": "Xiaomi",
    "android": "13",
    "api": 33
  },
  "network": {
    "wifi_connected": true,
    "ip_present": true,
    "gateway_reachable": true,
    "dns_ok": false,
    "internet_ok": false,
    "billing_ok": true
  },
  "checks": [
    { "id": "wifi",    "label": "ফোন / Wi-Fi",      "status": "ok",   "detail": "Wi-Fi transport · signal -52 dBm" },
    { "id": "dhcp",    "label": "IP / DHCP",         "status": "ok",   "detail": "IP 192.168.88.254 · gateway 192.168.88.1 · DNS 192.168.88.1" },
    { "id": "signal",  "label": "Wi-Fi সিগন্যাল",    "status": "ok",   "detail": "-52 dBm" },
    { "id": "router",  "label": "MikroTik / রাউটার", "status": "ok",   "detail": "TCP 80 → 3 ms" },
    { "id": "hotspot", "label": "Hotspot login",     "status": "ok",   "detail": "status page-এ logged-in marker পাওয়া গেছে" },
    { "id": "dns",     "label": "DNS",               "status": "bad",  "detail": "billing.example.com · resolve ব্যর্থ" },
    { "id": "internet","label": "Internet / upstream","status": "bad", "detail": "Failed to resolve host" },
    { "id": "billing", "label": "Billing সার্ভার",   "status": "ok",   "detail": "billing.example.com:443 · 41 ms" },
    { "id": "radius",  "label": "RADIUS",            "status": "skip", "detail": "ফোন থেকে UDP 1812 যাচাই করা যায় না — backend-এ radclient দিয়ে চেক করুন" }
  ],
  "verdict": {
    "layer": "dns",
    "title": "DNS resolve হচ্ছে না",
    "summary": "ফোন ✅ · Router ✅ · Login ✅ · DNS ❌ · Internet ❌ · Billing ✅",
    "confidence": "measured"
  }
}
```

### Field reference

- `report_id` — unique per run (`ND-` + 8 hex). Use it to dedupe retries.
- `checks[].status` — `ok` | `warn` | `bad` | `skip`.
- `verdict.layer` — one of `phone`, `dhcp`, `mikrotik`, `radius`, `dns`, `upstream`, `billing`, `unknown`, `ok`.
- `verdict.confidence` — `measured` or `likely` (RADIUS case is `likely`, since the phone cannot verify it).

## Response

Return `200 OK` with a short JSON body. The app shows the first line of the body in a toast, so keep it brief:

```json
{"ok":true,"id":4821}
```

Any `4xx`/`5xx` or network error is shown to the user as a failure toast; the report JSON stays on screen so they can Copy/Share it.

## Minimal PHP reference (adapt to your stack)

This is only a sketch — you already said you'll build the backend yourself.

```php
<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

// 1. API key check
if (($_SERVER['HTTP_X_API_KEY'] ?? '') !== 'your-secret-key') {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data) || empty($data['report_id'])) {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}

// 2. Save to DB (use prepared statements)
// INSERT INTO reports(report_id, checked_at, layer, title, payload) VALUES (...)

// 3. Telegram notification (example)
// $text = "Net Doctor " . $data['report_id'] . "\n" . $data['verdict']['title'];
// file_get_contents("https://api.telegram.org/bot<TOKEN>/sendMessage?chat_id=<CHAT>&text=" . urlencode($text));

// 4. Email notification — mail() / SMTP as you prefer

echo json_encode(['ok' => true, 'id' => 4821]);
```

## RADIUS on the backend

When `verdict.layer == "radius"` (or `checks` contains a `hotspot` = `bad`), verify from the billing server:

```bash
echo "User-Name = testuser, User-Password = testpass" | radclient -x <radius-ip>:1812 auth <secret>
```

`Access-Accept` → RADIUS OK; `Access-Reject` → credentials/billing issue; timeout → firewall/port 1812 issue. Feed that result back into your admin workflow — the phone intentionally does not attempt this.
