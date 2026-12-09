"""Regenerate the marker images (Pillow): python3 make-markers.py"""
from PIL import Image, ImageDraw

M, G = (255, 0, 255), (0, 255, 0)


def frame(w, h, label):
    im = Image.new('RGB', (w, h))
    d = ImageDraw.Draw(im)
    for y in range(h):
        c = int(60 + 120 * y / h)
        d.line([(0, y), (w, y)], fill=(30, c, 160))
    m = min(w, h)
    b, s = max(4, m // 40), max(12, m // 7)
    d.rectangle([0, 0, w - 1, h - 1], outline=M, width=b)
    for x, y in [(0, 0), (w - s, 0), (0, h - s), (w - s, h - s)]:
        d.rectangle([x, y, x + s - 1, y + s - 1], fill=G)
    d.ellipse([w // 2 - m // 6, h // 2 - m // 6, w // 2 + m // 6, h // 2 + m // 6], fill=(255, 200, 0))
    d.text((s + b, s + b), label, fill=(255, 255, 255))
    return im


for name, (w, h) in {'fb-landscape': (1200, 630), 'fb-square': (1080, 1080), 'fb-portrait': (1080, 1350), 'fb-tall': (720, 1280), 'fb-wide': (1500, 450)}.items():
    frame(w, h, name).save(name + '.jpg', quality=90)
yt = Image.new('RGB', (480, 360), (0, 0, 0))
yt.paste(frame(480, 270, '16:9 frame'), (0, 45))
yt.save('yt-hqdefault.jpg', quality=92)
sh = Image.new('RGB', (480, 360), (0, 0, 0))
sh.paste(frame(202, 360, 'short'), (139, 0))
sh.save('yt-short-hqdefault.jpg', quality=92)
