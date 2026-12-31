# P2P Web Link + PPPoE Router — কীভাবে কনফিগার করলে PPPoE ইউজার ইন্টারনেট পাবে

**Date:** 2026-12-31  
**Scope:** Design/configuration guide + `50031` read-only verification. **কোনো ডিভাইসের কনফিগারেশন পরিবর্তন করা হয়নি।**

---

## 1. `50031`-এ বর্তমান বাস্তব চিত্র (প্রমাণসহ)

```
Hub/ISP MikroTik ── P2P AP ──(wireless P2P link)── P2P CPE/router (192.168.100.1, DHCP+NAT)
                                                              │ L3 (ether1 WAN: 192.168.100.29/24, gw 192.168.100.1)
                                                              ▼
                                            RB4011 / 50031  [PPPoE SERVER + HotSpot + NAT]
                                                              │ LAN bridge 3-10 (ether3/ether4)
                                                              ├── PPPoE clients: 30.30.30.2-254 (PPOE POOL)
                                                              └── HotSpot DHCP: 20.20.20.0/24
```

Read-only চেকের ফল:
- `ether1 WAN` = DHCP `192.168.100.29/24`, gateway `192.168.100.1`, default route active; `192.168.100.1` ARP `E4:82:10:13:F2:FF`, `http://192.168.100.1/` → HTTP 200।
- `/ppp/active`: **`amin`** সক্রিয়, `address=30.30.30.254`, `caller-id=8C:90:2D:AE:BF:EB`, `interface=LAN bridge 3-10`।
- `/ip firewall connection`: `src-address=30.30.30.254` → `reply-dst-address=192.168.100.29`, `seen-reply=true`, established TCP/UDP (একটা UDP সেশনে ৫৪৮ MB reply)।
- NAT `*12` `masquerade src-address=30.30.30.0/24`: ৩৭,২৩৬ packets / ৫.০ MB (ক্রমাগত বাড়ছে)।

**সিদ্ধান্ত:** এই ডিজাইনে PPPoE discovery (PADI/PADO) P2P লিংক পার করে না — তার প্রয়োজনও নেই, কারণ PPPoE সার্ভার RB4011-এর নিজের `LAN bridge 3-10`-এ চলে। P2P লিংক শুধু **ইন্টারনেটের আপস্ট্রিম L3 পথ** বহন করে, আর সেটি এখন কাজ করছে। তাই ৪জনের (`saiful`, `pakistani`, `max`, `sojib2`) নেট না পাওয়ার কারণ P2P→PPPoE রাউটিং নয়; তাদের PPPoE সেশনই ছিল না (`18:32:35–43`-এ `hung-up`, `max`-এর CPE DHCP `20.20.20.179` নিয়ে বসে আছে)।

---

## 2. Case A — PPPoE Server কাস্টমার রাউটারে (বর্তমান 50031 মডেল)

এই মডেলে PPPoE ব্রডকাস্ট P2P radio-এর ওপর দিয়ে যায় **না**; শুধু IP ট্রাফিক যায়।

### 2.1 P2P Web Link / P2P Router (`192.168.100.1`)
- DHCP Server: `192.168.100.0/24` (RB4011 `ether1 WAN`-কে IP দেয়)।
- **NAT/Masquerade চালু থাকতে হবে** নিজের WAN/আপস্ট্রিমের দিকে (`out-interface=<uplink>`), যাতে `192.168.100.29` এবং তার পেছনের `30.30.30.0/24` পাবলিক ইন্টারনেট পায়।
- নিজের ফায়ারওয়ালে `192.168.100.29` → ইন্টারনেট allowed; PPPoE EtherType বা_port_ ফিল্টার করার দরকার নেই (এই সেগমেন্টে PPPoE নেই)।
- ঐচ্ছিক (ডাবল NAT এড়াতে): P2P router-এ static route `30.30.30.0/24 → 192.168.100.29` এবং আপস্ট্রিমে ওই subnet route/县级 NAT করা।
- MTU ≥ 1500; P2P radio লিংক স্টেবিল (RSSI, Tx/Rx CCQ, CoW/DFS/frequency)।

### 2.2 P2P Radio Pair (AP ↔ CPE)
- **Bridge / Transparent (WDS) mode** উভয় পাশে; একই VLAN ID (অথবা উভয় পাশে untagged)।
- Radio-এ DHCP/NAT/PPPoE-client **বন্ধ** রাখুন (রাউটার মোড থাকলে ডাবল NAT + L2 ভাঙন হয়)।
- এখানে "PPPoE passthrough" প্রয়োজন নেই, কারণ PPPoE সেশন radio-এর নিচে RB4011-এ terminates হয়।

### 2.3 PPPoE Router (RB4011 / 50031)
```routeros
/ip pool add name=PPOE POOL ranges=30.30.30.2-30.30.30.254
/ppp profile add name=200MB local-address=30.30.30.1 remote-address="PPOE POOL" dns-server=8.8.8.8,1.1.1.1
/interface pppoe-server server add interface="LAN bridge 3-10" service-name="PPPOE SERVER" \
    authentication=pap,chap,mschap1,mschap2 default-profile=200MB disabled=no
/ip firewall nat add chain=srcnat src-address=30.30.30.0/24 action=masquerade comment="masquerade PPPOE network"
/ip firewall nat add chain=srcnat out-interface-list=WAN action=masquerade comment="masquerade all WANs"
```
- **HotSpot + PPPoE একই bridge-এ থাকলে** PPPoE সাবনেট bypass রাখুন (বর্তমানে `/ip hotspot ip-binding` খালি; আগে `30.30.30.1 → 30.30.30.254` `type=bypassed` ছিল):
```routeros
/ip hotspot ip-binding add address=30.30.30.1-30.30.30.254 type=bypassed server=HOTSPOT
```
- **MTU/MSS**: PPPoE-তে ৮ বাইট overhead; `pppoe-in` MTU 1480/MRU 1492 থাকলে TCP MSS clamp করুন যাতে বড় প্যাকেট আটকে না যায়:
```routeros
/ip firewall mangle add chain=forward protocol=tcp tcp-flags=syn action=change-mss new-mss=1360 comment="PPPoE MSS clamp"
```
- CPE-এ PPPoE ডায়াল: WAN encapsulation **PPPoE**, service name `"PPPOE SERVER"` বা খালি, ইউজারনেম/পাসওয়ার্ড `/ppp/secret`-এ যা আছে ঠিক তাই (ফাইলে লিখবেন না), **DHCP client বন্ধ**, auto-reconnect/keepalive চালু।

---

## 3. Case B — PPPoE Server ওপরের MikroTik/Hub-এ, ইউজার P2P লিংকের ওপারে

এক্ষেত্রে **L2 transparency বাধ্যতামূলক** — PPPoE হলো Layer-2 (EtherType 0x8863/0x8864) প্রোটোকল; PADI/PADO ব্রডকাস্ট সাধারণ IP রাউটার বা NAT পার করে না।

1. **P2P AP + CPE**: উভয় পাশে *Transparent Bridge / WDS* mode, একই VLAN tag (যেমন VLAN 100), DHCP OFF, NAT OFF, `broadcast-flood=yes`, MTU ≥ 1500 (VLAN সহ 1508/1522)। TP-Link Pharos-এ `AP/Station` + `WDS/VLAN`, Ubiquiti-তে `Bridge` + `VLAN`, MikroTik-এ bridge port-এ `frame-types=admit-all`।
2. **মাঝখানের "PPPoE router"**:
   - একটিমাত্র ইউজার হলে → সেটি **PPPoE Client** হয়ে নিজে ডায়াল করবে (`/interface pppoe-client`); পেছনের LAN-এ NAT/masquerade দিবে।
   - একাধিক ইউজারের আলাদা PPPoE সেশন চাইলে → সেটিকে **Bridge mode**-এ রাখতে হবে ( PPPoE frames ফরোয়ার্ড করবে, IP রাউটিং করবে না )। Router mode-এ রাখলে PADI/PADO সেখানে থেমে যাবে।
   - L2 বহন যদি IP লিংকের ওপর দিয়ে করতেই হয় → **EoIP / L2TPv3 / VXLAN tunnel** ব্যবহার করুন (PPPoE-over-tunnel)।
3. **ওপরের MikroTik PPPoE Server**:
```routeros
/interface pppoe-server server add interface=<P2P- বা VLAN-ফেসিং ইন্টারফেস> \
    service-name="PPPOE SERVER" default-profile=<profile> disabled=no
/ip firewall nat add chain=srcnat src-address=<pppoe-pool-subnet> action=masquerade
```
   - PPPoE ইন্টারফেসে MTU 1480 / MRU 1492 + MSS clamp 1360।

---

## 4. ট্রাবলশুটিং চেকলিস্ট (পরিবর্তনের আগে)

| লক্ষণ | কোথা দেখবেন | অর্থ |
|---|---|---|
| `/ppp/active` খালি, `last-disconnect-reason=hung-up` | `/ppp/secret`, `/log` | CPE/ক্লায়েন্ট সেশন কাটিয়েছে বা ডায়াল করছে না |
| PPPoE সেশন আছে কিন্তু নেট নেই | `/ip firewall connection` (`src-address=30.30.30.x`, `seen-reply`), NAT counter | আপস্ট্রিম P2P router-এ NAT/route বা DNS সমস্যা |
| শুধু বড় সাইট/ডাউনলোড আটকে | MSS clamp, PPPoE MTU | MTU/MSS mismatch |
| HotSpot পেজ এসে যায় | `/ip hotspot ip-binding`, `/ip hotspot host` | PPPoE সাবনেট bypass নেই |
| একসাথে ৩–৪ সেশন ৮ সেকেন্ডে কাটে | P2P radio uptime/log, CPE পাওয়ার/ফার্মওয়্যার | সাধারণ L2/pাওয়ার ইভেন্ট; তবে L3 P2P ফ্ল্যাপ হলে লোকাল PPPoE সেশন কাটে না, শুধু WAN যায় |

---

## 5. ৫০০৩১-এর ৪জনের জন্য পরবর্তী পদক্ষেপ (অনুমতি প্রয়োজন)

1. `saiful`, `pakistani`, `max`-এর CPE-এ WAN **PPPoE** মোড + auto-redial নিশ্চিত করুন (`max` এখন DHCP `20.20.20.179`-এ আছে)।
2. ৪র্থ ইউজারের স্পেলিং নিশ্চিত করুন: `sojib2` নেই, আছে `sobuj2`।
3. `18:32:35–43`-এ একসাথে `hung-up` হওয়ায় ওই L2 সেগমেন্টের সুইচ/CPE পাওয়ার বা P2P radio লগ দেখা দরকার।
4. ঐচ্ছিক নিরাপত্তা পরিবর্তন (backup + অনুমতি সাপেক্ষে): `30.30.30.0/24` HotSpot `ip-binding` bypass ফেরত যোগ করা ও MSS clamp।
