import os
from PIL import Image, ImageDraw, ImageFont

OUT = r"C:\xampp\htdocs\Net Finder\play-store-assets"
os.makedirs(OUT, exist_ok=True)
TORONGO = os.path.join(OUT, "torongo-logo.png")

BRAND = (11, 79, 212)
BRAND_DARK = (6, 40, 120)
LIGHT = (248, 250, 252)
BLUE_BORDER = (0, 82, 255)
TRACK = (203, 213, 225)
TICK = (100, 116, 139)
TICK_C = (51, 65, 85)
NEEDLE = (239, 68, 68)
PIVOT = (15, 23, 42)
GREEN = (16, 185, 129)


def font(bold, size):
    candidates = (
        [r"C:\Windows\Fonts\segoeuib.ttf", r"C:\Windows\Fonts\arialbd.ttf",
         r"C:\Windows\Fonts\DejaVuSans-Bold.ttf"]
        if bold else
        [r"C:\Windows\Fonts\segoeui.ttf", r"C:\Windows\Fonts\arial.ttf",
         r"C:\Windows\Fonts\DejaVuSans.ttf"]
    )
    for c in candidates:
        if os.path.exists(c):
            return ImageFont.truetype(c, size)
    return ImageFont.load_default()


def draw_mark(d, ox, oy, s):
    def P(x, y):
        return (ox + x * s, oy + y * s)

    # speedometer arc (top half)
    d.arc([ox + 106 * s, oy + 160 * s, ox + 406 * s, oy + 460 * s],
          start=180, end=360, fill=TRACK, width=max(1, int(24 * s)))
    for cx, cy in [(130, 310), (382, 310)]:
        x, y = P(cx, cy); r = 12 * s
        d.ellipse([x - r, y - r, x + r, y + r], fill=TRACK)

    # tick marks
    for cx, cy, r, col in [(165, 185, 5, TICK), (210, 140, 5, TICK),
                           (256, 125, 6, TICK_C), (302, 140, 5, TICK),
                           (347, 185, 5, TICK)]:
        x, y = P(cx, cy); rr = r * s
        d.ellipse([x - rr, y - rr, x + rr, y + rr], fill=col)

    # needle
    d.polygon([P(248, 245), P(340, 155), P(264, 245)], fill=NEEDLE)
    x1, y1 = P(256, 245); x2, y2 = P(340, 155)
    d.line([x1, y1, x2, y2], fill=NEEDLE, width=max(1, int(8 * s)))

    # center pivot
    x, y = P(256, 245); r = 26 * s
    d.ellipse([x - r, y - r, x + r, y + r], fill=(255, 255, 255))
    r = 10 * s
    d.ellipse([x - r, y - r, x + r, y + r], fill=PIVOT)

    # latency wave
    pts = [(72, 375), (155, 375), (185, 330), (215, 425), (256, 315),
           (295, 410), (325, 350), (355, 375), (440, 375)]
    pp = [P(px, py) for px, py in pts]
    d.line(pp, fill=GREEN, width=max(1, int(18 * s)), joint="curve")
    for px, py in (pp[0], pp[-1]):
        r = 9 * s
        d.ellipse([px - r, py - r, px + r, py + r], fill=GREEN)


def store_icon(size=512):
    """Full-bleed square (Play applies its own mask); no transparency."""
    img = Image.new("RGB", (size, size), LIGHT)
    d = ImageDraw.Draw(img)
    m = 0.055 * size
    r = 0.203 * size
    d.rounded_rectangle([m, m, size - m, size - m], radius=r,
                        outline=BLUE_BORDER, width=max(2, int(0.035 * size)))
    draw_mark(d, 0, 0, size / 512.0)
    return img


def squircle(size=512):
    """Icon mark on a transparent squircle (for the feature graphic)."""
    img = Image.new("RGBA", (512, 512), (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    d.rounded_rectangle([32, 32, 480, 480], radius=104, fill=LIGHT + (255,))
    d.rounded_rectangle([32, 32, 480, 480], radius=104,
                        outline=BLUE_BORDER, width=18)
    draw_mark(d, 0, 0, 1.0)
    return img.resize((size, size), Image.LANCZOS)


def feature_graphic(w=1024, h=500):
    img = Image.new("RGB", (w, h))
    d = ImageDraw.Draw(img)
    for y in range(h):
        f = y / (h - 1)
        col = tuple(int(BRAND[i] + (BRAND_DARK[i] - BRAND[i]) * f) for i in range(3))
        d.line([(0, y), (w, y)], fill=col)

    icon = squircle(300)
    img.paste(icon, (70, (h - 300) // 2), icon)

    tx = 410
    d.text((tx, 118), "Net Finder", font=font(True, 82), fill=(255, 255, 255))
    d.text((tx + 4, 226), "Network diagnostics &", font=font(False, 34),
           fill=(206, 222, 255))
    d.text((tx + 4, 266), "traffic monitor", font=font(False, 34),
           fill=(206, 222, 255))

    # green accent underline
    d.rounded_rectangle([tx + 4, 318, tx + 150, 326], radius=4, fill=GREEN)

    d.text((tx + 4, 344), "Per-app IP traffic   •   Ping & packet loss   •   Speed test",
           font=font(False, 23), fill=(255, 255, 255))

    # "Powered by [torongo logo] ISP Billing Software" pill, bottom-right
    pf = font(False, 21)
    pre, post = "Powered by", "ISP Billing Software"
    gap = 10
    pad = 16
    logo_h = 30
    logo = Image.open(TORONGO).convert("RGBA")
    logo_w = int(logo_h * logo.width / logo.height)
    logo = logo.resize((logo_w, logo_h), Image.LANCZOS)

    w1 = d.textbbox((0, 0), pre, font=pf)[2]
    w2 = d.textbbox((0, 0), post, font=pf)[2]
    pill_w = pad * 2 + w1 + gap + logo_w + gap + w2
    pill_h = logo_h + 18
    px2, py2 = w - 28, h - 24
    px1, py1 = px2 - pill_w, py2 - pill_h

    d.rounded_rectangle([px1, py1, px2, py2], radius=pill_h // 2, fill=(255, 255, 255))
    cy = (py1 + py2) // 2
    x = px1 + pad
    d.text((x, cy), pre, font=pf, fill=(74, 85, 104), anchor="lm")
    x += w1 + gap
    img.paste(logo, (int(x), int(cy - logo_h / 2)), logo)
    x += logo_w + gap
    d.text((x, cy), post, font=pf, fill=(74, 85, 104), anchor="lm")
    return img


store_icon(512).save(os.path.join(OUT, "app-icon-512.png"))
feature_graphic(1024, 500).save(os.path.join(OUT, "feature-graphic-1024x500.png"))
feature_graphic(1024, 500).save(os.path.join(OUT, "feature-graphic-1024x500.jpg"), quality=92)
squircle(512).save(os.path.join(OUT, "app-icon-512-transparent.png"))
print("done ->", OUT)
