# WhatsApp Tunnel Script Generator (Mumbai VPN)

কাস্টমারের MikroTik রাউটারের জন্য **রেডি RouterOS স্ক্রিপ্ট** বানানোর ছোট টুল।
শুধু **VPN user + password** বসিয়ে দিলেই সম্পূর্ণ `.rsc` স্ক্রিপ্ট তৈরি হয় — কপি বা
ডাউনলোড করে Winbox → New Terminal-এ পেস্ট করলেই SSTP টানেল সেট।

## কীভাবে চালাবেন

1. `index.html` ফাইলে **ডাবল-ক্লিক** করুন (কোনো ইনস্টল/সার্ভার লাগে না)।
2. **VPN Username** দিন, যেমন `Tunnel-VPN-007`
3. **VPN Password** দিন (`credentials.txt` থেকে) — "দেখান" বোতামে দেখা যায়
4. স্ক্রিপ্ট সাথে সাথে তৈরি হবে → **কপি** বা **ডাউনলোড .rsc**
5. কাস্টমার রাউটারে Winbox → **New Terminal** → পেস্ট → Enter
6. ~৮ সেকেন্ড পর শেষ লাইনে `RESULT: TUNNEL UP - WhatsApp VPN ready` দেখবেন

> সব কিছু ব্রাউজারেই চলে। পাসওয়ার্ড কোথাও সেভ, লগ বা পাঠানো হয় না।

## এই স্ক্রিপ্ট যা সেট করে

| অংশ | কাজ |
|---|---|
| SSTP client | `m-vpn.torongo.app:443`, certificate check off |
| WA route | Meta/WhatsApp (AS32934) ৩৪টি CIDR → টানেল দিয়ে |
| NAT | LAN → টানেল masquerade |
| Firewall | WhatsApp allow rule, drop rule-এর **আগে** অটো বসে |
| MSS clamp | 1360 — বড় প্যাকেটে কানেকশন আটকাবে না |
| Re-run | একই রাউটারে আবার পেস্ট করলে duplicate হয় না |

## ফাইল

| ফাইল | কাজ |
|---|---|
| `index.html` | UI, CSS আর RouterOS script template |
| `script.js` | জেনারেশন, কপি, ডাউনলোড, ভ্যালিডেশন |

## নোট

- **RouterOS 7.x**-এ টেস্ট করা (7.15 / 7.20)। 6.x-ও কাজ করার কথা, তবে টেস্ট করা হয়নি।
- Server DNS না resolve করলে Advanced-এ `45.79.121.156` দিন।
- **Mumbai সার্ভারে এই স্ক্রিপ্ট চালাবেন না** — এটা ক্লায়েন্ট রাউটারের জন্য।
- জেনারেট হওয়া স্ক্রিপ্টে কোনো কমেন্ট থাকে না — শুধু কমান্ড, সরাসরি পেস্ট করার জন্য।
- জেনারেটরের আউটপুট `41-client-mumbai-tunnel.rsc`-এর (টেস্ট করা) বডির সাথে
  byte-identical — শুধু user/pass/server বসানো হয়।

## রোলব্যাক

সব মুছতে চাইলে রাউটারের টার্মিনালে:

```rsc
/interface sstp-client remove [find where name="wa-mumbai"]
/ip route remove [find where comment="wa-mumbai"]
/ip firewall nat remove [find where comment="wa-mumbai"]
/ip firewall filter remove [find where comment="wa-mumbai"]
/ip firewall mangle remove [find where comment="wa-mumbai"]
/ip firewall address-list remove [find where list="wa_dst_mum"]
```
