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
| Tunnel subnet | `10.20.0.0/24` (PC পায় `10.20.0.101`) |
| Public API | `http://45.79.121.156:20777/` (hub-এ dst-nat) |
| Auth | `X-Agent-Token` header |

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

ম্যানুয়ালি করলে যা যা লাগবে:

```rsc
# ২ক. একটা VPN account (PC-এর জন্য)
/ppp profile add name=pca-profile local-address=10.20.0.1 \
    remote-address=10.20.0.100 use-encryption=no
/ppp secret add name=pc1 password=<STRONG_PASS> profile=pca-profile \
    service=sstp remote-address=10.20.0.101

# খ. PC-র API পাবলিক পোর্টে খুলে দেওয়া
/ip firewall nat add chain=dstnat protocol=tcp dst-port=20777 \
    action=dst-nat to-addresses=10.20.0.101 to-ports=8777

# গ. (ঐচ্ছিক) PC-র পেছনের LAN-এ route
/ip route add dst-address=192.168.0.0/24 gateway=10.20.0.101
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

ইনস্টলার নিজেই করে:
- config → `C:\ProgramData\PCAgent\agent.json`
- exe → `C:\Program Files\PCAgent\PCAgent.exe`
- startup task (SYSTEM, boot-এ চালু)
- firewall rule (শুধু `10/8`, `172.16/12`, `192.168/16` থেকে 8777)

চেক করুন:

```
PCAgent.exe status
```

`vpn up : True` আর `tunnel IPs : [10.20.0.101]` দেখলে কাজ শেষ।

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

## ৫. সীমাবদ্ধতা (সত্যি কথা)

- **MAC-level access নেই।** SSTP/L2TP হলো Layer-3। তাই রিমোট থেকে
  MAC-Telnet / Winbox-MAC (`//` দিয়ে MAC address) কাজ করবে না — IP দিয়ে
  পুরো কাজ হবে। MAC-level লাগলে L2 (EoIP/VXLAN) আলাদা করে বানাতে হবে।
- **Hub ছাড়া "public" হবে না।** PC নিজে থেকে ইন্টারনেটে public হতে পারে না
  (CGNAT/ISP)। তাই একটা public endpoint (আপনার CHR) বাধ্যতামূলক।
- **PC বন্ধ / ইন্টারনেট গেলে** কিছুই কাজ করবে না।
- Windows-এর বিল্ট-ইন VPN **একই PC-তে একাধিক concurrent SSTP** নেয় না —
  এজেন্ট একটাই টানেল রাখে, সেটাই যথেষ্ট।

---

## ৬. ট্রাবলশুটিং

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

## ৭. আনইনস্টল

```
PCAgent.exe uninstall
```

task + firewall rule + VPN hangup মুছে যাবে। ফাইল থাকবে
`C:\Program Files\PCAgent` আর `C:\ProgramData\PCAgent`-এ — দরকার হলে হাতে মুছুন।

---

## ৮. ফাইল স্ট্রাকচার

```
pc-public-agent\
  agent\            Go source (stdlib only, কোনো external dependency নেই)
    main.go         install / run / status / client / uninstall
    api.go          HTTP API (exec, tcp, fs, devices)
    vpn.go          SSTP/L2TP dial + auto-reconnect
    nat.go          optional L3 routing + WinNAT
    client.go       local port → remote LAN TCP forwarder
  ros\pca-hub.rsc   hub-side RouterOS script
  build.ps1         PCAgent.exe বানানোর স্ক্রিপ্ট
  dist\PCAgent.exe  বিল্ড করা বাইনারি
  SECURITY.md       নিরাপত্তা নোট
```

Rebuild করতে:

```powershell
powershell -ExecutionPolicy Bypass -File .\build.ps1
```
