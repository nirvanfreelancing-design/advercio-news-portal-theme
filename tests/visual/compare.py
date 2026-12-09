"""Build side-by-side sheets: reference (left) vs staging screenshot (right).

Usage (after tests/e2e/visual.test.js has written dist/visual/*.png):
    python3 tests/visual/compare.py
Requires Pillow. Output: dist/visual/compare-desktop.png, compare-mobile.png.
"""
import os
from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
REF = os.path.join(ROOT, 'design-references')
OUT = os.path.join(ROOT, 'dist', 'visual')


def sheet(ref, ours, name):
    w = ref.width + ours.width + 12
    h = max(ref.height, ours.height)
    canvas = Image.new('RGB', (w, h), 'white')
    canvas.paste(ref, (0, 0))
    canvas.paste(ours, (ref.width + 12, 0))
    canvas.save(os.path.join(OUT, name))


desktop_ref = Image.open(os.path.join(REF, 'desktop-homepage.webp')).convert('RGB')
desktop = Image.open(os.path.join(OUT, 'home-1199.png')).convert('RGB').crop((0, 0, 1199, desktop_ref.height))
sheet(desktop_ref, desktop, 'compare-desktop.png')

# The mobile reference is a phone mock-up: crop to the screen and scale to 390px.
mobile_ref = Image.open(os.path.join(REF, 'mobile-homepage.webp')).convert('RGB').crop((131, 88, 894, 1432))
mobile_ref = mobile_ref.resize((390, round(mobile_ref.height * 390 / mobile_ref.width)))
mobile = Image.open(os.path.join(OUT, 'home-390.png')).convert('RGB').crop((0, 0, 390, mobile_ref.height))
sheet(mobile_ref, mobile, 'compare-mobile.png')
print('Wrote', os.path.join(OUT, 'compare-desktop.png'), 'and compare-mobile.png')
