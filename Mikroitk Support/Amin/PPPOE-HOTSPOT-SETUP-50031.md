# Support Report — Slot 50031 · Hotspot + PPPoE Server & LAN Bridge (3-10) Setup

**Device:** MikroTik RB4011iGS+ · RouterOS **7.25.3** (ARM)
**Access:** RouterOS API `vpn.torongo.app:50031` (user `torongo_amin`)
**Date:** 2026-12-26 · **স্ট্যাটাস: সফলভাবে সম্পন্ন ও লাইভ ভেরিফাইড ✅**

---

## ১. যা যা সেটআপ করা হলো

### ক. WAN কনফিগারেশন (Ether1 & Ether2)
- **`ether1 WAN`** এবং **`ether2`** দুটোকেই Interface List **`WAN`**-এ যুক্ত করা হয়েছে।
- NAT-এ `out-interface-list=WAN` masquerade rule চালু করা হয়েছে, যাতে ether1 বা ether2 যেকোনো WAN দিয়ে ইন্টারনেট বের হতে পারে।

### খ. LAN Bridge (Ether3 to Ether10)
- `LAN bridge 3-10`-এ আগে **ether8 বাদ ছিল** (মাত্র ৭টি পোর্ট ছিল)।
- এখন **ether3, ether4, ether5, ether6, ether7, ether8, ether9, ether10 — সব ৮টি পোর্ট `LAN bridge 3-10`-এর মেম্বার** হিসেবে পুরোপুরি কনফিগার করা হয়েছে।

### গ. Hotspot Server ও MAC-Cookie Auto-Login Fix
- `HOTSPOT` সার্ভার `LAN bridge 3-10`-এ সচল রয়েছে (IP: `20.20.20.1/24`, Pool: `hs-pool-13` `20.20.20.2-254`, Profile: `default`, Torongo RADIUS সহ)।
- **MAC-Cookie চালু:** `/ip hotspot user profile default` এ `add-mac-cookie=yes` এবং `mac-cookie-timeout=3d` (৩ দিন) সেট করা হয়েছে।
- **ফলাফল:** ইউজার একবার লগইন করার পর ৩ দিন পর্যন্ত ওয়াইফাই থেকে বিচ্ছিন্ন হয়ে বাইরে গিয়ে ফিরে এলেও আর বারবার লগইন পেজ আসবে না — সরাসরি অটো কানেক্ট হয়ে নেট পাবে।

### ঘ. PPPoE Server + Pool
- **PPPoE Server Name:** `PPPOE SERVER`
- **Interface:** `LAN bridge 3-10`
- **PPPoE Client Pool:** `PPOE POOL` (`30.30.30.2-30.30.30.254`)
- **PPPoE Gateway/Local Address:** `30.30.30.1`

### ঙ. ৫টি ব্যান্ডউইথ প্রোফাইল (`/ppp profile`)

| Profile Name | Rate Limit (rx/tx) | Local IP | Remote Pool | DNS |
|---|---|---|---|---|
| `50MB` | `50M/50M` | `30.30.30.1` | `PPOE POOL` | `8.8.8.8, 1.1.1.1` |
| `100MB` | `100M/100M` | `30.30.30.1` | `PPOE POOL` | `8.8.8.8, 1.1.1.1` |
| `200MB` | `200M/200M` | `30.30.30.1` | `PPOE POOL` | `8.8.8.8, 1.1.1.1` |
| `300MB` | `300M/300M` | `30.30.30.1` | `PPOE POOL` | `8.8.8.8, 1.1.1.1` |
| `500MB` | `500M/500M` | `30.30.30.1` | `PPOE POOL` | `8.8.8.8, 1.1.1.1` |

### চ. প্রতিটি প্যাকেজে ৩টি করে PPPoE ইউজার (Password: `123456`)

| Package / Profile | User 1 | User 2 | User 3 | Password (সকলের) |
|---|---|---|---|---|
| **50MB** | `user50-1` | `user50-2` | `user50-3` | `123456` |
| **100MB** | `user100-1` | `user100-2` | `user100-3` | `123456` |
| **200MB** | `user200-1` | `user200-2` | `user200-3` | `123456` |
| **300MB** | `user300-1` | `user300-2` | `user300-3` | `123456` |
| **500MB** | `user500-1` | `user500-2` | `user500-3` | `123456` |

*(বিদ্যমান পুরোনো ইউজার `sobuj`, `tplink`, `saiful` অক্ষত রাখা হয়েছে যাতে কারো সংযোগ না কাটে।)*

---

## ২. লাইভ ভেরিফিকেশন ফলাফল

1. `/interface bridge port print` → ether3, ether4, ether5, ether6, ether7, ether8, ether9, ether10 সব `LAN bridge 3-10`-এ সচল।
2. `/interface pppoe-server server print` → `PPPOE SERVER` on `LAN bridge 3-10` (`invalid=false`).
3. `/ppp profile print` → 50MB, 100MB, 200MB, 300MB, 500MB রেট-লিমিট সহ সক্রিয়।
4. `/ppp secret print` → ১৫টি নতুন ইউজার সঠিক প্রোফাইলে যুক্ত।
5. `/ip hotspot user profile print` → `add-mac-cookie=true`, `mac-cookie-timeout=3d` ভেরিফাইড।
6. `/ip firewall nat print` → Hotspot, PPPoE ও WAN interface-list এর জন্য masquerade সচল।
7. রাউটারে ব্যাকআপ ও এক্সপোর্ট ফাইল সংরক্ষিত: `before-pppoe-setup-2026-12-26` এবং `post-pppoe-setup-2026-12-26`।
