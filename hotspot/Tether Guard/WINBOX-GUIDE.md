# Winbox দিয়ে হাতে বসানোর guideline — Tether Guard (HS-TTL)

> যা লাগবে: রাউটারের **hotspot interface**-এর নাম (Winbox → **Interfaces** → যে interface-এ hotspot চলে)।
> শুরু করার আগে: **Files** → **Backup** → name = `before-ttlguard` → Backup।
> আর **New Terminal** খুলে রাখো (যাচাই করার জন্য)।

---

## ধাপ ০ — আগে দেখে নাও (৩টা জিনিস)

| দেখো | কোথায় | কেন |
|---|---|---|
| hotspot interface নাম | **IP → Hotspot → Servers** → `Interface` কলাম | ভুল interface দিলে guard কাজ করবে না |
| ROS ভার্সন | **New Terminal** → `/system resource print` | 7 হলে পথ A, 6 হলে পথ B |
| prerouting-এ আগের rule | **IP → Firewall → Mangle** → Chain = `prerouting` | আমাদের rule ওগুলোর **উপরে** থাকতে হবে |

**কোন পথ বাছবে:**

- **ROS 7** → পথ A (শুধু Mangle)
- **ROS 6** → পথ B (Mangle + Filter) — কারণ ROS 6-এ `mangle`-এ `drop` নেই, আর `filter`-এর TTL ম্যাচার কাজ করে না

---

## পথ A — ROS 7 (Mangle)

মেনু: **IP → Firewall → Mangle** → `+` বাটন (Add New)

প্রতিটা rule-এর জন্য নিচের ৩টা ট্যাব ভরো:

### ১) DHCP allow
- **General:** Chain = `prerouting` · In. Interface = `<তোমার hotspot iface>` · Protocol = `udp` · Dst. Port = `67,68`
- **Action:** Action = `accept`
- **Comment:** `HS-TTL: DHCP allow`

### ২) TTL 64 allow
- **General:** Chain = `prerouting` · In. Interface = `<hotspot iface>`
- **Extra:** TTL = **equal** → `64`
- **Action:** Action = `accept`
- **Comment:** `HS-TTL: ttl64 allow`

### ৩) TTL 128 allow
- একই, শুধু **Extra → TTL = equal 128** · Comment = `HS-TTL: ttl128 allow`

### ৪) TTL 1 allow
- **Extra → TTL = equal 1** · Action = `accept` · Comment = `HS-TTL: ttl1 allow`

### ৫) TTL 255 allow
- **Extra → TTL = equal 255** · Action = `accept` · Comment = `HS-TTL: ttl255 allow`

### ৬) DROP (আসল ব্লক)
- **General:** Chain = `prerouting` · In. Interface = `<hotspot iface>` · **TTL খালি রাখো**
- **Action:** Action = **`drop`**
- **Comment:** `HS-TTL: DROP tethered`

### ক্রম ঠিক করো
Mangle লিস্টে ছয়টা rule সিলেক্ট করে **Move up** চাপো যাতে ক্রম হয়:

```
DHCP allow → ttl64 → ttl128 → ttl1 → ttl255 → DROP
```

> Winbox-এ TTL ফিল্ডটা **Extra** ট্যাবে থাকে (General-এ নয়) — এটাই সবচেয়ে বেশি ভুল হয়।

---

## পথ B — ROS 6 (Mangle + Filter)

### ধাপ ১ — Mangle-এ চেক-চেইন
মেনু: **IP → Firewall → Mangle** → `+`

| # | Chain | In. Interface | অন্য ফিল্ড | Action | Comment |
|---|---|---|---|---|---|
| 1 | `prerouting` | `<hotspot iface>` | — | **jump** → Jump Target = `HS-TTL-CHECK` | `HS-TTL: check` |
| 2 | `HS-TTL-CHECK` | — | Src. Address List = `HS-TTL-BLOCKED` | **return** | `HS-TTL: already blocked` |
| 3 | `HS-TTL-CHECK` | — | Protocol = `udp`, Dst. Port = `67,68` | **return** | `HS-TTL: DHCP allow` |
| 4 | `HS-TTL-CHECK` | — | **Extra → TTL = equal 64** | **return** | `HS-TTL: ttl64 allow` |
| 5 | `HS-TTL-CHECK` | — | Extra → TTL = equal 128 | **return** | `HS-TTL: ttl128 allow` |
| 6 | `HS-TTL-CHECK` | — | Extra → TTL = equal 1 | **return** | `HS-TTL: ttl1 allow` |
| 7 | `HS-TTL-CHECK` | — | Extra → TTL = equal 255 | **return** | `HS-TTL: ttl255 allow` |
| 8 | `HS-TTL-CHECK` | — | Action = **add src to address list** · Address List = `HS-TTL-BLOCKED` · Timeout = `00:05:00` | — | `HS-TTL: mark tethered` |

> Chain ফিল্ডে নতুন নাম (`HS-TTL-CHECK`) হাতে টাইপ করলেই চেইন তৈরি হয়ে যাবে।

### ধাপ ২ — Filter-এ আসল drop
মেনু: **IP → Firewall → Filter Rules** → `+` (Chain = `forward`)

- **General:** Chain = `forward` · In. Interface = `<hotspot iface>` · **Src. Address List = `HS-TTL-BLOCKED`**
- **Action:** Action = **`drop`**
- **Comment:** `HS-TTL: DROP tethered`

**এরপর এই drop rule-টা উপরে তুলে দাও** (`Move up`) — যাতে `accept established/related` বা accept-all rule-এর **আগে** পড়ে।

---

## ধাপ ৩ — যাচাই (২ মিনিট পর)

**New Terminal** এ:

```
/ip firewall mangle print where comment~"HS-TTL"
/ip firewall filter print where comment~"HS-TTL"
/ip firewall address-list print where list="HS-TTL-BLOCKED"
```

সঠিক হলে:

| কী দেখবে | মানে |
|---|---|
| `ttl64 allow` এর **Packets বাড়ছে** | কাজ করছে ✅ |
| `DROP tethered` এর packet **0** | এখন কেউ share করছে না (স্বাভাবিক) |
| blocked list **খালি** | কোনো বৈধ ইউজার পড়েনি |

Winbox-এও একই জিনিস **Packet** কলামে (মাঝের বাটনে refresh) বারবার refresh দিয়ে দেখা যায়।

**টেস্ট করার সহজ উপায়:** একটা ফোনের hotspot চালু করে পাশে আরেকটা ফোন/ল্যাপটপ লাগালে (tethering) পরের ৫ মিনিটে blocked list-এ ওই IP উঠবে এবং ইন্টারনেট বন্ধ হবে।

---

## ধাপ ৪ — সমস্যা হলে ফেরানো

- **New Terminal:** `/import file-name=3-remove.rsc` (এই ফোল্ডারের ফাইল রাউটারে আপলোড করে)
- অথবা Winbox → **Files** → `before-ttlguard.backup` → **Restore** (রাউটার reboot হবে, তাই শেষ উপায়)

---

## ⚠️ ৫টা সতর্কতা

1. **Drop rule সবার শেষে, কিন্তু accept rule-গুলোর আগে** — ক্রম উল্টে গেলে হয় কিছুই ব্লক হবে না, নয়তো সব ব্লক হবে।
2. `ttl=equal:64` না নিলে শুধু `64` ট্রাই করো।
3. **TTL range দেওয়া যায় না** (`2-63` সাপোর্ট নেই) — তাই এক-একটা value আলাদা rule।
4. একাধিক hotspot interface থাকলে **প্রতি interface-এর জন্য আলাদা সেট** (অথবা `in-interface-list` ব্যবহার করো)।
5. **IPv6 বন্ধ করো না** — ব্যবহার হলে IPv6 দিয়ে ট্রাফিক guard এড়িয়ে যাবে; এটা আলাদা ভাবে দেখতে হবে।
