---
name: dream-motion
description: Motion rules and tested recipes for the Dream WordPress theme (plain CSS plus the existing IntersectionObserver, no animation library). Use before adding, changing or reviewing any animation, transition, hover, press or scroll reveal in wp-content/themes/dream. Takes priority over the general animation and design skills.
---

# Dream motion

The theme is classic PHP with Vite-built CSS and small vanilla JS modules. The
general skills in this folder give taste and values; this one says how to apply
them here. Where they disagree, the order is: the user's request, CLAUDE.md,
this file, then the general skills.

## What to ignore from the general skills

- Anything that needs React, Motion/Framer Motion, GSAP, Base UI or Radix. Add
  no dependency: CSS first, then the Web Animations API.
- `frontend-design` advice against a coloured word in a headline and against
  eyebrow labels. The red "Dream" and the spotlight eyebrow are the client's
  approved design. So are the fonts, colours and copy.
- `web-design-guidelines` rules about React, hydration and Title Case.

## Rules

1. **Animate `opacity`, `transform` and `clip-path` only.** Nothing may shift
   the layout.
2. **Visible by default.** Load animations sit inside
   `@media (prefers-reduced-motion: no-preference)`. Scroll reveals hide an
   element only with `.is-waiting`, which `reveal.js` adds.
3. **Reveal the items, never the section and its items together.** Each
   `[data-reveal]` element and each product card appears on its own; no
   `data-reveal` goes inside another.
4. **One signature moment**: the banner at the top of a page.
5. **One loop only**: the box in the Home spotlight floats, and only while it is
   on screen. No parallax, no scroll-jacking, no autoplay.
6. **Never fade, delay or lazy-load the hero image.** It is the LCP element. It
   may only scale slightly.
7. **`transform` has no logical form.** Any horizontal movement needs an
   `[dir="rtl"]` counterpart marked `DIRECTION EXCEPTION`. So does a horizontal
   `clip-path`.
8. **Never split text into letters or words.** It breaks Arabic joining and
   TranslatePress, which translates whole text nodes.
9. **Hover movement** goes inside `@media (hover: hover) and (pointer: fine)`.
10. **Layers**: theme motion goes in `@layer components`. Rules for
    WooCommerce cards and buttons go in `woocommerce.css`, unlayered.
11. **A delay must not outlive its entrance**, or it also delays the hover.
12. **Entrances use `translate`, hovers use `transform`**, so that a card can do
    both at once and neither cancels the other.
13. **Some pages stay still**: the cart, the checkout, the account and the
    Policies page carry the body class `dream-still` (`inc/setup.php`). Form
    fields and errors never move anywhere.

## Tokens

In `:root` in `src/css/tokens.css`. The `dream-` prefix avoids changing
Tailwind's own `ease-out`.

```css
--dream-ease-out: cubic-bezier(0.23, 1, 0.32, 1);
--dream-ease-in-out: cubic-bezier(0.77, 0, 0.175, 1);
```

| Moment | Duration |
|---|---|
| Button press | 150ms |
| Card hover: rises 4px, photo to 1.05 | 300ms |
| Card press on touch: scale 0.98 | 300ms |
| Button arrow on hover: 3px to the end side | 200ms |
| Appear on scroll: fade and 1rem | 500ms, 80ms between items |
| Banner text, on load: fade and 12px | 440ms, 80ms apart, over within 600ms |
| Home hero underline | 600ms, starting at 450ms |
| Banner photo: scale 1.03 to 1 | 1200ms |
| Spotlight box: 8px up and down | 5s per loop |
| Product photo, when an option changes it | 300ms fade |

## Where it lives

- `src/css/components/motion.css`: everything except the WooCommerce cards and
  buttons, which are in `src/css/woocommerce.css`.
- `src/js/modules/reveal.js`: appear on scroll and the float.
- `src/js/modules/shop.js`: the product photo's fade.

To make something appear on scroll, add `data-reveal` to it. The step between
neighbours is worked out by the script.

`recipes.css` and `reveal.js` in this folder are the first version, with
`data-reveal="items"`. The theme no longer uses it: do not copy from them.

## Check before finishing

- `/` and `/ar/` at 360, 1440 and 1920 wide, with a mouse and with touch.
- Reduced motion on: everything visible at once, nothing moves.
- JavaScript off: everything visible.
- Hover a card right after it appears, and again later: both respond at once.
- Reload in the middle of the page: visible sections do not flash.
