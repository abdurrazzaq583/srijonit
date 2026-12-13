# Slot 50008 — Hotspot login page fix প্রয়োগ (CCR1036 / Sarker)

তারিখ: 2026-12-13 · ধরন: **config change (user অনুমোদিত — "thik kore daw")**
ডিভাইস: `Sarker-ca9661ed-dfaf-4cf0-9c93-ab07e84ea9f3` · CCR1036-8G-2S+ · ROS 7.24.6 long-term
প্রবেশ: `38.60.235.19:50008` (API)
পূর্ববর্তী diagnosis: `hotspot-login-page-2026-12-13.md`

---

## ১. কী কী বদলানো হলো

| # | কী | আগে | এখন | কেন |
|---|---|---|---|---|
| ১ | `/ip dhcp-server network` `192.168.48.0/20` | `dns-none=true` (**কোনো DNS নেই**) | `dns-server=192.168.56.80` | ক্লায়েন্ট `wifi.login` resolve করতে পারত না |
| ২ | `hotspot profile hsprof2` `login-by` | `mac,cookie,http-pap,mac-cookie` | `cookie,http-pap,mac-cookie` | `mac` আগে থাকায় ডিভাইস auto-MAC-login খেয়ে error পাতা পেত, ফর্ম দেখত না |
| ৩ | `hotspot profile hsprof2` `dns-name` | `wifi.login` | **খালি** (IP-ভিত্তিক redirect) | portal এখন `http://192.168.56.80/login`-এ যাবে → DNS ছাড়াও পেজ খুলবে |
| ৪ | RADIUS `35.154.245.13` | — | `disabled=true` (আগেই কেউ disable করেছেন) | 100% unreachable, প্রতি login-এ ৫s দেরি করাত |
| ৫ | DHCP lease (৪টি) | — | remove (force re-DHCP) | পুরনো lease-এ DNS ছিল না; নতুন lease-এ DNS পাবে |

### ঠিক যে কমান্ডগুলো চালানো হয়েছে

```ros
/ip dhcp-server network set [find address=192.168.48.0/20] dns-none=no dns-server=192.168.56.80
/ip hotspot profile set hsprof2 login-by=cookie,http-pap,mac-cookie
/ip hotspot profile set hsprof2 dns-name=""
/ip dhcp-server lease remove <4টি bound lease>
```

কোনো hotspot server, filter rule, NAT rule, বা portal ফাইল **মুছে ফেলা হয়নি**।

---

## ২. Backup (আগে নেওয়া)

```
/system backup save name=pre-hsfix-2026-12-13
/export              file=pre-hsfix-2026-12-13
```

রাউটারের flash-এ আছে (credential থাকায় MEGA/Git-এ কপি করা হয়নি)।
Free HDD: 924,123,136 B (≈881 MB) — যথেষ্ট।

---

## ৩. ফলাফল (config যাচাই)

```
/ip dhcp-server network print
address=192.168.48.0/20  gateway=192.168.56.80  dns-server=192.168.56.80   ✅

/ip hotspot profile print
name=hsprof2  dns-name=""  hotspot-address=192.168.56.80
login-by=cookie,http-pap,mac-cookie                                    ✅

/ip hotspot print
name=hotspot1  proxy-status=running   (আগের মতোই সচল)                  ✅

/radius print
192.46.212.67   disabled=false                                        ✅
188.42.81.135   disabled=false                                        ✅
35.154.245.13   disabled=true   (আগেই বন্ধ ছিল)                        ✅
```

---

## ৪. এখন ক্লায়েন্ট-সাইডে যা করতে হবে (১টি কাজ)

পুরনো lease-এ DNS ছিল না, তাই ফোনকে নতুন করে DHCP নিতে হবে:

> **ফোনে Wi-Fi বন্ধ → ৫ সেকেন্ড → আবার চালু** করুন।
> অথবা browser-এ `http://192.168.56.80` খুলুন।

এরপর যা হওয়া উচিত:

1. browser → যেকোনো সাইট → **portal পেজ** আসবে (`http://192.168.56.80/login?...`)
2. username/password দিয়ে login → `authorized=true`
3. `/ip hotspot active print`-এ ইউজার দেখা যাবে

**যাচাই (আমার হাতে)**:
```
/ip hotspot host print              → authorized=true হওয়া উচিত
/ip hotspot active print            → user + uptime
/ip dhcp-server lease print         → নতুন lease
/log print where topics~"hotspot"   → "logged in" (আর "login failed: User MAC" নয়)
```

---

## ৫. এখনো বাকি (ঐচ্ছিক, পরে)

| ইস্যু | সমাধান |
|---|---|
| `/certificate print` = **০টি**, `HTTPS=false` | HTTPS portal চাইলে certificate import + profile-এ https enable |
| walled-garden-এ `connectivitycheck.gstatic.com`, `clients3.google.com`, `captive.apple.com` allow (কেউ 16:55-এ যোগ করেছেন) | এগুলো allow করলে ফোন "internet আছে" ভেবে portal prompt দেখায় না — দরকার হলে সরানো ভালো |
| ARP-এ `192.168.68.1`, `10.44.77.253`, লগে `100.x` CGNAT | `VLAN-H-901`-এর L2 scope যাচাই — উপরের নেটওয়ার্কের DHCP এখানে ঢুকছে কিনা দেখা দরকার |
| `login.html` (50 KB) বাইরের CDN থেকে asset আনে কিনা | আনলে সেই host গুলো walled-garden-এ allow করতে হবে, নাহলে পেজ সাদা দেখাবে |

---

## ৬. Rollback (সম্পূর্ণ)

```ros
/ip dhcp-server network set [find address=192.168.48.0/20] dns-none=yes dns-server=""
/ip hotspot profile set hsprof2 login-by=mac,cookie,http-pap,mac-cookie
/ip hotspot profile set hsprof2 dns-name=wifi.login
```

সম্পূর্ণ পূর্বাবস্থা: `/system backup load name=pre-hsfix-2026-12-13`

---

## ৭. নোট

- কোনো password এই ফাইলে নেই।
- `wifinet-10036` / `TNRVoice` — স্পর্শ করা হয়নি।
- অন্য স্লট/সার্ভিস অপরিবর্তিত।
