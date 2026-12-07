# RADIUS status report — `vpn.torongo.app:50009`

- **Router:** `Mikroitk1-05b71e65-ddf5-449d-a86e-634cf0849557` · CCR1009-7G-1C-1S+ · RouterOS **7.24.6 long-term**
- **Captured:** 2026-12-08 · **read-only — কোনো পরিবর্তন করা হয়নি**

---

## ১. সংক্ষিপ্ত উত্তর

> **হ্যাঁ — ছয়টি HotSpot server-ই RADIUS-এ on।**
> সব server যে profile ব্যবহার করে, তার `use-radius=true`, `radius-accounting=true`, `radius-interim-update=5m`।

তবে লাইভ session-এর মধ্যে **৩০৮টি RADIUS-এ authenticated, ১৮৩টি local user-এ authenticated** — অর্থাৎ RADIUS চালু থাকলেও কিছু client local user (TNR profile) দিয়ে login করছে।

---

## ২. Per-server RADIUS coverage

| HotSpot server | Interface | Profile | use-radius | radius-accounting | interim-update | Live session (RADIUS / Local) |
|---|---|---|---|---|---|---|
| hotspot1 | ether1-bansar | hsprof3 | ✅ true | ✅ true | 5m | 55 / 39 |
| hs-ether2-saleh | ether2-saleh | hsprof4 | ✅ true | ✅ true | 5m | 107 / 56 |
| hs-ether3-jahrany | ether3-jahrany | hsprof5 | ✅ true | ✅ true | 5m | 88 / 47 |
| hs-ether4-olt sehzad | ether4-olt sehzad | hsprof6 | ✅ true | ✅ true | 5m | 25 / 14 |
| hs-ether5-wave bansar | ether5-wave bansar | hsprof7 | ✅ true | ✅ true | 5m | 33 / 27 |
| hs-ether6 | ether6 (link down) | hsprof8 | ✅ true | ✅ true | 5m | — (session নেই) |

**সব profile-এ:** `nas-port-type=wireless-802.11`, `login-by=mac,cookie,http-pap,mac-cookie`, `mac-auth-mode=mac-as-username-and-password`, `http-cookie-lifetime=3d`।

---

## ৩. RADIUS server তালিকা (`/radius`)

| # | Address | Service | Ports (auth/acct) | Timeout | Disabled | মন্তব্য |
|---|---|---|---|---|---|---|
| 1 | `192.168.1.2` | hotspot | 1812 / 1813 | 300ms | **true (বন্ধ)** | পুরনো/local entry, default দুর্বল secret |
| 2 | `188.42.81.135` | login,hotspot | **2812 / 2813** | 3s | false (চালু) | **Torongo RADIUS Cloud** |

- সক্রিয় RADIUS = **`188.42.81.135`** (Torongo cloud)।
- `require-message-auth=yes-for-request-resp` → Message-Authenticator যাচাই চালু (নিরাপত্তার জন্য ভালো)।
- `protocol=udp`, `accounting-backup=false`।

### Disconnect / CoA (RADIUS থেকে logout)

| আইটেম | মান |
|---|---|
| `/radius/incoming` | `accept=true`, **port 4799** |
| firewall | `input accept udp dst-port=4799` — comment: `Allow Torongo RADIUS PoD` |

অর্থাৎ ক্লাউড থেকে forced logout (PoD/CoA) কাজ করার পথ খোলা আছে।

---

## ৪. লাইভ প্রমাণ (2026-12-08)

| মেট্রিক | মান |
|---|---|
| মোট active session | **491** |
| RADIUS-authenticated (`radius=true`) | **308** |
| Local-user authenticated (`radius=false`) | **183** |
| HotSpot host entry | 643 |
| DHCP lease | 1,882 |

- **RADIUS কাজ করছে** — ৩০৮টি session-এ `radius=true` (auth + accounting)।
- RADIUS-সংক্রান্ত কোনো error log পাওয়া যায়নি।
- `188.42.81.135`-এ ICMP ping-এর reply আসেনি (0/3) — সম্ভবত ICMP block; UDP 2812/2813 auth কাজ করছে বলে ধরা যায়।

---

## ৫. Local user (fallback)

| আইটেম | মান |
|---|---|
| Local hotspot user | **490** |
| Profile বিতরণ | `TNR` = 489, `default` = 1 |
| User profile `shared-users` | 1 (single session) |

- এই local user-গুলো RADIUS bypass করে login করে → ওই session-গুলো cloud-এ accounting হয় না, `radius=false` দেখায়।
- log-এ দেখা যায়: `logged in by mac-cookie` / `http-pap`, একটি case-এ `login failed: no more sessions are allowed for user` (shared-users=1 এর কারণে)।

---

## ৬. পর্যবেক্ষণ ও ঝুঁকি

| # | পর্যবেক্ষণ | প্রভাব |
|---|---|---|
| 1 | `192.168.1.2` RADIUS entry বন্ধ আছে কিন্তু মুছে ফেলা হয়নি, secret দুর্বল | ভুলে চালু করলে auth conflict হতে পারে |
| 2 | ৪৯০টি local user RADIUS bypass করে | cloud-এ ওই user-দের accounting/limit নেই |
| 3 | ether6 link down → ওই port-এর RADIUS config অপরীক্ষিত (live session 0) | কেবল লাগালে যাচাই করা দরকার |
| 4 | একাধিক duplicate masquerade rule (আগের রিপোর্টে) | RADIUS-এর সাথে সম্পর্ক নেই |
| 5 | `require-message-auth` চালু | ভালো; তবে RADIUS server-এও সমর্থন থাকতে হবে (কাজ করছে) |

---

## ৭. উপসংহার

| প্রশ্ন | উত্তর |
|---|---|
| সব hotspot server-এ RADIUS on? | **হ্যাঁ — ৬/৬** (`use-radius=true`, `radius-accounting=true`) |
| কোন RADIUS server সক্রিয়? | `188.42.81.135:2812/2813` (Torongo cloud) |
| RADIUS বাস্তবে কাজ করছে? | **হ্যাঁ** — ৩০৮/৪৯১ session RADIUS-authenticated |
| CoA/PoD (forced logout) পথ? | হ্যাঁ — UDP 4799 accept |
| কোনো পরিবর্তন করা হয়েছে? | **না — read-only** |

> এই রিপোর্টে কোনো কনফিগারেশন বদলানো হয়নি।
