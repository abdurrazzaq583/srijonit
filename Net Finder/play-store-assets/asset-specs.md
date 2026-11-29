# Google Play — Graphic Asset Specifications (Net Finder)

Upload these under **Play Console → Store settings / Main store listing**.
All files must be PNG (or JPEG where noted) with **no transparency** for the
icon and feature graphic, and no device frames.

## Ready-to-upload files (already generated in this folder)
| File | Use |
|---|---|
| `app-icon-512.png` | App icon, 512×512, full-bleed (Play masks it) — **upload this** |
| `feature-graphic-1024x500.png` | Feature graphic, 1024×500 (also `.jpg`) |
| `app-icon-512-transparent.png` | Optional icon variant with transparent corners |

Still needed (must be captured on a real device): **phone screenshots** (see §3).

---

## 1) App icon
| Spec | Value |
|---|---|
| File | `app-icon-512.png` |
| Size | **512 × 512 px** (exact) |
| Format | 32-bit PNG with alpha **allowed**, no transparency required to be removed |
| Max file size | 1 MB |
| Notes | Rounded corners are applied by Play — do **not** add your own rounded mask. Keep the speedometer mark centred with ~10% padding. |

Source in repo: `app/src/main/res/drawable/ic_speedometer.xml` (vector).
`app-icon-512.png` is already generated from this mark (full-bleed, no
transparency). Regenerate any time with `make_assets.py` (Pillow).

---

## 2) Feature graphic (required)
| Spec | Value |
|---|---|
| File | `feature-graphic-1024x500.png` |
| Size | **1024 × 500 px** (exact) |
| Format | PNG or JPEG, **no transparency** |
| Notes | Shown at the top of the listing and in some promos. Keep text/logo within the central safe area; important content may be cropped on some surfaces. |

---

## 3) Phone screenshots (minimum 2, up to 8)
| Spec | Value |
|---|---|
| Aspect ratio | 9:16 (portrait) |
| Min dimension | 320 px |
| Max dimension | 3840 px |
| Recommended | **1080 × 1920 px** or **1440 × 2560 px** |
| Format | PNG or JPEG |
| Notes | Capture real screens: Traffic (per-app IPs), Ping (live graph), Speed (speedometer), Device (RAM/storage/CPU), Report. Add a short caption overlay if desired. |

---

## 4) Optional: 7-inch / 10-inch tablet screenshots
| Spec | Value |
|---|---|
| 7" | 1024 × 600 – 3840 px, ratio up to 16:9 |
| 10" | 1280 × 800 – 3840 px, ratio up to 16:9 |
| Notes | Recommended if you want the app featured on tablets. |

---
## 5) Play Store video (optional)

- One YouTube URL (public or unlisted), 30–120 seconds landscape.
- NOTE: this is the store **trailer**. The **VpnService policy/declaration video**
  required in the Play Console form is a separate, screen-recorded clip **90
  seconds or shorter** (launch → disclosure → decline → re-prompt → accept →
  system VPN dialog → live monitoring → notification stop). Do not reuse the
  trailer for the declaration form.

---

## Suggested screenshot captions
1. "See exactly which apps and IPs are active"
2. "Test real download / upload speed"
3. "Continuous ping with jitter & packet loss"
4. "Live device health: RAM, storage, CPU"
5. "One-tap diagnostic report (text / PDF)"

---

## Exporting the icon from the vector source
```bash
# From the project root, using Android Studio:
#   right-click res/drawable/ic_speedometer.xml
#   → Create Adaptive/Play icon, or export a 512x512 PNG via Vector Asset / Image Asset.
#
# Or with a local tool (example):
#   magick -background none -density 384 ic_speedometer.svg -resize 512x512 app-icon-512.png
```
