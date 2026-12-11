# 50014 (MD SHARIF) — পুরোনো subnet address মুছে ফেলা

- **তারিখ/সময়:** ২০২৬-১২-১২, রাউটার ঘড়ি ~০২:১৫ (Asia/Dhaka)
- **রাউটার:** RB1100AHx2 · RouterOS 6.49.24 · uptime 3h 45m (রিবুট হয়নি)
- **ব্যাকআপ (মুছার আগে):** `before-del-old-subnets-2026-12-12.backup`

---

## ১. যা মুছেছে (৩টি address)

| Address | Interface | আগের অবস্থা | ফল |
|---|---|---|---|
| `10.5.50.1/24` | `hs_vlan` | address ইতিমধ্যে **disabled** | ✅ removed |
| `10.5.62.1/24` | `ether2` | interface **down** (`running=false`) | ✅ removed |
| `10.5.63.1/24` | `ether4` | interface **down** (`running=false`) | ✅ removed |

> `Hotspot1`-এর `10.5.61.1/24` **অক্ষত** — কিছুই বদলানো হয়নি।

---

## ২. যাচাই (live, মুছার পরে)

| বিষয় | ফল |
|---|---|
| `10.5.61.1/24` on `hs_vlan` | ✅ আছে (`invalid=false`) |
| `Hotspot1` সার্ভার | ✅ চলমান (`disabled=false`) |
| Connected route `10.5.61.0/24` | ✅ active |
| `10.5.62.0/24`, `10.5.63.0/24` route | ✅ চলে গেছে |
| Hotspot cookie | ✅ **৩টি অক্ষত** (expiry কমছেই, মুছেনি) |
| Active user | ০ (আগেও ছিল ০) |
| Uptime | 3h 45m — রিবুট হয়নি |

---

## ৩. যা এখনো আছে (আপনি বলেননি, তাই মুছিনি)

এই subnet-গুলোর সাথে যুক্ত কিছু অবশিষ্ট কনফিগ আছে — এখন এগুলো "dead reference", ক্ষতি করে না:

| ধরন | আইটেম |
|---|---|
| Pool | `hs-pool-15` (10.5.50.x), `ether2-hs-pool` (10.5.62.x), `ether4-hs-pool` (10.5.63.x) |
| DHCP server | `dhcp1` (disabled), `dhcp2` / `dhcp3` (invalid) |
| NAT srcnat | `10.5.50.0/24`, `10.5.62.0/24`, `10.5.63.0/24` masquerade (৩+২ রুল) |
| Mangle | `10.5.50.0/24`, `10.5.62.0/24`, `10.5.63.0/24` mark-routing (৩ রুল) |

চাইলে এগুলোও পরিষ্কার করে দিতে পারি — শুধু বলুন।

---

## ৪. ফেরানো (rollback)

- Winbox → Files → `before-del-old-subnets-2026-12-12.backup` → Restore (রিবুট হবে, সবাই ডিসকানেক্ট হবে), অথবা
- দরকার হলে address তিনটি আবার add করা যাবে।

---

*কোনো পাসওয়ার্ড এই ফাইলে নেই। Hotspot1 ও তার ইউজার/কুকি অক্ষত।*
