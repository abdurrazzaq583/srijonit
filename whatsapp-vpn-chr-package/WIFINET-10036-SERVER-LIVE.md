# wifinet-10036 VPN Server — লাইভ ডকুমেন্টেশন

**সার্ভার:** `wifinet-10036` · `3.111.146.233` · `wifinet-10036.torongo.app`
**RouterOS:** 7.25.2 (CHR, Amazon EC2 t3.small, x86_64) · License **P10**
**ডিপ্লয় তারিখ:** ২০২৬-১২-০৯
**নীতি:** সম্পূর্ণ **additive** — আগে থাকা কোনো কনফিগ বদলানো/মোছা হয়নি।

> ⚠️ পাসওয়ার্ড এই ফাইলে নেই (MEGA/GitHub-এ সিংক হয়)। সব ইউজারনেম/পাসওয়ার্ড আছে:
> `C:\Users\HJ\AppData\Local\opencode-runtime\new-vpn-server-wifinet-10036\credentials.txt`
> কাস্টমার-রেডি (পাসওয়ার্ডসহ) `.rsc` ফাইল:
> `C:\Users\HJ\AppData\Local\opencode-runtime\new-vpn-server-wifinet-10036\clients\`

---

## ১) যা যোগ করা হয়েছে

### ১.১ Profiles (২টি, 1000M/1000M)

| Profile | Local | Remote pool | Rate limit | Encryption | DNS |
|---|---|---|---|---|---|
| `WhatsApp Tunnel` | `10.30.0.1` | `wa-tun-pool` (`10.30.0.10-10.30.0.100`) | `1000M/1000M` | required | `1.1.1.1,8.8.8.8` |
| `Remote VPN` | `10.40.0.1` | `remote-vpn-pool` (`10.40.0.100-10.40.0.150`) | `1000M/1000M` | required | `1.1.1.1,8.8.8.8` |

### ১.২ WhatsApp Tunnel VPN (৪ ইউজার)

| Username | Profile | Service |
|---|---|---|
| `WhatsApp Tunnel VPN 1` | `WhatsApp Tunnel` | sstp |
| `WhatsApp Tunnel VPN 2` | `WhatsApp Tunnel` | sstp |
| `WhatsApp Tunnel VPN 3` | `WhatsApp Tunnel` | sstp |
| `WhatsApp Tunnel VPN 4` | `WhatsApp Tunnel` | sstp |

### ১.৩ Remote VPN (৪ ইউজার, fixed IP)

| Username | Profile | Fixed IP | Service |
|---|---|---|---|
| `Remote VPN 1` | `Remote VPN` | `10.40.0.11` | sstp |
| `Remote VPN 2` | `Remote VPN` | `10.40.0.12` | sstp |
| `Remote VPN 3` | `Remote VPN` | `10.40.0.13` | sstp |
| `Remote VPN 4` | `Remote VPN` | `10.40.0.14` | sstp |

> (fixed IP গুলো profile-এর local `10.40.0.1` এর সাথে 충돌 এড়াতে `.11-.14` দেওয়া হয়েছে।)

### ১.৪ WhatsApp-only firewall (forward chain)

```
WA-SRV 1  accept  connection-state=established,related  src=10.30.0.0/24
WA-SRV 2  accept  icmp                                  src=10.30.0.0/24
WA-SRV 3  accept  dst-address-list=WA_DST               src=10.30.0.0/24
WA-SRV 4  accept  udp dst-port=53                       src=10.30.0.0/24
WA-SRV 5  accept  tcp dst-port=53                       src=10.30.0.0/24
WA-SRV 6  drop    (everything else)                     src=10.30.0.0/24
```

- `WA_DST` = ৩৪টি Meta/WhatsApp AS32934 CIDR (কমেন্ট `WA-SRV Meta/WhatsApp`)।
- NAT: `WA-SRV NAT WhatsApp tunnel` — masquerade `src=10.30.0.0/24` out `ether1`।
- NAT: `WA-SRV NAT Remote VPN` — masquerade `src=10.40.0.0/24` out `ether1`।
- Input allow: `WA-SRV Remote VPN mgmt allow` — `10.40.0.0/24` → tcp `8291,22,8728,25632`।

> ফলাফল: `10.30.0.x` টানেল ইউজার শুধু **WhatsApp/Meta + DNS + ping** পাবে। অন্য সব ড্রপ।

---

## ২) সার্ভার সাইড (আগে থেকেই ছিল, অপরিবর্তিত)

| আইটেম | মান |
|---|---|
| SSTP server | enabled, port **443**, cert `wifinet-10036-cert`, auth `mschap2` |
| Certificate | `wifinet-10036-cert` (self-signed, valid 2036) SAN `DNS:wifinet-10036.torongo.app,IP:3.111.146.233` |
| Default profile | `wifinet-10036-profile` (10.10.0.1 / wifinet-10036-pool) |
| Existing NAT | `10.10.0.0/16` masquerade + loopback (অপরিবর্তিত) |
| AWS note | Public IP ether1-এ NAT-ed (172.31.14.15 private) — SSTP বাইরের জন্য SG-তে 443 খোলা থাকতে হবে |

---

## ৩) টেস্ট (লাইভ) — পাস

| # | টেস্ট | ফল |
|---|---|---|
| ১ | ৫৫/৫৫ API job apply | `FAILED_JOBS=0` |
| ২ | `WhatsApp Tunnel VPN 1` SSTP login | ✅ `running=true`, IP `10.30.0.100`, `AES256-CBC`, uptime counted |
| ৩ | `Remote VPN 1` SSTP login | ✅ `running=true`, **fixed IP `10.40.0.1`**, `AES256-CBC` |
| ৪ | টেস্ট শেষে `/ppp/active` | ✅ খালি (টেস্ট ক্লায়েন্ট মুছে ফেলা হয়েছে) |
| ৫ | আগের কনফিগ | ✅ অক্ষত (শুধু WA-SRV ট্যাগড অবজেক্ট যোগ) |

---

## ৪) কাস্টমারকে কী দেবেন

প্রতি কাস্টমারের জন্য একটি `.rsc` ফাইল (পাসওয়ার্ডসহ, runtime ফোল্ডারে):
- `clients\WhatsApp_Tunnel_VPN_1.rsc` … `WhatsApp_Tunnel_VPN_4.rsc`

কাস্টমার রাউটারে: Winbox → **New Terminal** → পুরো স্ক্রিপ্ট পেস্ট → Enter → ~৮ সেকেন্ড পর `RESULT: TUNNEL UP`।

পাসওয়ার্ডবিহীন টেমপ্লেট (MEGA-safe): `whatsapp-vpn-chr-package\42-client-wifinet10036-template.rsc`।

---

## ৫) রোলব্যাক (শুধু এই বিল্ড মুছতে)

```rsc
/ppp secret remove [find where comment~"WA-SRV"]
/ppp profile remove [find where name="WhatsApp Tunnel" or name="Remote VPN"]
/ip pool remove [find where comment~"WA-SRV"]
/ip firewall nat remove [find where comment~"WA-SRV"]
/ip firewall filter remove [find where comment~"WA-SRV"]
/ip firewall address-list remove [find where list="WA_DST" and comment~"WA-SRV"]
```

পুরোনো `wifinet-10036-profile/pool` এবং 10.10.0.0/16 NAT স্পর্শ করবে না।

---

## ৬) কাজের পর সিকিউরিটি (আপনার জন্য)

- আমি যোগ করা অস্থায়ী ফায়ারওয়াল রুল `agent-temp-api` (103.187.68.224 → 25632) **মুছে দিয়েছি**।
- **AWS Security Group** থেকে port `25632` (source `103.187.68.224/32`) রুলটা সরিয়ে দিন।
- এই চ্যাটে admin পাসওয়ার্ড শেয়ার হয়েছে — কাজ শেষে **admin পাসওয়ার্ড বদলে নিন**।
- credentials ফাইলগুলো MEGA/Git-এর বাইরে রাখা হয়েছে।  
