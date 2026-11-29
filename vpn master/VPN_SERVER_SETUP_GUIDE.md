# VPN Master — সম্পূর্ণ সেটআপ ম্যানুয়াল (০ থেকে শুরু)

> এই ম্যানুয়ালে ১৩০.৯৪.৫৪.১৮২ (আমাদের চালু সার্ভার)-এ যেভাবে সব সেটআপ আছে, সেভাবেই নতুন VPS-এ CHR ইনস্টল থেকে billing-এর access পর্যন্ত সব ধাপ বর্ণনা করা হলো।

---

## ০. আগে জেনে নিন (overview)

| জিনিস | আমাদের মান |
|---|---|
| সার্ভার OS | VPS-এ MikroTik **CHR** (Cloud Hosted Router) |
| RouterOS version | 7.15.2 (x86_64) |
| License | **free** (১ Mbps cap) — বড় গতির জন্য P1 লাইসেন্স |
| SSTP port | 443 |
| টানেল subnet | 10.10.10.0/24 (সার্ভার = 10.10.10.1) |
| প্রতি account-এ IP | 10.10.10.2 থেকে 10.10.10.254 (fixed) |
| প্রোফাইল | `vpn-profile` |
| Forward scheme | 200XX→8728 (api), 201XX→8291 (winbox), 202XX→80 (web) |
| সার্ভার admin (API) | 8728 |

**কেমন করে কাজ করে:**
ক্লায়েন্ট MikroTik SSTP দিয়ে সার্ভারের 443-এ ঢোকে → টানেল IP পায় (যেমন 10.10.10.101) → সার্ভারের public port (যেমন 20019) এ গেলে তা টানেল IP-র 8728/8291/80-তে ফরওয়ার্ড হয় → তাই বাইরে থেকে ক্লায়েন্ট router-কে Winbox/Billing/Web দিয়ে access করা যায়।

---

## ১. VPS বানানো

১. যেকোনো provider (Azure/AWS/DigitalOcean/Hetzner/Contabo) থেকে VPS কিনুন (লিনাক্স বা Windows, CPU/মেমোরি যেকোনো; সামান্য যথেষ্ট)।
২. বর্তমান সার্ভার: **ভার্চুয়াল মেশিনে CHR raw/vmdk ডিস্ক** বানিয়ে boot করেন (CHR VPS-এ Cloud-init ও কাজ করে)।

**ডাউনলোড CHR:** https://mikrotik.com/download → **Cloud Hosted Router** section থেকে `.vmdk` বা `.raw` নিন।

৩. VPS-এ বুটনের পর Winbox বা **MAC-তে DHCP IP** দিয়ে ঢুকুন, অথবা VPS console (serial/VNC) দিয়ে:
```
/login
```
- নতুন password সেট করুন
- internet দিলে License নিবন্ধন দিন:
```
/system license print
```
  এখানে `level=free` দেখলে throughput ১ Mbps। ভিজিটলি বড় গতির জন্য লাইসেন্স কিনুন (নিচে দেখুন)।

**License কেনা:** https://www.mikrotik.com/client → CHR → **P1** (৪৫$/বছর, ১ Gbps) বা P10/P-Unlimited।

---

## ২. Basic RouterOS config

```
/ip address
add address=<PUBLIC_IP>/mask interface=ether1
```
- DNS দিন:
```
/ip dns set servers=1.1.1.1,8.8.8.8
```
- Default route (gateway = VPS provider-এর gateway):
```
/ip route add dst-address=0.0.0.0/0 gateway=<GATEWAY_IP> distance=1
```
- Now Winbox দিয়ে ঢোকার জন্য admin password strong রাখুন।

---

## ৩. পোর্ট/Certificate — SSTP server চালু

SSTP-তে TLS লাগে, তাই certificate লাগবে:
```
/certificate add name=cert1 common-name=<আপনার_IP_বা_domain> days-valid=3650
/certificate sign cert1
/certificate set cert1 trusted=yes
```
(*যদি HTTPS×auto-generated cert থাকে তাও use করা যায়। ক্লায়েন্টে Verify_Cert=OFF রাখা হয়েছে।*)

SSTP server চালু:
```
/interface sstp-server server set enabled=yes port=443 certificate=cert1 default-profile=vpn-profile verify-certificate=no
```

PPP profile:
```
/ppp profile add name=vpn-profile local-address=10.10.10.1 remote-address=10.10.10.0/24
```
*Each secret আলাদা fixed IP পেলে profile-এ remote-address দরকার হয় না; আমরা প্রতিটা secret-এ সরাসরি `remote-address=10.10.10.x` দিয়েছি।*

---

## ৪. PPP secret (account) বানানো

প্রতি ক্লায়েন্টের জন্য:
```
/ppp secret add name=torongo2 password=torongo@2018 service=sstp profile=vpn-profile remote-address=10.10.10.101 comment=torongo2
```
> যেখানে comment-এ assign তথ্য থাকলে: `comment=A=Torongo Software|Sujon|01945...` — এই ফরম্যাটে রাখলে software-এর Sync assign ঠিক করবে।

Toggle/disable:
```
/ppp secret set [find name=torongo2] disabled=yes
```
> **গুরুত্বপূর্ণ:** RouterOS-এ boolean হলো `yes`/`no` — `true/false` নয়।

---

## ৫. NAT — port forwarding (per account)

প্রতিটি account-এর জন্য ৩টা dst-nat rule (বিলিং API, Winbox, Web):

```
/ip firewall nat add chain=dstnat protocol=tcp dst-port=20002 action=dst-nat to-addresses=10.10.10.101 to-ports=8728 comment=torongo2-api
/ip firewall nat add chain=dstnat protocol=tcp dst-port=20102 action=dst-nat to-addresses=10.10.10.101 to-ports=8291 comment=torongo2-winbox
/ip firewall nat add chain=dstnat protocol=tcp dst-port=20202 action=dst-nat to-addresses=10.10.10.101 to-ports=80  comment=torongo2-web
```

Srcnat masquerade (টানেল থেকে বাইরে যাওয়া):
```
/ip firewall nat add chain=srcnat src-address=10.10.10.0/24 action=masquerade comment=vpn-masq
```
*(সফটওয়্যার add করলে প্রতি rule-এর জন্য আলাদা masq-ও দেয় — দুটো হলেই সমস্যা নেই।)*

> **নিয়ম:** প্রতি account-এর API port = 20000 + N, Winbox = 20100 + N, Web = 20200 + N (N = user নম্বর)। ধরুন torongo2 → 20002/20102/20202। DB-র ports এই scheme অনুযায়ী নেওয়া।

---

## ৬. Firewall filter (ঐচ্ছিক কিন্তু স্মার্ট)

```
/ip firewall filter
add chain=input connection-state=established,related action=accept
add chain=input connection-state=invalid action=drop
# SSTP ঢুকতে দাও
add chain=input protocol=tcp dst-port=443 action=accept
# প্রশাসক IP থেকে API/Winbox
add chain=input src-address=<আপনার_PC_IP> protocol=tcp dst-port=8728,8291 action=accept
# বাকি সব input block
add chain=input action=drop
# Forward (dst-nat হওয়া ট্রাফিকের জন্য)
add chain=forward connection-state=established,related action=accept
add chain=forward connection-state=new action=accept
```

---

## ৭. VPS Security Group / Firewall

Provider (Azure NSG / AWS SG / GCP) এ এই inbound পোর্ট খোলা থাকতে হবে:

| পোর্ট | কেন |
|---|---|
| 443 | SSTP tunnel (ক্লায়েন্ট ঢোকে) |
| 8728 | সার্ভার-এর নিজস্ব API (সফটওয়্যার + Winbox) |
| 8291 | সার্ভারের Winbox admin |
| 20000–20299 | প্রতি account-এর forwarded ports (billing/Winbox/Web) |
| 80 | সার্ভারের web (ঐচ্ছিক) |

---

## ৮. VPN Master সফটওয়্যার (Laravel web app) ইনস্টল

 এটি সমস্ত account manage করার জন্য আমাদের বানানো অ্যাপ (সোর্স: `C:\xampp\htdocs\vpn master`).

**লোকাল/সার্ভার চালানোর ধাপ:**
```
# ১। ফোল্ডার কপি করে .env বানান
cp .env.example .env

# ২। dependency
composer install --no-dev

# ৩। key
php artisan key:generate

# ৪। sqlite ডাটাবেস
touch database/database.sqlite
php artisan migrate --seed
```
*(seed-এ admin লগইন তৈরি হয়: `admin@vpnmaster.local` / `admin123`)*

**চালু:**
```
php artisan serve --host=0.0.0.0 --port=8000
```
> সার্ভার production-এ থাকলে Nginx + `php-fpm` দিয়ে `public/` folder serve করাই ভালো।

**রাউটার সংযোগ (Settings পেজে):**
- Host: `130.94.54.182` (বা নতুন IP)
- Port: `8728`
- Username: `admin`
- Password: `admin@Yupsis@2026` (বা নতুন)
- Test → Save

---

## ৯. সফটওয়্যারের daily usage

- **Add account:** নাম/পাসওয়ার্ড/পোর্টে দিলে → secret + ৩টা NAT rule + auto free IP তৈরি।
- **Edit:** ✏️ icon-এ ক্লিক করে field edit → Save All — শুধু বদলানো field update হয়।
- **Enable/Disable:** টগল করলে রাউটারে `disabled=yes/no` + disable-এ active session কিক।
- **Delete:** session কিক + secret মুছে + ৩টা rule মুছে।
- **Assign:** `A=Company|Proprietor|Phone` comment-এ লেখা হয় (সোর্স of truth)।
- **Import/Export/Template:** ১৫ কলামের xlsx (No,User,Pass,Connect_To,Fixed_IP,API/Winbox/Web port,Verify_Cert, then user-end ports, then Assign)।
- **Sync:** রাউটার comment/ডেটা থেকে DB পুনর্নির্মাণ।

---

## ১০. ক্লায়েন্ট MikroTik-এ SSTP client

```
/interface sstp-client add name=sstp-torongo connect-to=130.94.54.182 user=torongo2 password=torongo@2018 profile=vpn-profile add-default-route=no
```
> `add-default-route=no` — ক্লায়েন্টের internet নিজের broadband দিয়েই চলবে; শুধু management access টানেল দিয়ে। (আমাদের setup-এ client-এর tunnel তো সার্ভার সাবনেটেই, তাই routing দুটো বেশী তুলবেন না।)

---

## ১১. Billing-এ domain/IP বসানো

- **Connect_To (ক্লায়েন্ট router):** সার্ভার public IP `130.94.54.182` বা DNS-only domain।
- **Billing সফটওয়্যার**: domain/IP + account-এর forwarded port — যেমন `130.94.54.182:20002` (torongo2-এর API)।

> ⚠️ **Domain ব্যবহারে সতর্কতা:** domain suspicious proxy (Cloudflare orange-cloud) করবেন না — SSTP অ-চলবে, custom ports (200XX) block হবে। DNS-only (ধূসর cloud) রাখা ভালো। বর্তমানে `vpn.torongo.app` resolve হচ্ছে Cloudflare-এ, একে DNS-only করলে সরাসরি 130.94.54.182 পাবেন।

---

## ১২. পরীক্ষা/checklist

- [ ] `http://<server_ip>:<web_port>` (e.g. `20202`) → ক্লায়েন্ট MikroTik web
- [ ] Winbox-এ `<server_ip>:20102` টাইপ করে login → ক্লায়েন্ট router
- [ ] Billing-এ `<server_ip>:20002` (API 8728 forward) → billing সংযোগ
- [ ] রোগীর টানেল active: `/ppp active print`
- [ ] নতুন VPS-এ license = আপনার কেনা (P1 হলে fast)

---

## ১৩. সাধারণ সমস্যা ও সমাধান

| সমস্যা | কারণ/সমাধান |
|---|---|
| Toggle কাজ করেনি | `true/false` নয়—`yes/no` লাগে; সফটওয়্যারে ঠিক আছে |
| Port চেক fail | VPS Security Group-এ ওই port খোলা নেই |
| Domain দিয়ে fail | Cloudflare proxy (orange) — DNS-only করুন |
| Port 8000-এ ভুল অ্যাপ | অন্য php প্রসেস 8000 ধরে আছে — VPN Master-কে artisan serve দিয়ে চালান |
| Free license-এ ধীরগতি | P1 লাইসেন্স নিন |
| Sync-এ assign নষ্ট | comment অবশ্যই `A=field|field|field` ফরম্যাট |

---

### শেষ কথা
উপরের ধাপগুলোই আমাদের live সার্ভারে ঠিক এভাবে কাজ করছে (১০০ টা account, সব forwarding, billing access)। নতুন VPS-এ শুধু ধাপ ১–১১ শেষ করলেই একই রকম ব্যবস্থা তৈরি হয়ে যাবে, তারপর VPN Master-এ Settings-এ নতুন IP দিয়ে Connect করলেই সব account manage হবে।