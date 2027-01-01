# HotSpot Login Page Issue Report — `vpn.torongo.app:50028` (Haraj / Hotel Haraj)

**Router:** `vpn.torongo.app:50028` (`38.60.235.19:50028`)  
**Identity:** `E3200D2C8CC5:hotel.haraj.net`  
**Hardware / OS:** CCR2116-12G-4S+ | RouterOS 7.18.2 (stable) | Uptime 1d 14h 44m  
**Check Time:** 2027-01-01 12:45–12:54 (Asia/Riyadh)  
**Mode:** **Read-only live diagnostic — কোনো কনফিগারেশন পরিবর্তন করা হয়নি**  
**Complaint:** গত ৭ দিন ধরে অনেক HotSpot user-এর login page আসছে না

---

## ১. সারসংক্ষেপ (Short Verdict)

রাউটারের ইন্টারনেট, CPU, RAM, ডিস্ক, HotSpot সার্ভার, TNR লগইন পেজ ফাইল এবং Walled Garden কোনো একটিই ডাউন বা ব্লকড অবস্থায় নেই। কিন্তু রাউটারের ভেতরে **৩টি বড় কনফিগারেশন সমস্যা** পাওয়া গেছে, যেগুলো মিলিতভাবে বেশিরভাগ গ্রাহকের login page ও login সেশন不稳定 করে তুলছে:

1. **সব ৬টি HotSpot সার্ভারে একই `dns-name = haraj-wifi.login`** — ফলে RouterOS একটি মাত্র ডায়নামিক DNS বানিয়েছে `haraj-wifi.login -> 10.116.0.1`, এবং সব সার্ভারের `ip-of-dns-name = 10.116.0.1` দেখাচ্ছে। অথচ বাকি ৪টি চালু সার্ভারের গেটওয়ে `10.129.0.1 / 10.113.0.1 / 10.114.0.1 / 10.115.0.1`। অর্থাৎ ether6 ছাড়া বাকি সব নেটওয়ার্কের গ্রাহক login hostname রেজলভ করলে **ভুল গেটওয়েতে (10.116.0.1)** চলে যাচ্ছে — এটাই login page না আসার সবচেয়ে বড় সম্ভাব্য মূল কারণ।
2. **`addresses-per-mac = 1` + আলাদা আলাদা ৬টি সাবনেট/হটস্পট** — একই মেশিনের একাধিক DHCP লিজ তৈরি হচ্ছে (১৬১৫ লিজের মধ্যে ৩১৭টি MAC-এর ২–৩টি করে লিজ), আর HotSpot প্রতি সেকেন্ডে `logged out: host removed: limiting addresses per mac` দিয়ে ইউজারকে বের করে দিচ্ছে ও আবার `mac-cookie` দিয়ে ঢোকাচ্ছে। ১৩ সেকেন্ডের লগেই ১১৬টি এমন লগআউট ও ১৪০টি রি-লগইন ঘটেছে।
3. **TNR user profile-এর Telegram on-login/on-logout স্ক্রিপ্টের বন্যা** — ১৬৯১ জন ইউজারের সবাই `TNR` প্রোফাইলে, যার on-login ও on-logout-এ `api.telegram.org`-এ ফেচের আগে `1–5 সেকেন্ড` ব্লকিং ডিলে দেওয়া আছে। ১৩ সেকেন্ডেই **২৭৫টি `Fetch failed with status 429`** এবং ২৬৭টি নোটিফিকেশন ফেইল হয়েছে। এতে প্রতিটি লগইন/লগআউট প্রসেস ১–৫ সেকেন্ড ব্লক হচ্ছে, লগ বাফার ১৩ সেকেন্ডেই ১০০০ লাইনে ভরে ঘুরে যাচ্ছে, ডিস্কে অবিরাম লেখা হচ্ছে।

---

## ২. রাউটারের বর্তমান অবস্থা (Live State)

| বিষয় | ফলাফল |
|---|---|
| Internet (ping 8.8.8.8) | ~৫২–৫৪ ms, ০% loss |
| CPU Load | ২% (স্বাভাবিক) |
| RAM | ১৬ GB ফাঁকা (মোট ১৬ GB) |
| Disk | ১০৪ MB ফাঁকা / ১২৮ MB |
| Uptime | ১ দিন ১৪ ঘণ্টা ৪৪ মিনিট |
| HotSpot Server | ৬টি enabled; `ether2` লিংক ডাউন (০ ইউজার), বাকি ৫টি চালু |
| Active Sessions | ~৪৭৭–৫৭০ জন (সময় অনুযায়ী ওঠানামা) |
| HotSpot Host | Authorized ৪৭৩ | Unauthorized ৩৭০ | Bypassed ১৬০ |
| HotSpot User | মোট ১৬৯৫ (TNR ১৬৯১, Personal ৩, default-trial ১); Radius disabled (লোকাল ইউজার) |
| Cookies | ১৬৯১টি সক্রিয় |
| Login Page Files | `tnr-hotspot-login-v15-bn` ও `hotspot` সম্পূর্ণ আছে (৬৯টি ফাইল) |
| Walled Garden IP | `dst-address-list=SmartISP -> accept` (১৭২ এন্ট্রি); এর মধ্যে `s5.ispeasy.net` আছে |
| Login API | `https://s5.ispeasy.net/` রিচেবল (HTTP 302 → login.php) |

### ৬টি HotSpot সার্ভারের বিন্যাস

| সার্ভার | ইন্টারফেস | সাবনেট / পুল | প্রোফাইল | hotspot-address | ip-of-dns-name (ভুল) | Active (sample) |
|---|---|---|---|---|---|---|
| hs-ether1_Wave-Md:Eide | ether1_Wave-Md:Eide | 10.129.0.0/20 / hs-pool-7 | hsprof1 | 10.129.0.1 | **10.116.0.1** | ~২৩৯ |
| hs-ether3 | ether3_Ap Jbbar | 10.113.0.0/22 / hs-pool-16 | hsprof4 | 10.113.0.1 | **10.116.0.1** | ~১৯৭ |
| hs-ether4 | ether4_Masjid-Awfi | 10.114.0.0/22 / hs-pool-17 | hsprof5 | 10.114.0.1 | **10.116.0.1** | ~৫৭ |
| hs-ether5_OLT | ether5_Olt-Odai | 10.115.0.0/22 / hs-pool-18 | hsprof7 | 10.115.0.1 | **10.116.0.1** | ~৬০ |
| hs-ether6-SW | ether6-Olt-Khalaf | 10.116.0.0/22 / hs-pool-12 | hsprof8 | 10.116.0.1 | 10.116.0.1 (শুধু এটাই মিলে) | ~১৭ |
| hs-ether2 | ether2 (link down) | 10.112.0.0/22 / hs-pool-15 | hsprof3 | 10.112.0.1 | **10.116.0.1** | ০ |

---

## ৩. মূল কারণগুলোর বিস্তারিত বিশ্লেষণ

### কারণ ১ (Primary): একই dns-name সব সার্ভারে → ভুল গেটওয়ে DNS

- সব ৬টি প্রোফাইলে (`hsprof1/3/4/5/7/8`) `dns-name = haraj-wifi.login` একই রাখা হয়েছে।
- এর ফলে RouterOS একটি মাত্র ডায়নামিক DNS এন্ট্রি তৈরি করেছে:
  - `haraj-wifi.login -> 10.116.0.1` (`dynamic=true`, `ttl=5m`)
- `/ip/hotspot/print`-এও ৬টি সার্ভারের সবগুলোর `ip-of-dns-name = 10.116.0.1` দেখাচ্ছে।
- কিন্তু `hotspot-address` প্রতিটি প্রোফাইলে সঠিকভাবে আলাদা সেট করা আছে (`10.129.0.1`, `10.113.0.1`, `10.114.0.1`, `10.115.0.1`, `10.116.0.1`, `10.112.0.1`)।
- **সমস্যা:** ether6 ছাড়া বাকি ৪টি চালু নেটওয়ার্কের গ্রাহক (মোট সক্রিয় ইউজারের প্রায় ৯৭%) `haraj-wifi.login` হোস্টনেম ব্যবহার করলে বা captive portal ওই নামে রিডাইরেক্ট হলে তারা `10.116.0.1`-এ চলে যায়, যা তাদের নিজের গেটওয়ে নয়। ফলে login page আসে না বা ভুল সার্ভারে গিয়ে লোড হয় না।
- **কেন ৭ দিন ধরে?** Router-এর uptime মাত্র ১ দিন ১৪ ঘণ্টা এবং মেমরি লগ ১৩ সেকেন্ডেই ওভাররাইট হয়ে যাচ্ছে; তাই ঠিক ৭ দিন আগে কী বদলেছিল তা লগ থেকে প্রমাণ করা সম্ভব নয়। তবে এই কনফিগারেশন স্থায়ী (persistent) এবং এটি multiclass realm-এর সব নেটওয়ার্কে প্রভাব ফেলে; সাম্প্রতিক ইউজার বৃদ্ধি/কুকি এক্সপায়ারির কারণে সমস্যাটি এখন বেশি চোখে পড়ছে।

### কারণ ২: `addresses-per-mac=1` ও ৬-সাবনেট রোয়ামিং → সেশন ঝরে পড়া

- ৬টি HotSpot সার্ভারেই `addresses-per-mac = 1`।
- DHCP-তে মোট ১৬১৫টি লিজ, ইউনিক MAC ১২৬৫টি; **৩১৭টি MAC-এর ২–৩টি করে লিজ** (একই ডিভাইস একাধিক ইন্টারফেস/সাবনেটে ঘোরায়)।
- ১৩ সেকেন্ডের লগ স্যাম্পলে (১২:৫২:০৮–১২:৫২:২১, ১০০০ এন্ট্রি):
  - `logged out: host removed: limiting addresses per mac` = **১১৬ বার**
  - `trying to log in by mac-cookie` = **১৪০ বার**
  - `logged in` = **১৪০ বার**
  - `logged out: keepalive timeout` = ৮ বার
  - `logged out: host removed: mac roaming to other hotspot server` = ৬ বার
- অর্থাৎ ইউজার একবার লগইন করলেও নতুন IP পেলেই HotSpot পুরনো host মুছে সেশন কেটে দিচ্ছে, তারপর কুকি দিয়ে আবার ঢুকছে — অবিরাম লুপ। নতুন ইউজারের ক্ষেত্রে এর মানে login page/লগইন বারবার ব্যর্থ হওয়া বা পেজ না আসা।
- Gassala (`50009`)-এ ঠিক এই রোগের সমাধান করা হয়েছিল: সব পোর্ট এক bridge + এক HotSpot + বড় pool + `addresses-per-mac=unlimited`।

### কারণ ৩: TNR প্রোফাইলের Telegram স্ক্রিপ্ট → 429 বন্যা ও ১–৫ সেকেন্ড ব্লক

- ১৬৯১ জন ইউজারের সবাই `profile=TNR`; এই প্রোফাইলের `on-login` (৭১৯ অক্ষর) ও `on-logout` (৮৯৯ অক্ষর) স্ক্রিপ্টে আছে:
  - `:delay 1–5s` (র‍্যান্ডম)
  - তারপর `https://api.telegram.org/bot<TOKEN>/sendMessage`-এ `:do { /tool fetch ... } on-error={ :log warning "Telegram login notification failed" }`
- লগে ১৩ সেকেন্ডের স্যাম্পলে:
  - `Download from api.telegram.org FAILED: Fetch failed with status 429` = **২৭৫ বার**
  - `Telegram login notification failed` = **১৩৭ বার**
  - `Telegram logout notification failed` = **১৩০ বার**
- ফলাফল:
  1. Telegram API রেট-লিমিট (429) খেয়ে সব ফেচ ফেইল হচ্ছে; প্রতিটি লগইন/লগআউটের আগে ১–৫ সেকেন্ড `:delay` হওয়ায় HotSpot-এর লগইন/লগআউট হ্যান্ডলার ব্লক হয়ে থাকে। ১৩ সেকেন্ডে ১৪০টি লগইন হলে স্ক্রিপ্ট কিউ ভরে গিয়ে login process ধীর/টাইমআউট হয়ে যেতে পারে।
  2. মেমরি লগ বাফার (১০০০ লাইন) মাত্র **১৩ সেকেন্ডে** ভরে রোটেট হয়ে যাচ্ছে; ডিস্কে `log.0.txt`/`log.1.txt` ক্রমাগত লেখা হচ্ছে (কয়েক সেকেন্ডেই ১০৬ KB; `/system/resource` অনুযায়ী write-sect-since-reboot = ১,৮৩৪,১২৯ ≈ ৯৩৯ MB মাত্র ১.৬ দিনে)। এর কারণে আসল এরর লগও হারিয়ে যাচ্ছে।
  3. **নিরাপত্তা ঝুঁকি:** Telegram bot token সরাসরি user profile স্ক্রিপ্টে প্লেইন টেক্সটে আছে (এই রিপোর্টে টোকেন প্রকাশ করা হয়নি)। টোকেনটি compromised হিসেবে ধরে বদলে ফেলা উচিত।

### কারণ ৪ (Contributing): পুরনো ১৯২.১৬৮.x সাবনেট ও DHCP নেটওয়ার্কের জট

- একই ইন্টারফেসে একাধিক পুরনো আইপি এখনো আছে: `192.168.22.1/24` (ether2), `192.168.33.1/24` (ether3), `192.168.44.1/24` + disabled `192.168.11.1/24` (ether4), `192.168.55.1/24` + `192.168.8.1/24` (ether5), `192.168.66.1/24` (ether6), `192.168.11.1/24` (ether1)।
- অতিরিক্ত DHCP নেটওয়ার্ক: `172.168.0.0/16`, `192.168.8/11/22/33/44/55/66.0/24` — যেগুলো বর্তমান ১০.x পুলের বাইরে।
- এগুলো এখনো ৫৫টি **static** DHCP লিজ (ক্যামেরা/TV) এবং **১৪৮টি bypassed IP binding** (ক্যামেরা, টিভি, কম্পিউটার) দ্বারা ব্যবহৃত হচ্ছে। এগুলো সরাসরি login page ব্লক করছে না, তবে DHCP/host টেবিল জটিল করছে এবং রোয়ামিং সমস্যাকে বাড়াচ্ছে। **সতর্কতা:** ১৯২.১৬৮.x স্ট্যাটিক ডিভাইসগুলো যেহেতু এখনো ব্যবহারে আছে, তাই এগুলো যাচাই না করে ডিলিট করা যাবে না।

### কারণ ৫ (সম্ভাব্য): ফোনের Private DNS / DoH

- `haraj-wifi.login` একটি লোকাল hotspot DNS নাম; শুধু hotspot DNS ইন্টারসেপ্টে রেজলভ হয়। যেসব ফোনে Private DNS (DoT) বা ব্রাউজারে DoH চালু, তারা এই নাম রেজলভ করতে পারবে না। এতে login page না আসার ঘটনা আরও বাড়ে। (তবে প্রধান কারণ হিসেবে কারণ ১ ও ২-ই শক্তিশালী প্রমাণিত।)

---

## ৪. যা ভুল নয় / যা ঠিক আছে (Verified OK)

- TNR login page ফাইলসমূহ (`tnr-hotspot-login-v15-bn`) সম্পূর্ণ: `login.html`, `alogin.html`, `status.html`, `processor.js`, `login-required.js`, `tnr-config.js`, `assets/*` সব উপস্থিত।
- `tnr-config.js` অনুযায়ী পেজের API সার্ভার `s5.ispeasy.net`; এটি `SmartISP` অ্যাড্রেস-লিস্টে আছে এবং Walled Garden IP রুল (`dst-address-list=SmartISP accept`) দ্বারা অনুমোদিত। `s5.ispeasy.net` রাউটার থেকে রিচেবলও (HTTP 302)।
- এই রাউটারে **`torongo.app` Walled Garden-এ নেই, কিন্তু এখানে প্রয়োজনও নেই** — কারণ এখানে Torongo পোর্টালের বদলে TNR/ISP Easy (`s5.ispeasy.net`) লগইন পেজ চলে। (ভবিষ্যতে Torongo পোর্টালে মাইগ্রেট করলে `*torongo.app` যোগ করতে হবে।)
- Radius disabled; লোকাল hotspot user दিয়ে auth হচ্ছে, লগে login failed নেই (শুধু mac-cookie re-login ও churn)।
- CPU ২%, RAM ১৬ GB ফাঁকা, ডিস্কে জায়গা আছে, WAN পিং ~৫৩ ms — হার্ডওয়্যার রিসোর্স সংকট নেই।
- প্রতিটি প্রোফাইলে `hotspot-address` সঠিক গেটওয়েতে সেট করা আছে (শুধু dns-name একই থাকায় ip-of-dns-name ভুল)।

---

## ৫. সুপারিশ (পরবর্তী ধাপ — এখনো কিছু করা হয়নি)

অনুমতি পেলে এই ক্রমে করা উচিত (প্রতিটি ধাপের আগে ব্যাকআপ):

1. **সবচেয়ে জরুরি — dns-name আলাদা করা অথবা একীভূত করা:**
   - সহজ সমাধান: প্রতিটি HotSpot প্রোফাইলে আলাদা `dns-name` দিন (যেমন `haraj1.login`, `haraj3.login`, …) অথবা
   - দীর্ঘমেয়াদি/Gassala-স্টাইল সমাধান: সব HotSpot পোর্ট এক bridge করে **একটি single HotSpot + একটি large pool**-এ আনা এবং `addresses-per-mac=unlimited` করা। এতে roaming/host-removed ও ভুল DNS দুটোই একসাথে সমাধান হবে।
2. **`addresses-per-mac=1` → `unlimited`** করা (বা একীভূত সিঙ্গেল সার্ভার করলে স্বয়ংক্রিয়ভাবে সমাধান), যাতে `limiting addresses per mac` লগআউট বন্ধ হয়।
3. **TNR user profile থেকে Telegram on-login/on-logout স্ক্রিপ্ট সরানো/ডিজেবল করা** (অথবা এটি সম্পূর্ণ বাদ দেওয়া এবং দরকার হলে আলাদা রেট-লিমিটেড টুলে নেওয়া)। পাশাপাশি **Telegram bot token রোটেট করা** (টোকেন এক্সপোজড)।
4. **পুরনো ১৯২.১৬৮.x সাবনেট/DHCP নেটওয়ার্ক ক্লিনআপ** — তবে ক্যামেরা/টিভির স্ট্যাটিক লিজ ও ১৪৮টি bypassed binding ম্যাপ করে নিশ্চিত হওয়ার পর, যাতে কোনো ক্যামেরা/ডিভাইস অফলাইন না হয়।
5. **SmartISP তালিকা:** এখানে TNR/ISP Easy API ও পেমেন্ট ফিচার এই লিস্টের উপর নির্ভর করতে পারে (Gassala-র মতো অন্ধভাবে ডিলিট করা উচিত নয়); আগে TNR পেজে কোন কোন ডোমেইন লাগে যাচাই করে অপ্রয়োজনীয় এন্ট্রি বাদ দেওয়া যেতে পারে।

---

## ৬. পরীক্ষার তথ্যসূত্র (Evidence Files)

- Live API dump: `C:\Users\HJ\AppData\Local\Temp\diag-50028.txt`, `diag-50028b.txt`, `diag-50028c.txt`, `diag-50028d.txt`
- Scripts (local only): `C:\Users\HJ\AppData\Local\opencode-runtime\diag-50028*.ps1`
- Check duration: 2027-01-01 12:45:57–12:53:34 Asia/Riyadh; read-only API calls only.
