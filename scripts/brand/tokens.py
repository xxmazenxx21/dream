#!/usr/bin/env python3
"""
Generate the Dream colour scales and audit them for WCAG AA contrast.

    python3 scripts/brand/tokens.py            # print the scales + audit
    python3 scripts/brand/tokens.py --check    # audit only, non-zero on failure

The anchors are the brand's own navy, red and light blue. To change a colour:
edit the ANCHORS or the neutrals below, run this script, and copy the printed
values into the two mirrors:
    wp-content/themes/dream/src/css/tokens.css   (Tailwind v4 @theme)
    wp-content/themes/dream/theme.json           (editor presets)

--check fails when a text/background pair drops below AA, and also when either
mirror no longer matches the values here.
"""

import colorsys
import json
import re
import sys
from pathlib import Path

THEME = Path(__file__).resolve().parents[2] / "wp-content/themes/dream"

# name: (hex, step the hex sits on).
ANCHORS = {
    "primary": ("#1B2F78", 800),
    "accent": ("#E01B24", 600),
    "highlight": ("#29ABE2", 400),
}
STEPS = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900]

# Target lightness per step. Anchors keep their own lightness; the rest are
# interpolated towards white and towards a near-black of the same hue.
LIGHTNESS = {
    50: 0.97, 100: 0.93, 200: 0.85, 300: 0.74, 400: 0.62,
    500: 0.52, 600: 0.42, 700: 0.32, 800: 0.22, 900: 0.14,
}


def hex_to_rgb(h):
    h = h.lstrip("#")
    return tuple(int(h[i:i + 2], 16) for i in (0, 2, 4))


def rgb_to_hex(rgb):
    return "#%02X%02X%02X" % rgb


def scale(anchor_hex, anchor_step):
    r, g, b = hex_to_rgb(anchor_hex)
    hue, light, sat = colorsys.rgb_to_hls(r / 255, g / 255, b / 255)
    out = {}
    for step in STEPS:
        if step == anchor_step:
            out[step] = anchor_hex.upper()
            continue
        target = LIGHTNESS[step]
        # Desaturate the palest tints and deepen the darkest shades slightly,
        # which keeps the ramp from looking chalky at one end and muddy at the other.
        if target > light:
            s = sat * (0.35 + 0.65 * (1 - (target - light) / max(1 - light, 1e-6)))
        else:
            s = min(1.0, sat * (1 + 0.25 * ((light - target) / max(light, 1e-6))))
        rr, gg, bb = colorsys.hls_to_rgb(hue, target, s)
        out[step] = rgb_to_hex(tuple(int(round(c * 255)) for c in (rr, gg, bb)))
    return out


def lum(rgb):
    def lin(c):
        c /= 255
        return c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4
    r, g, b = rgb
    return 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b)


def contrast(fg, bg):
    a, b = lum(hex_to_rgb(fg)) + 0.05, lum(hex_to_rgb(bg)) + 0.05
    return round(max(a, b) / min(a, b), 2)


def expected_tokens(scales):
    """Every colour tokens.css must define, as { token: hex }."""
    p, a, h = scales["primary"], scales["accent"], scales["highlight"]
    tokens = {
        "canvas": BG, "surface": SURFACE, "surface-alt": TINT,
        "ink": p[800], "ink-muted": MUTED, "ink-invert": "#FFFFFF",
        "line": BORDER, "line-strong": p[200],
        "primary": p[800], "primary-hover": p[900], "primary-soft": p[100],
        "accent": a[600], "accent-strong": a[700], "accent-soft": a[100],
        "highlight": h[400],
        "success": SUCCESS, "success-soft": SUCCESS_TINT, "error": ERROR, "focus": a[600],
        "whatsapp": WHATSAPP,
    }
    for name, steps in scales.items():
        tokens.update({f"{name}-{step}": value for step, value in steps.items()})
    return tokens


def mirror_errors(expected):
    """Differences between the values here and their two hand-kept copies."""
    css = (THEME / "src/css/tokens.css").read_text(encoding="utf-8")
    found = dict(re.findall(r"--color-([a-z0-9-]+):\s*(#[0-9a-fA-F]{6})", css))
    palette = json.loads((THEME / "theme.json").read_text(encoding="utf-8"))
    presets = {c["slug"]: c["color"] for c in palette["settings"]["color"]["palette"]}

    errors = []
    for token in sorted(expected.keys() | found.keys()):
        want, got = expected.get(token), found.get(token)
        if (want or "").upper() != (got or "").upper():
            errors.append(f"tokens.css  --color-{token}: {got}, expected {want}")
    for slug, got in presets.items():
        want = expected.get(slug)
        if (want or "").upper() != got.upper():
            errors.append(f"theme.json  {slug}: {got}, expected {want}")
    return errors


# Neutrals, tinted towards the navy.
BG = "#F7FAFD"       # page background
SURFACE = "#FFFFFF"  # cards
TINT = "#F1F6FC"     # the page hero and the home spotlight
MUTED = "#4F5B7A"
BORDER = "#DDE6F1"
# Status colours stay red and green: a grey error message is not an error.
SUCCESS = "#1F7A3F"
SUCCESS_TINT = "#E9F5EC"  # behind the contact form's success message
ERROR = "#B91C1C"
# WhatsApp's own dark green. Its bright one is too light for a white icon.
WHATSAPP = "#128C7E"
# The lightest pixel behind the text of the home export banner, sampled from
# home-export-desktop-{en,ar}.webp. Sample it again if the image changes.
EXPORT_BLUE = "#2A58AD"
# The darkest pixel behind the text of the home hero, from home-hero-desktop-*.
HERO_PHOTO = "#D1D8DC"
# The same for the products banner, from products-banner-desktop-{en,ar}.webp.
PRODUCTS_BLUE = "#2750A2"
# The darkest pixel behind the text of the About and Contact banners.
ABOUT_PHOTO = "#E8EEF2"
CONTACT_PHOTO = "#F9FBFC"


def main():
    scales = {name: scale(h, s) for name, (h, s) in ANCHORS.items()}
    TEXT = scales["primary"][800]

    if "--check" not in sys.argv:
        for name, s in scales.items():
            print(f"\n{name}")
            for step in STEPS:
                hexv = s[step]
                print(f"  {name}-{step:<3} {hexv}  on-bg {contrast(hexv, BG):>5}:1"
                      f"  white-on {contrast('#FFFFFF', hexv):>5}:1")
        print(f"\nneutrals\n  bg {BG}  surface {SURFACE}  text {TEXT}  muted {MUTED}  border {BORDER}")

    # pair, foreground, background, minimum ratio
    checks = [
        ("body text on bg",            TEXT, BG, 4.5),
        ("body text on surface",       TEXT, SURFACE, 4.5),
        ("muted text on bg",           MUTED, BG, 4.5),
        ("muted text on surface",      MUTED, SURFACE, 4.5),
        ("white on primary button",    "#FFFFFF", scales["primary"][800], 4.5),
        ("white on primary hover",     "#FFFFFF", scales["primary"][900], 4.5),
        ("white on accent button",     "#FFFFFF", scales["accent"][600], 4.5),
        ("white on accent hover",      "#FFFFFF", scales["accent"][700], 4.5),
        ("accent heading on surface (large)", scales["accent"][600], SURFACE, 3.0),
        ("body text on tint",          TEXT, TINT, 4.5),
        ("accent text on tint",        scales["accent"][700], TINT, 4.5),
        ("muted text on tint",         MUTED, TINT, 4.5),
        ("accent text on bg",           scales["accent"][700], BG, 4.5),
        ("accent text on surface",      scales["accent"][700], SURFACE, 4.5),
        ("link on bg",            scales["primary"][700], BG, 4.5),
        ("focus ring on bg",           scales["accent"][600], BG, 3.0),
        ("border on bg (ui)",          BORDER, BG, 1.2),
        ("highlight on primary (large)", scales["highlight"][400], scales["primary"][800], 3.0),
        ("error on surface",           ERROR, SURFACE, 4.5),
        ("success on surface",         SUCCESS, SURFACE, 4.5),
        ("success on its tint",        SUCCESS, SUCCESS_TINT, 4.5),
        ("white icon on whatsapp (ui)", "#FFFFFF", WHATSAPP, 3.0),
        ("title on hero photo",        TEXT, HERO_PHOTO, 4.5),
        ("lead on hero photo",         MUTED, HERO_PHOTO, 4.5),
        ("red word on hero photo (large)", scales["accent"][600], HERO_PHOTO, 3.0),
        ("title on about photo",       TEXT, ABOUT_PHOTO, 4.5),
        ("lead on about photo",        MUTED, ABOUT_PHOTO, 4.5),
        ("red word on about photo (large)", scales["accent"][600], ABOUT_PHOTO, 3.0),
        ("title on contact photo",     TEXT, CONTACT_PHOTO, 4.5),
        ("lead on contact photo",      MUTED, CONTACT_PHOTO, 4.5),
        ("red word on contact photo (large)", scales["accent"][600], CONTACT_PHOTO, 3.0),

        # --- text on dark surfaces (src/css/components/on-dark.css) ---------
        ("footer text on footer",      "#FFFFFF", scales["primary"][800], 4.5),
        ("footer links on footer",     "#FFFFFF", scales["primary"][800], 4.5),
        ("footer tagline on footer",   scales["primary"][50], scales["primary"][800], 4.5),
        ("white on highlight button",       "#FFFFFF", scales["highlight"][700], 4.5),
        ("white on highlight hover", "#FFFFFF", scales["highlight"][800], 4.5),
        ("outline button on dark",     "#FFFFFF", scales["primary"][800], 4.5),
        ("outline button on bg",       scales["primary"][800], BG, 4.5),
        ("outline button hover fill",  "#FFFFFF", scales["primary"][800], 4.5),
        ("focus ring on dark",         scales["highlight"][400], scales["primary"][800], 3.0),
        # The dark banner: solid primary-800 below 48rem, a blue photo above it.
        ("white on dark banner",       "#FFFFFF", scales["primary"][800], 4.5),
        ("lead on dark banner",        scales["primary"][100], scales["primary"][800], 4.5),
        ("white on export photo",      "#FFFFFF", EXPORT_BLUE, 4.5),
        ("lead on export photo",       scales["primary"][100], EXPORT_BLUE, 4.5),
        ("focus ring on export photo", "#FFFFFF", EXPORT_BLUE, 3.0),
        ("white on products photo",    "#FFFFFF", PRODUCTS_BLUE, 4.5),
        ("lead on products photo",     scales["primary"][100], PRODUCTS_BLUE, 4.5),
    ]

    print("\nWCAG audit")
    failed = 0
    for label, fg, bg, need in checks:
        got = contrast(fg, bg)
        ok = got >= need
        failed += not ok
        print(f"  {'PASS' if ok else 'FAIL'}  {label:30s} {fg} on {bg}  {got:>5}:1 (need {need})")

    drift = mirror_errors(expected_tokens(scales))
    for line in drift:
        print(f"  FAIL  {line}")

    if failed or drift:
        print(f"\n{failed} contrast failure(s), {len(drift)} mirror mismatch(es)")
        return 1
    print("\nall pairs pass, and tokens.css and theme.json match")
    return 0


if __name__ == "__main__":
    sys.exit(main())
