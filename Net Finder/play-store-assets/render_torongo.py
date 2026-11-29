import os, re, subprocess, tempfile, xml.etree.ElementTree as ET

SRC = r"C:\xampp\htdocs\Net Finder\app\src\main\res\drawable\ic_torongo.xml"
OUT = r"C:\xampp\htdocs\Net Finder\play-store-assets\torongo-logo.png"
EDGE = r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"

NS = "{http://schemas.android.com/apk/res/android}"
tree = ET.parse(SRC)
root = tree.getroot()
vw = float(root.get(NS + "viewportWidth") or root.get("viewportWidth"))
vh = float(root.get(NS + "viewportHeight") or root.get("viewportHeight"))

scale = 2
W, H = int(vw * scale), int(vh * scale)

paths = []
for p in root.findall("path"):
    d = p.get(NS + "pathData")
    fill = p.get(NS + "fillColor") or "#000000"
    ftype = p.get(NS + "fillType")
    rule = ' fill-rule="evenodd"' if ftype and ftype.lower() == "evenodd" else ""
    paths.append(f'<path d="{d}" fill="{fill}"{rule}/>')

svg = (f'<svg xmlns="http://www.w3.org/2000/svg" width="{W}" height="{H}" '
       f'viewBox="0 0 {vw:g} {vh:g}">' + "".join(paths) + "</svg>")

html = ('<!doctype html><html><head><meta charset="utf-8">'
        '<style>html,body{margin:0;padding:0;background:transparent}</style></head>'
        f'<body>{svg}</body></html>')

tmp = tempfile.mkdtemp(prefix="torongo_")
html_path = os.path.join(tmp, "logo.html")
with open(html_path, "w", encoding="utf-8") as f:
    f.write(html)

subprocess.run([
    EDGE, "--headless=new", "--disable-gpu", "--hide-scrollbars",
    "--force-device-scale-factor=1",
    "--default-background-color=00000000",
    f"--user-data-dir={os.path.join(tmp,'profile')}",
    f"--window-size={W},{H}",
    f"--screenshot={OUT}",
    "file:///" + html_path.replace("\\", "/"),
], check=True)

print("rendered", OUT, W, "x", H, "exists=", os.path.exists(OUT),
      os.path.getsize(OUT) if os.path.exists(OUT) else 0)
