# PCAgent — Windows PC → public hub → AI/remote full access

এই টুলটা একটা Windows PC-কে (NAT/CGNAT-এর পেছনে থাকলেও) আপনার public hub-এর
ভেতরে ঢুকিয়ে দেয়, আর সেই tunnel দিয়ে যেকোনো জায়গা থেকে (AI agent বা আপনি)
ওই PC + তার LAN-এর ডিভাইস (MikroTik, OLT, WiFi router) access করতে পারেন।

```
 [ AI agent / আপনি ]                [ Mumbai CHR hub ]              [ Windows PC ]
   curl / client  ──►  45.79.121.156:20777  ──►  SSTP tunnel  ──►  PCAgent.exe :8777
                                                                    │
                                                                    └──► LAN: 192.168.0.1 (MikroTik)
                                                                              192.168.0.x (OLT/router)
```

| item | value |
|---|---|
| Hub (your VPS) | `45.79.121.156` (Mumbai CHR, `m-vpn.torongo.app`) |
| PC → hub | SSTP (default) বা L2TP, port 443 |
| Tunnel subnet | `10.10.0.0/16` (hub-এর বিদ্যমান pool) — PC পায় `10.10.0.200` |
| Public API | `http://45.79.121.156:20777/` (hub-এ dst-nat) |
| Auth | `X-Agent-Token` header |
| WireGuard hub (২য় পথ) | `wg.torongo.app` = `172.105.61.46:51820` (আলাদা সার্ভার) |

---

## ১. যা যা লাগবে

1. Hub-এ **admin access** (Winbox `45.79.121.156:8291`) — একবার কনফিগ করলেই হবে।
2. Hub-এ SSTP server + একটা **বৈধ TLS certificate** (নিচে দেখুন)।
3. টার্গেট PC-তে **administrator** rights।
4. `dist\PCAgent.exe` (build করা ফাইল, ~7 MB, আলাদা runtime লাগে না)।

---

## ২. Hub সেটআপ (একবার)

Winbox → New Terminal, অথবা `ros\pca-hub.rsc` ফাইলটা import করুন:

```rsc
/import file-name=pca-hub.rsc
```

ম্যানুয়ালি করলে যা যা লাগবে (hub-এর বিদ্যমান `torongo-vpn-profile` reuse করছি — নতুন profile/NAT লাগবে না):

```rsc
# ২ক. PC-র VPN account
/ppp secret add name=pc1 password=<STRONG_PASS> \
    profile=torongo-vpn-profile service=sstp remote-address=10.10.0.200

# খ. PC-র API পাবলিক পোর্টে খুলে দেওয়া
/ip firewall nat add chain=dstnat protocol=tcp dst-port=20777 \
    action=dst-nat to-addresses=10.10.0.200 to-ports=8777

# গ. (ঐচ্ছিক) PC-র পেছনের LAN-এ route
/ip route add dst-address=192.168.0.0/24 gateway=10.10.0.200
```

### সার্টিফিকেট সমস্যা (গুরুত্বপূর্ণ)

Windows SSTP client সার্টিফিকেট verify করে। দুটো উপায়:

- **সহজ:** যে hostname দিয়ে ডায়াল করবেন তার বৈধ cert থাকলে (যেমন
  `m-vpn.torongo.app`-এর Let's Encrypt cert) সেটাই hub-এ লাগান।
- **Self-signed হলে:** hub-এর cert টা export করে PC-তে `Trusted Root` store-এ
  import করতে হবে, নইলে error **809** আসবে:
  ```powershell
  Import-Certificate -FilePath .\hub.cer -CertStoreLocation Cert:\LocalMachine\Root
  ```

---

## ৩. PC-তে ইনস্টল

`PCAgent.exe` কপি করে **Run as administrator** দিয়ে চালান:

```
PCAgent.exe install
```

উইজার্ড জিজ্ঞেস করবে:

| প্রশ্ন | দিতে হবে |
|---|---|
| VPN hub host/IP | `45.79.121.156` (বা `m-vpn.torongo.app`) |
| VPN port | `443` |
| VPN type | `sstp` |
| VPN username | `pc1` |
| VPN password | hub-এ যেটা দিয়েছেন |
| API listen address | `0.0.0.0:8777` (ডিফল্ট) |
| API token | খালি রাখলে অটো generate হবে — **এটা কপি করে রাখুন** |
| Enable L3 routing to LAN | `n` (শুধু LAN subnet route চাইলে `y`) |
| Send ALL internet traffic through the VPN? | সব bandwidth tunnel দিয়ে পাঠাতে `y` (পরে `PCAgent.exe tunnel full`) |
| NAT LAN devices out through the VPN? | LAN ডিভাইসও VPN দিয়ে চালাতে `y` (পরে `PCAgent.exe nat on 192.168.0.0/24`) |

ইনস্টলার নিজেই করে:
- config → `C:\ProgramData\PCAgent\agent.json`
- exe → `C:\Program Files\PCAgent\PCAgent.exe`
- startup task (SYSTEM, boot-এ চালু)
- firewall rule (শুধু `10/8`, `172.16/12`, `192.168/16` থেকে 8777)

চেক করুন:

```
PCAgent.exe status
```

`vpn up : True` আর `tunnel IPs : [10.10.0.200]` দেখলে কাজ শেষ।

---

## ৪. বাইরে থেকে ব্যবহার

টোকেন ছাড়া কিছুই কাজ করবে না। সব রিকোয়েস্টে:

```
X-Agent-Token: <আপনার token>
```

### ক. অবস্থা দেখা

```powershell
curl.exe -H "X-Agent-Token: TOKEN" http://45.79.121.156:20777/status
```

### খ. কমান্ড চালানো (shell)

```powershell
curl.exe -X POST http://45.79.121.156:20777/exec `
  -H "X-Agent-Token: TOKEN" -H "Content-Type: application/json" `
  -d '{"cmd":"ipconfig /all","shell":"cmd"}'
```

```powershell
# PowerShell কমান্ড
curl.exe -X POST http://45.79.121.156:20777/exec -H "X-Agent-Token: TOKEN" `
  -H "Content-Type: application/json" `
  -d '{"cmd":"Get-NetAdapter | Format-Table -Auto","timeout":60}'
```

### গ. LAN-এর ডিভাইস খোঁজা

```powershell
curl.exe -H "X-Agent-Token: TOKEN" http://45.79.121.156:20777/devices
```

ARP টেবিল ফেরত দেয় — MikroTik, OLT, router-এর IP + MAC দেখা যাবে।

### ঘ. ফাইল আনা/পাঠানো

```powershell
curl.exe -H "X-Agent-Token: TOKEN" "http://45.79.121.156:20777/fs/list?path=C:\ProgramData\PCAgent"
curl.exe -H "X-Agent-Token: TOKEN" "http://45.79.121.156:20777/fs/get?path=C:\logs\a.log" -o a.log
curl.exe -X POST -H "X-Agent-Token: TOKEN" --data-binary "@local.txt" "http://45.79.121.156:20777/fs/put?path=C:\temp\local.txt"
```

### ঙ. MikroTik Winbox / OLT-এ ঢোকা (TCP tunnel)

আপনার PC-তে একটা local port খুলে দেয় যা agent হয়ে LAN ডিভাইসে যায়:

```powershell
# MikroTik Winbox (8291)
PCAgent.exe client -agent http://45.79.121.156:20777 -token TOKEN `
    -local 127.0.0.1:8291 -target 192.168.0.1:8291

# OLT web UI
PCAgent.exe client -agent http://45.79.121.156:20777 -token TOKEN `
    -local 127.0.0.1:8080 -target 192.168.0.100:80

# MikroTik API (8728)
PCAgent.exe client -agent http://45.79.121.156:20777 -token TOKEN `
    -local 127.0.0.1:8728 -target 192.168.0.1:8728
```

তারপর Winbox-এ `127.0.0.1:8291` দিয়ে কানেক্ট করুন। ব্রাউজারে
`http://127.0.0.1:8080` দিলে OLT-র UI আসবে।

---

## ৫. সব bandwidth VPN দিয়ে পাঠানো (MikroTik আর upstream ব্যবহার করবে না)

> **প্রায়োরিটি:** `ros\mikrotik-wg-primary.rsc` = **WireGuard ১ম**, PCAgent (SSTP/PC) **২য়**।
> hub-এ WireGuard আর PCAgent দুটোই থাকলে এই ফাইলটাই ব্যবহার করুন —
> `1st-wg` (distance 1) আর `2nd-pcagent` (distance 2), সাথে auto-failover।

লক্ষ্য: PC + তার LAN-এর সব ডিভাইস (MikroTik, OLT, WiFi client) ইন্টারনেট পাবে
**শুধু VPN tunnel দিয়ে** — লোকাল ISP (upstream) দিয়ে নয়।

```
 ISP (upstream)  ✗  ব্যবহার হবে না
 MikroTik ──► PC (192.168.0.103) ──► SSTP tunnel ──► Mumbai hub ──► Internet
```

### ধাপ ১ — PC-তে full tunnel

```powershell
PCAgent.exe tunnel full          # PC-র নিজের সব traffic-ও VPN দিয়ে যাবে
PCAgent.exe nat on 192.168.0.0/24   # LAN ডিভাইসগুলো VPN দিয়ে NAT হবে
PCAgent.exe status
```

`tunnel full` যা করে:
- Windows VPN entry আবার তৈরি হয় **split tunneling ছাড়া** → `0.0.0.0/0` route VPN-এর দিকে যায়
- VPN adapter-এর metric `1` করে দেওয়া হয়, যাতে ISP-র route হারিয়ে যায়
- `nat on` → IP forwarding + `WinNAT` চালু, LAN ট্রাফিক tunnel-এ NAT হয়

### ধাপ ২ — MikroTik-এর default route PC-র দিকে

`ros\mikrotik-via-pc.rsc` ফাইলটা Winbox-এ import করুন, বা হাতে:

```rsc
# ISP-র সব default route সরান
/ip route remove [find where dst-address="0.0.0.0/0" and !disabled]

# সব ট্রাফিক PC (=VPN)-এর দিকে
/ip route add dst-address=0.0.0.0/0 gateway=192.168.0.103 comment="via-PCAgent-VPN" distance=1

# LAN → PC masquerade
/ip firewall nat add chain=srcnat out-interface=bridge action=masquerade comment="nat-to-pcagent"

# DNS
/ip dns set servers=1.1.1.1,8.8.8.8 allow-remote-requests=yes
```

`192.168.0.103` আর `bridge` — নিজের PC-র LAN IP ও interface নাম বসান।

### ধাপ ৩ — Hub-এ masquerade (নাহলে ইন্টারনেট আসবে না)

```rsc
/ip firewall nat add chain=srcnat out-interface=<wan> action=masquerade
```

### ধাপ ৪ — যাচাই

PC-তে:
```powershell
Get-NetRoute -DestinationPrefix '0.0.0.0/0' | Format-Table ifIndex,NextHop,RouteMetric
```
VPN adapter-এর metric সবচেয়ে কম হওয়া উচিত।

MikroTik-এ:
```rsc
/ip route print where dst-address="0.0.0.0/0"
/tool traceroute 8.8.8.8 count=3
```
traceroute-এর প্রথম hop `192.168.0.103`, তারপর `10.10.0.x` হলে ট্রাফিক VPN দিয়ে যাচ্ছে।

> **সতর্কতা:** full tunnel চালু থাকলে PC-র ইন্টারনেটও hub দিয়ে যাবে — hub বন্ধ/ডাউন
> হলে PC-ও অফলাইন। ফিরতে: `PCAgent.exe tunnel split` → MikroTik-এ ISP route ফিরিয়ে দিন
> (`ros\mikrotik-via-pc.rsc`-এর শেষে rollback কমান্ড আছে)।

### ৫ক. WireGuard ১ম, PCAgent ২য় (দুটোই থাকলে)

MikroTik সরাসরি hub-এ WireGuard দিয়ে যাবে, আর PC-র PCAgent পথটা ব্যাকআপ থাকবে:

```rsc
# 1st
/ip route add dst-address=0.0.0.0/0 gateway=wg-torongo      distance=1 comment="1st-wg"
# 2nd
/ip route add dst-address=0.0.0.0/0 gateway=192.168.0.103  distance=2 comment="2nd-pcagent"

/ip firewall nat add chain=srcnat out-interface=wg-torongo action=masquerade comment="nat-wg"
```

WireGuard interface কখনো "down" হয় না, তাই failover-এর জন্য একটা health-check
scheduler দরকার — পুরোটা `ros\mikrotik-wg-primary.rsc`-এ আছে (৩০s পরপর
hub-এ ping, fail করলে distance উল্টে যায়)।

> ⚠️ **key কখনো ফাইলে রাখবেন না।** ওই রিপো GitHub-এ push হয়, MEGA-তেও sync হয়।
> `.rsc` ফাইলে placeholder আছে — private key শুধু Winbox-এ সরাসরি বসান।
> একবার চ্যাট/ফাইলে লিক হলে hub-এ peer-টা মুছে নতুন keypair বানান।

---

## ৬. সীমাবদ্ধতা (সত্যি কথা)

- **MAC-level access নেই।** SSTP/L2TP হলো Layer-3। তাই রিমোট থেকে
  MAC-Telnet / Winbox-MAC (`//` দিয়ে MAC address) কাজ করবে না — IP দিয়ে
  পুরো কাজ হবে। MAC-level লাগলে L2 (EoIP/VXLAN) আলাদা করে বানাতে হবে।
- **Hub ছাড়া "public" হবে না।** PC নিজে থেকে ইন্টারনেটে public হতে পারে না
  (CGNAT/ISP)। তাই একটা public endpoint (আপনার CHR) বাধ্যতামূলক।
- **PC বন্ধ / ইন্টারনেট গেলে** কিছুই কাজ করবে না।
- **Full tunnel চালু থাকলে hub-ই একমাত্র রাস্তা** — hub/VPS ডাউন হলে PC + LAN-এর
  ইন্টারনেটও বন্ধ। ব্যাকআপ চাইলে MikroTik-এ ISP route `distance=10` দিয়ে রাখুন
  (normal-এ ব্যবহার হবে না, hub গেলে কিছুক্ষণে ফিরে আসবে)।
- Windows-এর বিল্ট-ইন VPN **একই PC-তে একাধিক concurrent SSTP** নেয় না —
  এজেন্ট একটাই টানেল রাখে, সেটাই যথেষ্ট।

---

## ৭. ট্রাবলশুটিং

| লক্ষণ | কারণ / সমাধান |
|---|---|
| `rasdial` error **809** | SSTP cert verify fail → hub-এর cert PC-র Trusted Root-এ import করুন |
| error **691** | username/password ভুল, বা `/ppp secret`-এ `service=sstp` নেই |
| error **720** | PPP/Ethernet mismatch — profile-এ `use-encryption=no` দিন |
| `vpn up: False` কিন্তু ইন্টারনেট ঠিক | hub-এ 443 ব্লকড? `/ip firewall filter`-এ tcp/443 input accept আছে কি দেখুন |
| `20777` timeout | hub-এ dst-nat rule নেই, বা PC-র firewall 8777 ব্লক করছে |
| `401 invalid token` | `X-Agent-Token` header ভুল/নেই |
| `403 target not allowed` | `/tcp` শুধু private IP-তে যায়; public target লাগলে config-এ `tcpAllowCidr` দিন |
| লগ দেখা | `C:\ProgramData\PCAgent\agent.log` |

লগ লাইভ দেখতে:

```powershell
Get-Content C:\ProgramData\PCAgent\agent.log -Wait -Tail 50
```

---

## ৮. আনইনস্টল

```
PCAgent.exe uninstall
```

task + firewall rule + VPN hangup মুছে যাবে। ফাইল থাকবে
`C:\Program Files\PCAgent` আর `C:\ProgramData\PCAgent`-এ — দরকার হলে হাতে মুছুন।

---

## ৯. ফাইল স্ট্রাকচার

```
pc-public-agent\
  agent\                  Go source (stdlib only, কোনো external dependency নেই)
    main.go               install / run / status / tunnel / nat / client / uninstall
    api.go                HTTP API (exec, tcp, fs, devices)
    vpn.go                SSTP/L2TP dial + auto-reconnect + full-tunnel metric
    nat.go                L3 routing + WinNAT (LAN → VPN)
    client.go             local port → remote LAN TCP forwarder
  ros\pca-hub.rsc         hub-side RouterOS script
  ros\mikrotik-via-pc.rsc MikroTik-এর সব ট্রাফিক PC/VPN দিয়ে পাঠানোর স্ক্রিপ্ট
  ros\mikrotik-wg-primary.rsc  WireGuard ১ম + PCAgent ২য় (failover সহ)
  build.ps1               PCAgent.exe বানানোর স্ক্রিপ্ট
  test-agent.ps1          smoke test (health / exec / devices / tcp)
  dist\PCAgent.exe        বিল্ড করা বাইনারি
  README.md               এই ফাইল
  SECURITY.md             নিরাপত্তা নোট
```

Rebuild করতে:

```powershell
powershell -ExecutionPolicy Bypass -File .\build.ps1
```
