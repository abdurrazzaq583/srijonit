import glob, os, shutil
from PIL import Image, ImageDraw

SHOTS = r"C:\xampp\htdocs\Net Finder\play-store-assets\screenshots"
BACKUP = r"C:\Users\HJ\AppData\Local\Temp\opencode\shots_backup"
TW, TH = 1080, 1920


def avg_col(im, x):
    px = im.load()
    n = im.height
    r = sum(px[x, y][0] for y in range(n)) // n
    g = sum(px[x, y][1] for y in range(n)) // n
    b = sum(px[x, y][2] for y in range(n)) // n
    return (r, g, b)


os.makedirs(BACKUP, exist_ok=True)
for p in sorted(glob.glob(os.path.join(SHOTS, "*.png"))):
    name = os.path.basename(p)
    if name.startswith("_"):
        continue
    im = Image.open(p).convert("RGB")
    w, h = im.size
    if (w, h) == (TW, TH):
        print(name, "already", (w, h))
        continue

    shutil.copy2(p, os.path.join(BACKUP, name))

    scale = min(TW / w, TH / h)
    nw, nh = round(w * scale), round(h * scale)
    resized = im.resize((nw, nh), Image.LANCZOS)

    canvas = Image.new("RGB", (TW, TH), avg_col(im, 0))
    d = ImageDraw.Draw(canvas)
    lc, rc = avg_col(im, 0), avg_col(im, w - 1)
    d.rectangle([0, 0, TW // 2, TH], fill=lc)
    d.rectangle([TW // 2, 0, TW, TH], fill=rc)
    canvas.paste(resized, ((TW - nw) // 2, (TH - nh) // 2))
    canvas.save(p, "PNG")
    print(name, f"{w}x{h} -> {TW}x{TH} (content {nw}x{nh}, pad {(TW-nw)//2}px sides)")

print("backup of originals:", BACKUP)
