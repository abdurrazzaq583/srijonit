# SECURITY — পড়ে নিন

এই টুল ইচ্ছাকৃতভাবেই **full remote control** দেয় (shell + filesystem + TCP)।
তাই এটা যেভাবে deploy করবেন সেটাই নিরাপত্তার আসল নিয়ন্ত্রণ।

## নিয়ম

1. **Token কখনো শেয়ার/কমিট করবেন না।**
   টোকেন শুধু `C:\ProgramData\PCAgent\agent.json`-এ থাকে (MEGA-র বাইরে)।
   ফাইলটা কোথাও পেস্ট/আপলোড করবেন না। লিক হলে:
   ```powershell
   # PC-তে নতুন টোকেন বসান
   notepad C:\ProgramData\PCAgent\agent.json     # "token": "..." বদলান
   schtasks /End /TN PCAgent ; schtasks /Run /TN PCAgent
   ```

2. **পাবলিক পোর্ট খোলা রাখবেন না অকারণে।**
   hub-এ dst-nat `20777`-এর বদলে চাইলে SSH/টানেলের ভেতর থেকেই ঢুকতে পারেন,
   অথবা source-IP restrict করুন:
   ```rsc
   /ip firewall filter add chain=forward protocol=tcp dst-port=8777 \
       src-address=<আপনার নিজের IP> action=accept
   ```

3. **`allowExec` / `allowFs` / `allowTcp` আলাদা করে বন্ধ করা যায়।**
   শুধু মনিটরিং দরকার হলে `agent.json`-এ `"allowExec": false` দিন।

4. **TCP target restrict** — ডিফল্টে শুধু private IP (`10/8`, `172.16/12`,
   `192.168/16`, loopback)। বাইরের কোনো হোস্টে টানেল করতে চাইলে
   `"tcpAllowCidr": ["1.2.3.0/24"]` দিয়ে স্পষ্টভাবে অনুমতি দিন।

5. **SSTP-ই এনক্রিপশন দিচ্ছে।** API প্লেইন HTTP, কিন্তু ট্রাফিক SSTP টানেলের
   ভেতর দিয়ে যায় (AES)। পাবলিক পোর্টে সরাসরি HTTP রাখলে টোকেন প্লেইনটেক্সটে
   যাবে — তাই হয় hub-এ TLS terminate করুন, নয়তো শুধু টানেলের IP থেকে অ্যাক্সেস
   দিন (dst-nat বাদ দিন, AI-কে hub-এ ঢুকিয়ে দিন)।

6. **এই টুল কারও অজান্তে কারও PC-তে বসাবেন না।** নিজের/নিজের প্রতিষ্ঠানের
   ডিভাইসেই ব্যবহার করুন। অন্যের মেশিনে অনুমতি ছাড়া ইনস্টল করা
   বাংলাদেশের Cyber Security Act ও অন্য যেকোনো জায়গায় অপরাধ।

## কী কী এক্সপোজ হয়

| endpoint | ক্ষমতা |
|---|---|
| `/exec` | SYSTEM/Admin হিসেবে যেকোনো কমান্ড |
| `/fs/get`,`/fs/put`,`/fs/list` | পুরো ডিস্ক পড়া/লেখা |
| `/tcp` | LAN-এর যেকোনো private IP:port-এ raw TCP |
| `/devices` | ARP টেবিল (LAN ইনভেন্টরি) |

মানে টোকেন = ওই PC-র সম্পূর্ণ নিয়ন্ত্রণ। পাসওয়ার্ডের মতোই সামলান।
