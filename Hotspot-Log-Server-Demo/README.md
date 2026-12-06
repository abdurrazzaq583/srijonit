# Hotspot Log Server Demo (HTML/CSS/JS)

Dummy-data demo for BTRC-style hotspot log reporting.

## Run
- Open `index.html` in a browser (double-click).

## What you can see/filter
- Hotspot user (username/mobile/name/NID)
- Device (MAC, device type, hostname)
- Time (activity time, login/logout, date range filter)
- Network (assigned private IP, public NAT IP:Port)
- Visited site (domain) and destination IP:Port
- Router/NAS and AP/location
- Protocol and quick search across all columns
- Export filtered rows to CSV

## Files
- `index.html` - UI layout
- `style.css` - styling
- `app.js` - dummy log data + filter/export logic

Note: Demo only. Real deployment should ingest MikroTik/syslog/NAT logs and store them securely.