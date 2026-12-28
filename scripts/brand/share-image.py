#!/usr/bin/env python3
"""
Make the picture shown when a link to the site is shared: the packs of the home
hero, with the logo on the empty side. 1200x630, the size social networks ask for.

    python3 scripts/brand/share-image.py    ->  assets/brand/share-image.jpg

Needs Pillow. The source images are only read. To replace the picture on the site,
delete the attachment "share-image" and run `make media`.
"""

from pathlib import Path

from PIL import Image

ASSETS = Path(__file__).resolve().parents[2] / "assets"
WIDTH, HEIGHT = 1200, 630

photo = Image.open(ASSETS / "home/home-hero-desktop-en.webp").convert("RGB")
logo = Image.open(ASSETS / "brand/dream-logo.png").convert("RGBA")

# The full height of the photo, from its end side, where the packs stand.
crop_width = round(photo.height * WIDTH / HEIGHT)
image = photo.crop((photo.width - crop_width, 0, photo.width, photo.height)).resize((WIDTH, HEIGHT), Image.LANCZOS)

logo.thumbnail((330, 330), Image.LANCZOS)
image.paste(logo, (48, (HEIGHT - logo.height) // 2 - 30), logo)

target = ASSETS / "brand/share-image.jpg"
image.save(target, quality=88, optimize=True, progressive=True)
print(f"wrote {target.relative_to(ASSETS.parent)} ({target.stat().st_size // 1024} KB)")
