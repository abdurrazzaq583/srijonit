# Hotspot: ১ মিনিট দ্রুত তারপর স্লো/নেট যায় না — কারণ (50006/50014) - 2026-12-10 15:05 +06

Router: `Mikroitk_Zim-335c6211-daf5-4651-9f43-d001ffd7c44b` (RB1100AHx2, RouterOS 6.49.24). Checked read-only via `vpn.torongo.app:50014`.

## রিপোর্ট করা সমস্যা
"Hotspot user প্রথম connect-এর পর ~১ মিনিট খুব fast net পায়, একটু পরে net পায় না / YouTube-Facebook slow হয়; disconnect করে আবার connect করলে কিছুক্ষণ net পায়, তারপর আবার slow হয়।"

## মূল কারণ (প্রমাণসহ)

### 1) HS-TTL anti-tether rule (সবচেয়ে বেশি এই symptom-এর সাথে মেলে)
Mangle (prerouting, in-interface=`hs_vlan`):
- `HS-TTL: check` -> jump to `HS-TTL-CHECK`
- allow/return: TTL == 64 (`HS-TTL: ttl64 allow`, 518k+ packets), TTL == 128, TTL == 1, TTL == 255
- অন্য যেকোনো TTL হলে: `HS-TTL: mark tethered` => `add-src-to-address-list=HS-TTL-BLOCKED` timeout `5m` (matched 1 packet total; `already blocked` return matched 3735 packets earlier)

Filter (forward):
- `HS-TTL: DROP tethered` => `action=drop src-address-list=HS-TTL-BLOCKED in-interface=hs_vlan` (currently 0 packets because list empty now)

**কীভাবে symptom হয়:** ফোন নিজে connect করলে তার packet TTL সাধারণত 64 থাকে, তাই শুরুতে fast চলে। পরে ওই ফোন থেকে অন্য ডিভাইসে tether/share হলে (বা TTL কমে এমন কোনো NAT/hop), upstream hotspot-এ একই client IP থেকে TTL 63 packet আসে। regla TTL 64/128/1/255 না পেয়ে ওই IP-কে `HS-TTL-BLOCKED` (5 মিনিট) list-এ डालে; তারপর forward drop rule ওই IP-র সব internet traffic drop করে। ফলে হঠাৎ net যায়/YouTube-Facebook slow বা কাজ করে না। Disconnect/reconnect করলে অনেক সময় নতুন IP/session পায়, তাই আবার কিছুক্ষণ চলে; আবার tether/TTL 63 detect হলে একই অবস্থা। (নোট: block list এই মুহূর্তে খালি, কিন্তু rule আগে trigger হয়েছে।)

### 2) RADIUS server intermittent / not responding (login/auth সমস্যা বাড়ায়)
- RADIUS: `188.42.81.135` (Torongo RADIUS Cloud), service hotspot+login, UDP 2812/2813, timeout 5s, require-message-auth=yes-for-request-resp.
- Ping: 259-261ms, 0% loss (reachable কিন্তু latency বেশি)।
- Logs: বারবার `login failed: RADIUS server is not responding` + `already authorizing, retry later`। ফলে MAC/cookie/http-pap login/re-auth ব্যর্থ হয়; user unauthenticated থাকলে net পায় না।
- 14:52:38 লগে `RADIUS client changed by Torongo@2026` দেখা গেছে; এরপর কিছু explicit reject/success দেখা যায় (RADIUS respond করছিল সেই সময়ে)।

### 3) WAN/router resource সমস্যা নয় (চেকের সময়)
- Default route `172.30.30.9` via `P2P_Dhaka` active। Gateway 3-4ms, 1.1.1.1 3ms, 8.8.8.8 26-27ms, 0% loss।
- CPU 1-2%, RAM/free HDD normal, P2P_Dhaka traffic low sample।

### 4) গৌণ
- একই IP `10.10.0.15`-এ দুইটা SSTP (`bw50` + `Torongo-Remote-VPN`) connected (ECMP) — management অস্থির করতে পারে।
- `ether1` link flapping দেখা গেছে।

## সুপারিশ (config change না; backup + confirm লাগবে)
1. tether blocking intentional কিনা সিদ্ধান্ত নিন। Intentional হলে tether করলে block হবেই (বর্তমান design)। না চাইলে HS-TTL rule/filter disable/adjust করতে হবে (on-router backup নিয়ে, confirm করে)।
2. সমস্যা চলাকালে চেক করুন: `/ip firewall address-list print where list=HS-TTL-BLOCKED` এবং `/ip hotspot active print` / `/log print where topics~"hotspot|radius"`।
3. RADIUS latency/availability ঠিক করুন (188.42.81.135), timeout policy রিভিউ করুন।
4. duplicate SSTP tunnel একটি রাখুন।

No config changed in this diagnosis.
