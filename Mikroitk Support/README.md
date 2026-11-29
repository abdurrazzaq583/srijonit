# Mikroitk Support

Torongo Hotspot Billing-এর অধীনে যে যে MikroTik ডিভাইস/গ্রাহকের অ্যাক্সেস দেওয়া হবে, প্রতিটির জন্য আলাদা আলাদা করে ডকুমেন্ট রাখার ফোল্ডার।

## ফোল্ডার কাঠামো

```text
Mikroitk Support\
  README.md                         <- এই ফাইল
  Astha Net\
    hs-vlan602_HS_pool_report.md     <- IP pool / next pool রিপোর্ট
```

নতুন গ্রাহক/ডিভাইস যোগ করার সময় নতুন সাব-ফোল্ডার বানানো হবে:
`Mikroitk Support\<Customer Name>\<Site or Device>\...`

## কাজের নিয়ম

1. **প্রথমে শুধু পড়া (read-only):** API দিয়ে তথ্য সংগ্রহ করে রিপোর্ট তৈরি করা হয়। কোনো pool/IP/রুল ডিলিট বা পরিবর্তন করা হয় না।
2. **রিপোর্ট অনুমোদন:** ডিলিট বা পরিবর্তনের আগে আমি রিপোর্ট দেব এবং স্পষ্ট অনুমোদন নেব।
3. **পরিবর্তনের পর যাচাই:** `/ip/pool/used`, `/ip/hotspot/active`, `/ip/dhcp-server/lease` আবার চেক করা হবে।
4. **ক্রেডেনশিয়াল নীতি:** API ইউজারনেম/পাসওয়ার্ড MEGA ফোল্ডারে কখনো লেখা হয় না। টুল/স্ক্রিপ্ট ও raw snapshot রাখা হয় `C:\Users\HJ\AppData\Local\opencode-runtime\mikroitk-support\` (MEGA-র বাইরে)।

## বর্তমানে সংযুক্ত ডিভাইস

- Astha Net — `vpn.torongo.app:50005` (RouterOS API), RouterOS 7.25.1, CCR1009-7G-1C-1S+
  - Hotspot server: `hs-vlan602_HS`
  - বিস্তারিত: `Astha Net\hs-vlan602_HS_pool_report.md`
