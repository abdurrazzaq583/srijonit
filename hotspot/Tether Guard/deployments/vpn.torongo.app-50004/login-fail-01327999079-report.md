# Login failure report — `01327999079` (Auren et HotSpot)

- **Router:** `vpn.torongo.app:50004`, RouterOS `7.24.4`
- **Check time:** 2026-12-02 14:07 (Asia/Dhaka)
- **Method:** read-only RouterOS API + HotSpot/RADIUS log audit
- **Status:** **no configuration was changed during this check**
- **Screenshot reference:** “Invalid username, PIN or password” / “Invalid password or PIN.”, username `01327999079`

## 1. Short answer

**MikroTik-এর HotSpot config-এ সমস্যা নেই।** এই ইউজারের login RADIUS server reject করছে।

- MikroTik-এ `01327999079` নামে **কোনো local HotSpot user নেই** — authentication সম্পূর্ণ RADIUS-এর মাধ্যমে হচ্ছে।
- RADIUS server: `188.42.81.135` (`Torongo RADIUS Cloud`), enabled, service **`login,hotspot`**।
- Log-এ এই ইউজারের **20টি login attempt, 0টি success**; 18টি `Invalid password or PIN`, 2টি `RADIUS server is not responding` (14:04-এর সাময়িক ঘটনা)।
- একই সময়ে **অন্য ইউজাররা সফলভাবে login করেছে** (log window-এ 35টি successful login), তাই RADIUS service overall down নয়।

**অর্থাৎ:** RADIUS/billing-এ এই account-এর PIN/password, expiry, active package বা user existence-এ সমস্যা আছে — MikroTik login page বা HotSpot profile-এ নয়।

## 2. Device state (right now)

| Item | Value |
|---|---|
| Username attempted | `01327999079` |
| Device | `vivo-Y76s` |
| MAC | `B0:33:66:C0:49:A7` |
| HotSpot IP | `10.5.48.90` |
| DHCP lease | bound, expires in ~2d 23h |
| HotSpot host | present, `authorized=false` |
| Active HotSpot session | **none** |
| MAC cookie | **none** |
| Local HotSpot user | **not found** |

Device Wi-Fi-তে connected, DHCP IP পেয়েছে, কিন্তু HotSpot authorization হয়নি। তাই Internet নয় — শুধু login page/portal-এ আছে।

## 3. Exact log evidence

Screenshot-এর সময় ১:২৭ PM ধরে নিলে নিচের ঘটনার সাথে মিলে যায়:

```text
2026-12-02 13:28:31  01327999079 (10.5.48.90): trying to log in by http-chap
2026-12-02 13:28:33  01327999079 (10.5.48.90): login failed: Invalid password or PIN.
```

পুরো window-এ:

```text
2026-12-02 08:26:51  login failed: Invalid password or PIN.
2026-12-02 09:14:01  login failed: Invalid password or PIN.
2026-12-02 12:00:00  login failed: Invalid password or PIN.
2026-12-02 13:14:34  login failed: Invalid password or PIN.
2026-12-02 13:14:40  login failed: Invalid password or PIN.
2026-12-02 13:14:44  login failed: Invalid password or PIN.
2026-12-02 13:19:04  login failed: Invalid password or PIN.
2026-12-02 13:22:12  login failed: Invalid password or PIN.
2026-12-02 13:23:05  login failed: Invalid password or PIN.
2026-12-02 13:24:47  login failed: Invalid password or PIN.
2026-12-02 13:25:12  login failed: Invalid password or PIN.
2026-12-02 13:28:33  login failed: Invalid password or PIN.
2026-12-02 13:34:40  login failed: Invalid password or PIN.
2026-12-02 14:04:01  login failed: Invalid password or PIN.
2026-12-02 14:04:06  login failed: RADIUS server is not responding
2026-12-02 14:04:08  login failed: RADIUS server is not responding
2026-12-02 14:04:37  login failed: Invalid password or PIN.
2026-12-02 14:04:41  login failed: Invalid password or PIN.
2026-12-02 14:04:44  login failed: Invalid password or PIN.
```

**Pattern:** দীর্ঘ সময় ধরে একই username-এ reject; মাঝে মাঝে retry, কিন্তু সফল হয়নি।

## 4. RADIUS-এ 14:04-এর সাময়িক ঘটনা

লগে দেখা যায়:

```text
14:04:03  RADIUS client removed by tcp-msg(winbox):Torongo@10.10.0.1 (/radius remove *2)
14:04:07  RADIUS client added ... service=hotspot ...
14:04:07  hotspot profile default/hsprof1 set ... use-radius=yes ...
14:04:07  hotspot server hotspot1 set addresses-per-mac=2 login-timeout=none
14:04:07  radius incoming set accept=yes port=4799
14:04:08  filter rule added: Allow Torongo RADIUS PoD
14:04:14  RADIUS client changed ... service=login,hotspot ...
```

এর ফলে **14:04:06–14:04:08**-এ কয়েকবার `RADIUS server is not responding` এসেছে। কিন্তু **14:04:14-এর পরে service আবার `login,hotspot`**, এবং তারপরেও `Invalid password or PIN` আসছে। তাই এই removal/re-add **মূল কারণ নয়** — মূল কারণ RADIUS account reject।

## 5. Why it is not the MikroTik HotSpot config

Currently correct:

| Setting | Value |
|---|---|
| `hotspot1` | enabled |
| `addresses-per-mac` | 2 |
| `idle-timeout` | 20m |
| `keepalive-timeout` | none |
| `hsprof1` `use-radius` | yes |
| `hsprof1` `radius-accounting` | yes |
| `login-by` | `mac,cookie,http-chap,http-pap` |
| `mac-auth-mode` | `mac-as-username-and-password` |
| RADIUS service | `login,hotspot` |
| RADIUS status | enabled |

এই ইউজারের host `authorized=false`, active session নেই — অর্থাৎ MikroTik তাকে authorize করেনি, RADIUS Access-Reject পেয়েছে। এটি “logout” নয়; **প্রথমবারই login হচ্ছে না**।

## 6. What to check/fix (RADIUS/billing side)

1. RADIUS/billing panel-এ `01327999079` ইউজারটি আছে কি না দেখুন।
2. Account **active**, **expired**, **disabled**, **balance/package** ঠিক আছে কি না দেখুন।
3. PIN/password reset করুন — portal-এর **Reset PIN / Password** button বা admin panel থেকে।
4. RADIUS server-এর Access-Reject log দেখুন — reason কী: user not found, wrong password, expired, no plan, simultaneous-use, MAC mismatch।
5. Reset করার পর ফোনের Wi-Fi একবার off/on করে আবার login করুন।

**MikroTik-এ কোনো change করার দরকার নেই** — RADIUS service এবং HotSpot profile ঠিক আছে।

## 7. Bottom line

- **কারণ:** RADIUS account reject — `Invalid password or PIN`।
- **MikroTik local user:** নেই; authentication RADIUS-এ।
- **Device:** connected (`vivo-Y76s`, `10.5.48.90`), কিন্তু unauthorized।
- **অন্য users:** সফল login করছে, তাই RADIUS overall down নয়।
- **14:04-এর RADIUS removal:** সাময়িক, মূল কারণ নয়।
- **এই check-এ কোনো config change করা হয়নি।**
