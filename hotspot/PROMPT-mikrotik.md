# MikroTik / Torongo — কাজ দেওয়ার টেমপ্লেট

কপি করে পেস্ট করলেই হবে। `<...>` এর জায়গায় নিজের তথ্য বসান।

---

## ১. শুধু চেক + রিপোর্ট (কোনো change না)

```
Torongo API mode — MikroTik access:
Host: vpn.torongo.app
API port: 50006
User: Torongo@2026
Pass: Torongo@2026

Problem: <সমস্যা>

কাজ: শুধু check করে report দাও — কোনো change করবে না।
রিপোর্টে থাকবে: ডিভাইস/টপোলজি, hotspot config, কী কী ভুল আছে, কারণ (priority অনুযায়ী),
প্রমাণ (log/config), আর fix করার জন্য কী কী করতে হবে।
```

## ২. অপারেশন (ঠিক করা)

```
Operation koro — উপরের রিপোর্টের fix গুলো apply করো।

Rules:
- আগে backup নাও (config snapshot)
- একটার পর একটা apply করে verify করো
- router reboot করবে না (unless আমি বলি)
- যা router থেকে করা যায় না (file upload / panel setting) আলাদা করে বলো
- শেষে before/after টেবিল + verification দেখাও
```

## ৩. ফুল সাইকেল (এক মেসেজে)

```
Torongo API mode — MikroTik access:
Host: vpn.torongo.app | Port: 50006 | User: Torongo@2026 | Pass: Torongo@2026

Problem: <সমস্যা>

ধাপ ১: check করে report দাও, কোনো change না।
ধাপ ২: আমি "operation" বললে fix apply করো + verify করো।
```

## ৪. RADIUS মোড

```
Torongo RADIUS mode — MikroTik access:
Host: vpn.torongo.app | Port: 50006 | User: Torongo@2026 | Pass: Torongo@2026

RADIUS: server 3.104.78.238 | secret <panel secret> | auth 2812 | acct 2813 | CoA 4790

Problem: <সমস্যা>

আগে report দাও (RADIUS/profile/CoA/firewall/walled-garden), তারপর আমার "operation" কথার পরে fix করো।
```

## ৫. Tether Guard (hotspot share বন্ধ) — নতুন রাউটারে বসানো

```
Tether Guard apply koro — MikroTik access:
Host: <host>
API port: <port>
User: <user>
Pass: <pass>

Hotspot interface: <bridge-hotspot / hs_vlan / ...>   (না জানলে তুমি খুঁজে বের করো)
মোড: API মোড (Torongo panel) — RADIUS নেই

কাজ:
1. আগে read-only report: hotspot server/interface, addresses-per-mac, shared-users,
   login-by, IPv6, বর্তমান mangle
2. backup নাও
3. Tether Guard বসাও — chain=prerouting, in-interface=<hotspot iface>:
   DHCP accept (udp 67,68) → ttl64 accept → ttl128 accept → drop  (এই ক্রমে)
   RouterOS 7: ttl=equal:64 / ttl=equal:128 | RouterOS 6: ttl=64 / ttl=128
4. IPv6 বন্ধ (disable-ipv6=yes)
5. addresses-per-mac=1, shared-users=1 নিশ্চিত করো
6. verify: /ip firewall mangle print stats → drop counter বাড়ছে কি না
7. before/after টেবিল + টেস্টের নিয়ম দাও
```

---

## ছোট কম্যান্ড

| কম্যান্ড | কাজ |
|---|---|
| `check koro, report dao` | read-only probe + report |
| `operation koro` | fix apply + verify |
| `resolve koro` | সমস্যা শেষ না হওয়া পর্যন্ত চেষ্টা |
| `rollback` | backup থেকে ফেরত |
| `loginlock` | R-net login page locked record |
| `asthalock` | Astha AP/hardware record |

## রিপোর্ট নিখুঁত করতে যা দিলে ভালো

- কোন ডিভাইসে সমস্যা (AP / router / phone model)
- কখন হয় (connect করার পর / login-এর পর)
- স্ক্রিনশট (login page / error)
- একই সমস্যা browser-এ আছে কি না
