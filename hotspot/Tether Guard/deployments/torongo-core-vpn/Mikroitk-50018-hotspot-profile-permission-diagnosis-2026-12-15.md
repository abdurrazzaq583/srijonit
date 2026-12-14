# `50018` — HotSpot profile / login page change not possible: permission diagnosis

Router: `vpn.torongo.app:50018` · identity `Mikroitk-8c681125-38e2-4034-8bd2-d8dd1b8bc58a` · RouterOS **`7.23.7 (long-term)`** · clock `2026-12-15 03:28` Asia/Dhaka · API/Winbox user used: `wifiAlamin` (password not recorded).

Workflow: **read-only only**. No configuration was changed.

## Root cause (confirmed)
`wifiAlamin` is in RouterOS user group **`read`**:

```text
/user/print
  wifiAlamin   group=read   disabled=false
  alaminhossan group=full   disabled=false

/user/group/print
  read  policy=local,telnet,ssh,reboot,read,test,winbox,password,web,sniff,sensitive,api,romon,rest-api,!ftp,!write,!policy
  full  policy=local,telnet,ssh,ftp,reboot,read,write,policy,test,winbox,password,web,sniff,sensitive,api,romon,rest-api
```

Key missing rights for `wifiAlamin`:

| Right | Missing | Effect |
|---|---|---|
| `write` | `!write` | Cannot add/edit `/ip/hotspot`, `/ip/hotspot/profile`, or change `html-directory` |
| `ftp` | `!ftp` | Cannot list/upload HotSpot HTML files → `/file/print` returned empty |
| `policy` | `!policy` | Cannot change own or others' group/policies |

Active sessions at check time: `wifiAlamin` via Winbox `10.10.0.1` and via API `10.10.0.1`, both `group=read`. So both GUI and API are read-only.

## Existing HotSpot state (read-only)
Two servers, both using profile `default`:

| Server | Interface | Profile | State |
|---|---|---|---|
| `hotspot1` | `VLAN-1012-Hotspot` | `default` | `invalid=false`, `disabled=false` |
| `hs-ether4-hot-Router` | `ether4-hot-Router` | `default` | `invalid=false`, `disabled=false` |

HotSpot profile `default`:

```text
dns-name=alaminwifi.login
html-directory=alamin-wifi-offline-portal-2026-12-14 (1)
html-directory-override=
login-by=mac,http-pap
use-radius=true
radius-accounting=true
NAS-Port-Type=wireless-802.11
```

`default=true` means the profile cannot be deleted, but it **can be edited** with `write` permission. No RouterOS lock is preventing the edit — only the user policy.

## Why login page cannot be changed
Changing a HotSpot login page needs two things:
1. Upload/replace HTML files under a directory on the router → needs **`ftp`** policy.
2. Point the profile to that directory via `html-directory` or `html-directory-override` → needs **`write`** policy.

`wifiAlamin` has neither. `/file/print` returned no entries, which is consistent with `!ftp`.

## Solutions
1. **Use the existing full-access user `alaminhossan`** (group `full`) — recommended.
2. Ask a `full`-group admin to change `wifiAlamin` group to `full`, or at minimum to `write` **plus** enable `ftp`:
   ```routeros
   /user/set wifiAlamin group=full
   # OR, minimal for this job:
   /user/group/set write policy=...,ftp,write,...
   /user/set wifiAlamin group=write
   ```
   Only a user with `policy` right can do this.
3. If only profile config (not file upload) is needed, `write` group is enough.

## After getting write access
Typical change sequence (with backup first):

```routeros
/system backup save name=before-hs-portal-change-50018
/ip hotspot profile/set default html-directory="alamin-wifi-offline-portal-2026-12-14 (1)"
# or upload new folder via FTP, then:
/ip hotspot profile/set default html-directory-override="<new-folder>"
```

Existing active HotSpot clients are not disconnected by a profile edit; new logins pick up the new page.

## Note
RADIUS `use-radius=true` is unrelated to the permission problem. The portal change is local RouterOS file/profile work. No RADIUS server-side change was attempted.
