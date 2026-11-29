# MAC Fix Helper — Astha Net Hotspot

হটস্পট ইউজারদের "random MAC" সমস্যার সমাধানের জন্য অ্যাপ।
একই কোড থেকে **দুই রকম APK** বের হয়:

| APK | ফ্লেভার | কী থাকে | কোথায় দেবেন |
|---|---|---|---|
| `Device-MAC-PLAY-v1.4.apk` | `store` | শুধু গাইড + MAC যাচাই, **কোনো permission নেই** | Google Play Store |
| `Device-MAC-AUTO-v1.4.apk` | `auto` | উপরের সব + **⚡ এক বাটনে Device MAC সেট** (Accessibility) | সরাসরি sideload (WhatsApp / ওয়েবসাইট) |

> **কেন আলাদা?** Google Play-এর *AccessibilityService API* নীতি অনুযায়ী অন্য অ্যাপের
> স্ক্রিনে নিজে ট্যাপ করার কাজে Accessibility ব্যবহার নিষিদ্ধ। তাই `PLAY` বিল্ডটা
> approved হবে, আর `AUTO` বিল্ডটা ইউজারকে সরাসরি দিতে হবে।

---

## হোম স্ক্রিন

অ্যাপ খুললে শুধু একটা বড় বাটন:

```
      ┌──────────────────┐
      │   Device MAC     │
      │   Click করুন      │
      └──────────────────┘
             গাইড
```

- **Device MAC** → auto বিল্ডে সরাসরি ফিক্স শুরু করে, store বিল্ডে গাইড খোলে।
- নিচের ছোট **গাইড** লেখাটায় ট্যাপ করলে বাকি সব (ধাপ, MAC যাচাই, Wi-Fi সেটিংস, Forget-ওয়ার্নিং) ভিতরে ঢুকে যায়।

## অ্যাপের তিনটা অংশ

**১) ⚡ এক বাটনে ঠিক করুন** (`auto` বিল্ডে)
- অ্যাপ নিজে Wi-Fi সেটিংস খুলে যায়
- তারপর নিজেই ট্যাপ করে: `<নেটওয়ার্ক>` → `Privacy` / `MAC address type` → `Use device MAC`
- কাজ শেষে ফিরে এসে "✅ Device MAC সেট হয়েছে" দেখায়
- ৩০ সেকেন্ডে খুঁজে না পেলে থেমে যায় এবং ম্যানুয়াল গাইড দেখাতে বলে
- **নিরাপত্তা:** শুধু ৩টা লেবেলের লিস্ট খোঁজে (Privacy / MAC address type / Use device MAC,
  Phone MAC, ডিভাইস MAC)। কোনো টেক্সট টাইপ করে না, পাসওয়ার্ডে হাত দেয় না,
  অন্য কোনো অ্যাপের স্ক্রিনে কিছু করে না।

**২) 📋 ধাপে ধাপে ঠিক করুন**
ফোনের Android ভার্সন (10/11/12+) আর ব্র্যান্ড (Samsung, Xiaomi/HyperOS, realme, OPPO,
vivo, OnePlus, Infinix, TECNO, Walton, Symphony) অটো-ডিটেক্ট করে সেই ফোনের সঠিক
settings path দেখায়।

**৩) 🔍 MAC যাচাই**
রাউটারের `Hotspot → Active` পেজে যে MAC দেখছেন সেটা লিখলে বলে দেয় সেটা
ফোনের আসল MAC নাকি নিজে বানানো random MAC (প্রথম octet-এর ২য় বিট = locally administered)।

---

## সাইন করা APK

- `Device-MAC-PLAY-v1.4.apk` — package `net.astha.machelper`
- `Device-MAC-AUTO-v1.4.apk` — package `net.astha.machelper.auto`
  (আলাদা package, তাই একসাথে install করা যায়)
- versionCode 5 · versionName 1.4 · minSdk 21 (Android 5) · targetSdk 34

`keystore/macfix-release.jks` — alias `macfix`, password `asthanet2026` (`keystore.properties`)।
**এই ফাইলটা হারাবেন না** — হারালে পরে নতুন version দিয়ে পুরোনো app update করা যাবে না।

## Build

```
build-apk.bat            :: দুইটা release APK
build-apk.bat store      :: শুধু Play Store বিল্ড
build-apk.bat auto       :: শুধু sideload বিল্ড
build-apk.bat debug      :: debug বিল্ড
```
SDK অন্য জায়গায় থাকলে: `set ANDROID_SDK=D:\android-sdk` তারপর চালান।
Android Studio দিয়ে খুললেও চলবে (`gradlew.bat assembleAutoRelease`)।

## Play Store-এ দেওয়ার আগে যা লাগবে

1. Play Console account ($25 একবার)।
2. `store` বিল্ডই আপলোড করবেন — `auto` বিল্ড **কখনো নয়** (Accessibility নীতিতে reject হবে)।
3. Privacy policy URL (অ্যাপ কোনো ডেটা সংগ্রহ করে না — Data safety ফর্মে "No data collected")।
4. Content rating প্রশ্নপত্র + App access (কোনো login নেই)।
5. নতুন ব্যক্তিগত ডেভেলপার account হলে **closed testing ১২ জন টেস্টার, ১৪ দিন** লাগবে।

## সীমাবদ্ধতা (সত্যি কথা)

- root ছাড়া Android-এ MAC **বদলানো** সম্ভব নয়; শুধু "Use device MAC" সেটিংটা বেছে দেওয়া যায়।
- `AUTO` ফ্লেভার এখনো **আসল ফোনে টেস্ট করা হয়নি** — ফোনের UI (One UI / MIUI / ColorOS)
  ভিন্ন হলে কোনো ধাপ মিস হতে পারে। ফোনে চালিয়ে জানালে লেবেল লিস্ট টিউন করে দেব।
- ইউজারকে বলুন **"Forget network" না করতে** — Forget করলে ফোন আবার নতুন random MAC বানায়।

## ফাইল স্ট্রাকচার

```
app/src/main/java/net/astha/machelper/
    MainActivity.java       হোম (auto উপলব্ধ হলে ⚡ কার্ড দেখায়)
    StepsActivity.java      ধাপের লিস্ট
    MacCheckActivity.java   MAC যাচাই
    Guide.java              ভার্সন + ব্র্যান্ড অনুযায়ী ধাপের টেক্সট
    MacUtil.java            MAC parse + random/real পার্থক্য
    DeviceInfo.java         ফোনের তথ্য + ব্র্যান্ড family
app/src/auto/java/...       AutoFixService.java (৩০ সেকেন্ড টাইমআউট, লেবেল whitelist)
                            AutoFix.java  (available = true)
app/src/store/java/...      AutoFix.java  (available = false → কার্ড লুকানো)
app/src/auto/AndroidManifest.xml   Accessibility service declaration
```
