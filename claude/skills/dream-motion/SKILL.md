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
   `@media (prefers-reduced-motion: no-preference)`. Scroll animations hide
   things only under `.dream-reveal-ready`, which JavaScript adds.
3. **One entrance per container.** A container that fades in does not also
   stagger its children.
4. **One signature moment**: the hero. Other sections stay quieter, and they do
   not all use the same fade-up.
5. **No loops**, no parallax, no scroll-jacking, no autoplay.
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
11. **A delay must not outlive its entrance.** A leftover `transition-delay`
    also delays hover.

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
| Hover | 200ms, image zoom 450ms |
| Scroll reveal | 500ms, 60-90ms between items |
| Hero text | 600ms, 90ms then 70ms between parts |
| Hero underline | 600ms, starting at 450ms |
| Hero image settle | 1200ms |

## Recipes

`recipes.css` and `reveal.js` in this folder are tested on the theme's own
markup in English and Arabic. Start from them:

- `recipes.css` -> `src/css/components/motion.css`, imported in `main.css`
  after the other components and before `on-dark.css`.
- `reveal.js` replaces `src/js/modules/reveal.js`. It is backwards compatible:
  plain `data-reveal` still works.

Markup for a staggered group:

```html
<ul data-reveal="items">
  <li data-reveal-item>...</li>
  <li data-reveal-item style="--reveal-delay:80ms">...</li>
</ul>
```

## Check before finishing

- `/` and `/ar/` at 390, 1440 and 1920 wide.
- Reduced motion on: everything visible at once, nothing moves.
- JavaScript off: everything visible.
- Hover a card right after it appears, and again later: both respond at once.
- Reload in the middle of the page: visible sections do not flash.
