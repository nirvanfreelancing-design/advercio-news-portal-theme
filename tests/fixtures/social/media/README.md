Marker images for `tests/e2e/media.test.js` (staging only, served through
`tests/seed/mu-anp-test-social-images.php`). Each frame has a magenta border and
green corner squares (1/7 of the short side), so a test can tell from pixels
whether every corner of the image is visible.

- `fb-landscape` 1200×630, `fb-square` 1080×1080, `fb-portrait` 1080×1350 (4:5),
  `fb-tall` 720×1280 (9:16), `fb-wide` 1500×450 (10:3).
- `yt-hqdefault` 480×360 with a 16:9 frame between 45px black bars, like YouTube's hqdefault.jpg.
- `yt-short-hqdefault` 480×360 with a vertical frame (x 139–340) between black side bars.

Regenerate with `python3 make-markers.py` (Pillow).
