# TNRVoice — WhatsApp traffic via VPN (hotspot active users)

RouterOS 7.x config for the MikroTik router whose backup was provided
(`Last Backup.backup`). Backup theke ja paoa gese:

| Item | Value |
|---|---|
| VPN client interface | `sstp-out1` (comment `TNRVoice`, profile `VPN111125-Gassala`) |
| Existing routing tables | `ISP_1` … `ISP_5`, `vpnX`, `VoiceRoute` |
| Hotspot servers | `hotspot1`, `hs-ether2-saleh`, `hs-ether3-jahrany`, `hs-ether4-olt sehzad`, `hs-ether5-wave bansar`, `hs-ether6` |
| Existing `vpnX` list | `imo.im`, `m.imo.im` |

> `.backup` file ta binary — RouterOS er nijer format, same router chara restore hoy na.
> Tai ei folder e **`.rsc` script** deoa hoyeche, ja apni Winbox → Files e upload kore
> `/import` korben. Backup restore korar dorkar nei, existing config er kichu noshto hobe na.

## Ki kore ei setup

1. Notun routing table `TNRVoice` banay.
2. `0.0.0.0/0` default route dey `sstp-out1` (TNRVoice VPN) diye — sudhu oi table e.
3. WhatsApp/Meta AS32934 er IPv4 range gulo `WA_DST` address-list e dey (34 ta CIDR).
4. Hotspot server gulo je je interface e chole, sob gulo `HS_IN` interface-list e ney
   (automatically `/ip hotspot` theke pore).
5. Mangle: `HS_IN` theke asha traffic, jodi `WA_DST` e jay → `routing-mark=TNRVoice`.
6. `sstp-out1` e masquerade + TCP MSS clamp + forward allow.

Hotspot e authenticate na hole user traffic forward korte pare na — tai `HS_IN` mane
**active connection user** (unauthenticated/expired user apni thekei block thake).

> ⚠️ WhatsApp, Facebook, Instagram sob Meta (AS32934) er same IP block use kore.
> IP diye WhatsApp ke alada kora jay na — tai ei rule e Facebook/Instagram o VPN diye
> jabe. Jodi sudhu WhatsApp chat/voice chai ar FB/IG main ISP diye pathate chai,
> ta hole domain-based `vpnX` list + `WhatsApp DNS updater` use korte hobe (kintu
> WhatsApp call/TLS eita 100% reliable na).

## File gulo

| File | Kaj |
|---|---|
| `01-install-whatsapp-vpn.rsc` | Main install — table, route, list, mangle, NAT, filter |
| `02-remove-whatsapp-vpn.rsc` | Full rollback (comment tag diye sob khonje muchay) |
| `03-whatsapp-ip-updater.rsc` | Optional: proti 30 min e WhatsApp domain er IP refresh |

## Before you run

1. Winbox e `sstp-out1` enable/connected ache kina dekhun:
   ```
   /interface sstp-client print
   /ip address print where interface=sstp-out1
   ```
2. Router er Files e script gulo upload korun (`01`, tarpor dorkar hole `03`).
3. Winbox → New Terminal:
   ```
   /import file-name=01-install-whatsapp-vpn.rsc
   ```

## Verify (install er por)

```
# routing table + default route
/routing table print where name=TNRVoice
/ip route print where routing-table=TNRVoice

# WhatsApp range + hotspot interface list
/ip firewall address-list print where list=WA_DST
/interface list member print where list=HS_IN

# mangle / nat / filter rule ache kina
/ip firewall mangle print where comment~"TNRVoice"
/ip firewall nat print where comment~"TNRVoice"
/ip firewall filter print where comment~"TNRVoice"
```

Live test (ekjon hotspot user theke WhatsApp call/chat korun, tarpor):

```
# VPN diye traffic jacche kina
/tool torch interface=sstp-out1

# active hotspot user der IP
/ip hotspot active print

# WhatsApp destination e connection hocche kina
/ip firewall connection print where dst-address~"157.240|31.13|129.134"
```

## Troubleshooting

| Problem | Karon / Somadhan |
|---|---|
| Rule ache kintu traffic VPN e jay na | `01` script er mangle rule ta existing mangle er **niche** poreche. Winbox e `/ip firewall mangle` e `TNRVoice: WhatsApp via VPN` rule ta upore (prerouting chain e) drag korun. |
| WhatsApp call connect hoy na / atke jay | MSS clamp rule ta check korun, ar `sstp-out1` er MTU 1400–1450 e set korun: `/interface sstp-client set sstp-out1 mtu=1400 mru=1400`. |
| VPN down hole WhatsApp bondho | Eta e-vabe design kora — VPN chara WhatsApp jabe na. Fallback chai hole README er "Fallback" section dek hun. |
| Forward e drop hocche | `/ip firewall filter print` e `TNRVoice: allow hotspot to VPN` rule ta `Hotspot_Sharing_Disabled_*` drop rule er **upore** ache kina dekhun. |
| `sstp-out1` pai na | Backup onno router er hole interface name alada hote pare. `01` file e `sstp-out1` string ta replace korun. |

## Fallback (VPN down hole main ISP diye jabe)

Default route ta `routing-table=TNRVoice` e ache, tai VPN down hole marked packet drop hobe.
Fallback chaile ei route ta muchhe din:

```
/ip route remove [find comment="TNRVoice WhatsApp default"]
```

Tarpor marked packet main table e fallback korbe (mane VPN down hole WhatsApp main ISP
diye jabe). **Note:** eita korle VPN er original uddesho (voice traffic VPN diye pathano)
fail korle leak hobe — business decision apnar.

## Naming change korte chaile

`01-install-whatsapp-vpn.rsc` file e ei duita name change korlei hobe:

- `TNRVoice` → routing table name (existing `VoiceRoute`/`vpnX` reuse korte chaile)
- `WA_DST` → address-list name

Jodi existing `vpnX` list + `VoiceRoute` table reuse korte chan:
`WA_DST` → `vpnX`, `TNRVoice` → `VoiceRoute`, ar route/table creation er `:if` block duita
comment out kore din (karon oigulo agei ache).

## Rollback

```
/import file-name=02-remove-whatsapp-vpn.rsc
```

## Security note

`.backup` file e VPN username/password ache. Ei folder e kono credential rakha hoy nai —
router e age thekei ache, script e kono password nei. `.backup` file ta public repo/cloud e
share korben na; MEGA sync theke alada rakha bhalo.
