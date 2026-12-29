#!/usr/bin/env python3
"""Generate a crisp glowing cyan code-screen texture for the 3D Penguin's tablet."""
import os
from PIL import Image, ImageDraw, ImageFilter

W, H = 1024, 680
OUT_PATH = os.path.join(
    os.path.dirname(os.path.dirname(os.path.abspath(__file__))),
    "public",
    "textures",
    "tablet-code.png",
)
os.makedirs(os.path.dirname(OUT_PATH), exist_ok=True)

# 1. Base luminous cyan-azure gradient matching fotoPerfil.jpg
img = Image.new("RGBA", (W, H), (10, 145, 220, 255))
px = img.load()
for y in range(H):
    ty = y / (H - 1)
    for x in range(W):
        tx = x / (W - 1)
        # Diagonal glowing gradient: deeper cyan-blue top-left -> bright neon cyan center/bottom
        diag = 0.55 * tx + 0.45 * ty
        # Soft center radial glow
        dx = (tx - 0.48) * 1.4
        dy = (ty - 0.50) * 1.4
        rad = max(0.0, 1.0 - (dx * dx + dy * dy))
        r = int(min(255, 8 + 26 * diag + 34 * rad))
        g = int(min(255, 148 + 72 * diag + 38 * rad))
        b = int(min(255, 224 + 28 * diag + 12 * rad))
        px[x, y] = (r, g, b, 255)

# 2. Subtle tech grid & scanlines
overlay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
od = ImageDraw.Draw(overlay)
for y in range(0, H, 10):
    od.line([(0, y), (W, y)], fill=(255, 255, 255, 10), width=1)
for x in range(0, W, 64):
    od.line([(x, 0), (x, H)], fill=(190, 248, 255, 12), width=1)
img = Image.alpha_composite(img, overlay)

# 3. Crisp stylized code blocks (drawn to glow layer + crisp layer)
code_layer = Image.new("RGBA", (W, H), (0, 0, 0, 0))
cd = ImageDraw.Draw(code_layer)

# Top window bar dots & header
cd.rounded_rectangle([34, 28, W - 34, H - 28], radius=20, outline=(185, 248, 255, 130), width=3)
cd.line([(34, 82), (W - 34, 82)], fill=(185, 248, 255, 95), width=2)
for i, c in enumerate([(255, 130, 130, 220), (255, 225, 125, 220), (150, 255, 195, 220)]):
    cx = 68 + i * 28
    cd.ellipse([cx - 8, 48, cx + 8, 64], fill=c)
cd.rounded_rectangle([180, 49, 430, 63], radius=6, fill=(215, 250, 255, 150))

# Stylized code lines: (row_index, indent_level, segments[(width, alpha_or_color)])
bright = (238, 252, 255, 245)
mid = (175, 244, 255, 220)
soft = (120, 232, 255, 175)
accent = (255, 240, 175, 235)

lines = [
    (0, 0, [(95, accent), (165, bright), (75, mid)]),
    (1, 1, [(125, bright), (90, mid), (190, soft)]),
    (2, 1, [(80, mid), (240, bright), (65, accent)]),
    (3, 2, [(160, bright), (110, soft), (130, mid)]),
    (4, 2, [(210, mid), (95, bright)]),
    (5, 1, [(60, accent)]),
    (6, 0, []),
    (7, 0, [(110, accent), (185, bright), (120, mid)]),
    (8, 1, [(145, bright), (170, soft), (85, mid)]),
    (9, 2, [(95, mid), (210, bright), (105, soft)]),
    (10, 2, [(175, bright), (90, accent)]),
    (11, 1, [(135, mid), (160, bright)]),
    (12, 0, [(55, accent)]),
    (13, 0, [(180, soft), (120, bright)]),
]

start_x = 76
start_y = 114
line_h = 34
bar_h = 14

for row, indent, segs in lines:
    y = start_y + row * line_h
    # Line number dot/tick
    cd.rounded_rectangle([48, y + 3, 62, y + bar_h - 3], radius=3, fill=(180, 245, 255, 110))
    x = start_x + indent * 42
    for seg_w, col in segs:
        cd.rounded_rectangle([x, y, x + seg_w, y + bar_h], radius=7, fill=col)
        x += seg_w + 18

# Blinking cursor block on last line
cd.rounded_rectangle([start_x + 325, start_y + 13 * line_h - 2, start_x + 342, start_y + 13 * line_h + bar_h + 2], radius=3, fill=(255, 255, 255, 255))

# Bottom-right holographic mini-widget box (matching fotoPerfil.jpg!)
bx1, by1, bx2, by2 = W - 196, H - 178, W - 58, H - 52
cd.rounded_rectangle([bx1, by1, bx2, by2], radius=14, fill=(10, 125, 195, 140), outline=(215, 252, 255, 235), width=4)
# Mini geometric pattern inside widget
for gy in range(3):
    for gx in range(3):
        if (gx + gy) % 2 == 0 or (gx == 1 and gy == 1):
            px1 = bx1 + 22 + gx * 33
            py1 = by1 + 20 + gy * 30
            cd.rounded_rectangle([px1, py1, px1 + 22, py1 + 20], radius=4, fill=(215, 252, 255, 225))

# Add subtle glow bloom behind code
glow = code_layer.filter(ImageFilter.GaussianBlur(radius=6))
img = Image.alpha_composite(img, glow)
img = Image.alpha_composite(img, code_layer)

# 4. Diagonal subtle glass reflection sheen
sheen = Image.new("RGBA", (W, H), (0, 0, 0, 0))
sd = ImageDraw.Draw(sheen)
sd.polygon([(0, 0), (420, 0), (140, H), (0, H)], fill=(255, 255, 255, 20))
sd.polygon([(470, 0), (540, 0), (260, H), (190, H)], fill=(255, 255, 255, 14))
img = Image.alpha_composite(img, sheen)

img.convert("RGB").save(OUT_PATH, "PNG", optimize=True)
print(f"Saved tablet texture to {OUT_PATH} ({W}x{H})")
