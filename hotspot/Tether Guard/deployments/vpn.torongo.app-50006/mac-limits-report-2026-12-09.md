# Per-MAC limits report — `vpn.torongo.app:50006`

- **Router:** `Mikroitk_Zim-335c6211…` · RB1100AHx2 · RouterOS **6.49.18 long-term**
- **Hotspot:** `hotspot1` · `hs_vlan` (VLAN 600) · `10.5.50.0/24`
- **সময়:** 2026-12-09 (Asia/Dhaka) · **read-only — কোনো স্থায়ী পরিবর্তন করা হয়নি**
- (শুধু যাচাইয়ের জন্য একটি temporary probe profile বানিয়ে আবার মুছে ফেলা হয়েছে)

---

## ১. সবচেয়ে গুরুত্বপূর্ণ কথা

> **MikroTik-এ "Session per MAC" নামে আলাদা কোনো প্যারামিটার নেই।**
> যা আছে তা হলো দুটি:
>
> 1. **`addresses-per-mac`** — `/ip hotspot` (Server) → এক MAC সর্বোচ্চ কতটি **IP** নিতে পারবে।
>    একটি IP = একটি session slot, তাই কার্যত এটাই **"session per MAC"**।
> 2. **`shared-users`** — `/ip hotspot/user/profile` → এক **username** সর্বোচ্চ কতটি device-এ একসাথে login করতে পারবে। `0` = **unlimited**।

তাই —

| আপনি যা চান | যে setting বদলাতে হবে |
|---|---|
| ১ MAC-এ সর্বোচ্চ **N** session | `addresses-per-mac = N` |
| ১ MAC-এ **unlimited** session | `addresses-per-mac = 0` |
| ১ username সর্বোচ্চ **N** device | `shared-users = N` |
| ১ username **unlimited** device | `shared-users = 0` |

---

## ২. আপনার তিনটি চাওয়ার মধ্যে একটি বিরোধ আছে

আপনি বলেছেন: **Shared user = 1 (রাখতে হবে), Address per MAC = 3, Session per MAC = unlimited**

| Setting | মান | ফলাফল |
|---|---|---|
| `shared-users` | 1 | এক username = **১ session** (২য় device-এ `no more sessions are allowed for user`) |
| `addresses-per-mac` | **3** | এক MAC সর্বোচ্চ **৩টি IP** → কার্যত **৩ session** |
| "session per MAC unlimited" | — | `addresses-per-mac=3` থাকলে **অসম্ভব** — ৩টির বেশি IP পাবেই না |

👉 **`addresses-per-mac=3` আর "unlimited session per MAC" একসাথে চলতে পারে না।**
unlimited চাইলে `addresses-per-mac=0` দিতে হবে (3 নয়)।

---

## ৩. কমান্ড (যেটা চান সেটা বেছে নিন)

### ক) Session per MAC = **Unlimited** (shared-users = 1 রেখে)

```rsc
/ip hotspot set [find name=hotspot1] addresses-per-mac=0
```
- `0` = unlimited IP per MAC → কার্যত unlimited session per MAC।
- `shared-users=1` অপরিবর্তিত → এক username এখনো ১টি session।
- এক MAC-এ ২য় session পেতে হলে **আলাদা username** লাগবে।

### খ) Session per MAC = **10** (shared-users = 1 রেখে)

```rsc
/ip hotspot set [find name=hotspot1] addresses-per-mac=10
```

### গ) Session per MAC = 10 **এবং** এক username-এ ১০ device

```rsc
/ip hotspot set [find name=hotspot1] addresses-per-mac=10
/ip hotspot user profile set [find name=default] shared-users=10
```

### ঘ) সব unlimited (এক username = unlimited device)

```rsc
/ip hotspot set [find name=hotspot1] addresses-per-mac=0
/ip hotspot user profile set [find name=default] shared-users=0
```

### যাচাই

```rsc
/ip hotspot print
/ip hotspot user profile print
/ip hotspot active print
```

**Winbox-এ:** `IP → Hotspot → Server` → **Addresses Per MAC** · `IP → Hotspot → User Profiles` → **Shared Users** (0 লিখলে unlimited)

---

## ৪. এখনকার লাইভ অবস্থা

| আইটেম | মান |
|---|---|
| `hotspot1` → `addresses-per-mac` | **2** |
| user profile `default` → `shared-users` | **1** |
| `shared-users=0` এই RouterOS-এ চলে? | ✅ **হ্যাঁ** — probe-এ `"unlimited"` দেখিয়েছে |
| Active session | ৫টি |
| একই MAC-এ একাধিক session | **০টি** (প্রতিটি MAC-এ ১টি) |
| Hotspot host (IP binding) | ৬ · এক MAC-এ একাধিক IP: **নেই** |
| Cookie | ৪৬ |
| Script / Scheduler (per-MAC limit করার জন্য) | **নেই** |
| Per-session queue | প্রতিটি session-এর নিজের **২০ Mbps** dynamic queue |

অর্থাৎ এখন **১ MAC = ১ session** চলছে, `addresses-per-mac=2` শুধু ব্যাকআপ slot দিচ্ছে।

---

## ৫. ⚠️ বড় সতর্কতা — bandwidth গুণ হয়ে যাবে

প্রতিটি **session**-এর জন্য আলাদা simple queue তৈরি হয়, প্রতিটি **২০ Mbps**:

| Session per MAC | সর্বোচ্চ speed (এক MAC থেকে) |
|---|---|
| 1 | ২০ Mbps |
| 3 | **৬০ Mbps** (৩ × ২০) |
| 10 | **২০০ Mbps** (১০ × ২০) |
| unlimited | ISP bandwidth পর্যন্ত |

- আপনার trunk `ether13` = ১ Gbps, কিন্তু **ISP-র আসল bandwidth** তার চেয়ে কম হলে unlimited session একজনের দ্বারাই পুরো link ভরে যেতে পারে।
- **Account sharing বাড়বে:** shared-users=0/unlimited করলে এক username অনেক device-এ চলবে → revenue loss।
- **RADIUS:** Torongo panel যদি "Session per MAC" দেখায়, সেটি router-এর `addresses-per-mac`-এর বেশি enforce করতে পারবে না। RADIUS চাইলে `Simultaneous-Use` দিয়ে per-username session cap করতে পারে।

---

## ৬. সুপারিশ

| লক্ষ্য | সেটিং |
|---|---|
| স্বাভাবিক (এক device, এক user) | `addresses-per-mac=2`, `shared-users=1` ← এখন যা আছে |
| একটু slack (reconnect/dual-band) | `addresses-per-mac=3`, `shared-users=1` |
| এক MAC-এ ১০ session, account share নয় | `addresses-per-mac=10`, `shared-users=1` |
| পুরো unlimited | `addresses-per-mac=0`, `shared-users=0` (⚠️ ঝুঁকি) |

**আমার পরামর্শ:** `addresses-per-mac=3` + `shared-users=1` — অর্থাৎ আপনি যা লিখেছেন তার প্রথম দুটি, কিন্তু "session per MAC unlimited" **বাদ** দিয়ে। ৩টির বেশি session দরকার হলে শুধু `addresses-per-mac` বাড়ান, `shared-users` ১-ই রাখুন (account sharing আটকাতে)।

---

## ৭. Rollback

```rsc
/ip hotspot set [find name=hotspot1] addresses-per-mac=2
/ip hotspot user profile set [find name=default] shared-users=1
```

---

## ৮. ফাইল

| ফাইল | বিবরণ |
|---|---|
| `mac-limits-report-2026-12-09.md` | এই রিপোর্ট |
| `mac-session-probe.json` | লাইভ probe ডেটা (sanitized) |

**Runtime:** `C:\Users\HJ\AppData\Local\opencode-runtime\ttlguard\mac-session-probe-50006.js`
