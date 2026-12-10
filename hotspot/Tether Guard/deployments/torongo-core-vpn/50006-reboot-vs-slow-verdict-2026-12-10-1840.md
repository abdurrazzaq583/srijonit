# 50006 — "Power off + 10s + on" দিয়ে slow problem ঠিক হবে কি? (fresh check)

- Router: `Mikroitk_Zim-335c6211-daf5-4651-9f43-d001ffd7c44b` (RB1100AHx2, ROS 6.49.24)
- Checked: 2026-12-10 ~18:39 (+06) via `vpn.torongo.app:50014` — read-only
- **Router uptime: 47m19s** → অর্থাৎ কিছুক্ষণ আগেই power-cycle/reboot হয়েছে
- **এই চেকের সময় কোনো config change করা হয়নি**

## ১. Reboot-এর পরে বর্তমান অবস্থা (কী বদলেছে, কী বদলায়নি)

| আইটেম | Reboot-এর আগে | এখন |
|---|---|---|
| uptime | ~7h | **47m** (reboot হয়েছে) |
| `ether13` speed | 100 Mbps | **100 Mbps (একই)** |
| `ether13` link-downs | 4 | **0** |
| `hs_vlan` / `P2P_Dhaka` link-downs | 4 / 0 | **0 / 0** |
| `bw50` SSTP | connected (10.10.0.15) | **আর নেই** (শুধু `Torongo-Remote-VPN` আছে, running) |
| per-user queue `max-limit` | 30M/30M | **30M/30M (একই)** |
| Queue tree / aggregate shaper | নেই | **নেই (একই)** |

অর্থাৎ: reboot link flaps (4→0) পরিষ্কার করেছে — এটা ভালো। কিন্তু **১০০ Mbps পোর্ট এবং ৩০M per-user cap একই আছে**,
তাই slow-এর মূল দুই কারণ (১০০ Mbps shared port + ৩০M cap + কোনো aggregate shaping না থাকা) অপরিবর্তিত।

## ২. এখনকার active session-এ নতুন সমস্যা (cleanup দরকার)

```
user=AC:39:71:93:CC:B1   10.5.50.8   login-by=mac          uptime 27m
user=01720807848         10.5.50.9   login-by=mac-cookie   uptime 28m   idle 27m
   ↑ একই MAC AC:39:71:93:CC:B1 দুটো আলাদা IP-তে দুটো session
user=01642529252         10.5.50.10  mac-cookie  uptime 28m
user=01682910858         10.5.50.83  mac-cookie  uptime 45m  idle 45m36s  ← stale session
```
- `addresses-per-mac=5` + `shared-users=unlimited` → একই ডিভাইস ২টি session/IP নিতে পারছে
  (একটা MAC-login, একটা mac-cookie)। এতে pool নষ্ট হয়, RADIUS-এ duplicate accounting যায়,
  এবং `already authorizing, retry later` টাইপ error বাড়ে।
- `keepalive-timeout=none`, `idle-timeout=1h` → dead session ১ ঘণ্টা পর্যন্ত জায়গা ধরে রাখে।

## ৩. Reboot কী ঠিক করে, কী ঠিক করে না

**ঠিক করতে পারে (শুধু stuck-state হলে):**
- আটকে যাওয়া dynamic queue / conntrack / "already authorizing" RADIUS state
- memory leak, CPU spike, DHCP/hotspot host টেবিল জ্যাম
- physical link re-negotiation (power cycle হলে PHY আবার negotiate করে) + link-down counter reset
- RADIUS interim-update / accounting session পরিষ্কার হয়ে নতুন করে শুরু

**ঠিক করতে পারে না (structural):**
- RADIUS থেকে আসা 30M/30M cap — customer-এর প্যাকেজ যতই হোক, cap ততই থাকবে
- `ether13` = 100 Mbps এবং ওই একটাই পোর্টে WAN + hotspot — oversubscription
- কোনো aggregate/PCQ shaper না থাকা → ৪ জন একসাথে চাইলে সবার slow
- per-user queue `default-small` (pfifo 50 pkt) → tail-drop (আগে ৫,১৩৫ packet drop / ৪.২%)
- AP/WiFi side-এর signal/CCQ/interference (রাউটারে wireless interface নেই, দেখা যায় না)

**তাই:** power off → 10s → on করলে হয়তো কিছুক্ষণ ভালো লাগবে (সব session নতুন, link নতুন করে উঠল),
কিন্তু একই ৩০M cap + একই ১০০M shared port ফিরে আসবে → slow আবার ফিরবে।

## ৪. নিরাপদ reboot পদ্ধতি (যদি করতেই হয়)

1. আগে backup: `/system backup save name=before-reboot-YYYYMMDD` + `/export file=...`
2. কম ব্যবহারের সময়ে (রাত) করুন — সব hotspot session drop হবে, user-কে আবার login করতে হবে।
3. Soft reboot (`/system reboot`) যথেষ্ট; power cycle-এর সুবিধা শুধু PHY re-negotiation।
4. উঠে আসার পর যাচাই:
   ```rsc
   /interface ethernet print detail where name=ether13   ; speed 1Gbps হয়েছে কি?
   /interface print where name~"ether13|hs_vlan|P2P_Dhaka"
   /ip hotspot active print
   /system resource print
   ```
5. ৩০-৬০ মিনিট পরে আবার দেখুন slow ফিরেছে কি — ফিরলে বুঝবেন এটা stuck-state না, structural।

## ৫. আসল fix (structural, backup + confirm সাপেক্ষে)

1. RADIUS/billing-এ যাচাই: 30M/30M-ই বিক্রি করা প্যাকেজ কিনা।
2. per-user queue `default-small` → `hotspot-default` / `pcq-download-default` (RADIUS rate-limit string বা queue tree দিয়ে)।
3. `hs_vlan`-এ aggregate PCQ shaper (~90M) — যাতে ৪ জন মিলে ১০০M পোর্ট oversubscribe না করে।
4. `ether13` ১ Gbps-এ তুলুন (cable/patch/port) — এখনো 100 Mbps-এ আছে।
5. `addresses-per-mac=1` (বা RADIUS `shared-users=1`) দিয়ে একই ডিভাইসের duplicate session বন্ধ।
6. `keepalive-timeout` সেট করুন (যেমন 2m) যাতে dead session ১ ঘণ্টা জায়গা না ধরে।

---

### 50013 প্রসঙ্গে (মনে আছে)
`vpn.torongo.app:50013` = `STC1-f977d25d-...` RB5009UG+S+, ROS 7.20.7, hotspot3–6 (ether3–6)।
ওখানে user-রা লগইন ছাড়াই নেট পাচ্ছিল কারণ: (১) `/system device-mode` এ `mode=home`, `hotspot=false`
→ চারটি hotspot server-ই `invalid`, (২) ether3–6 `bridge-lan`-এর slave → DHCP/hotspot চলত না,
ক্লায়েন্ট `192.168.88.x` পেয়ে bridge হয়ে সরাসরি NAT-তে নেট পেত।
সমাধান ছিল: reset button + reboot (device-mode-এ hotspot=yes করার জন্য RouterOS বাধ্য করে) **এবং**
পরে config ঠিক করা (bridge detach, প্রতি পোর্টে আলাদা /24, আলাদা pool, HS-TTL disable করা)।
অর্থাৎ **reboot একা কিছু ঠিক করেনি** — reboot ছিল device-mode apply করার বাধ্যতামূলক ধাপ; আসল কাজ config-এ।
