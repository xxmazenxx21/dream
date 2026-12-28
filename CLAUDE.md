# CLAUDE.md - Dream

Bilingual (English + Arabic) WooCommerce store on a custom classic PHP theme.
This repo is currently the **structure only**: no design, copy, products or
images yet. See "Not built yet" at the end.

## 1. Stack and ports

Docker Compose, project name `dream`. Every port and container name comes from
`.env`; the compose file has no fallbacks, so a missing value stops it.

| Service | Container | URL |
|---|---|---|
| WordPress, PHP 8.2 + Apache | `dream_wp` | http://localhost:8090 (Arabic at `/ar/`) |
| phpMyAdmin | `dream_pma` | http://localhost:8091 |
| Mailpit, catches all local mail | `dream_mailpit` | http://localhost:8026 |
| MariaDB 10.11 | `dream_db` | internal only |
| Vite dev server, on the host | - | port 5174 |
| `wpcli` | one-off | `cli` profile, runs as uid 33 |

- Core lives in the `dream_wp_core` volume and data in `dream_db_data`. Only
  `wp-content` is mounted from the repo.
- SELinux is enforcing on the dev machine: keep `:z` on every bind mount.
- `wp-content` is owned by you with group 33 and setgid, so you and WordPress
  can both write. `make perms` repairs it.
- The environment is one shared YAML anchor for `wordpress` and `wpcli`. Do not
  set constants on only one of them.

## 2. Commands

From nothing to a working site:

```bash
make env            # .env with random passwords, once
make up
make theme-install
make theme-build
make bootstrap      # safe to run again
```

`make help` lists everything. The ones used daily:

```bash
make theme-dev                              # hot reload; Ctrl-C to stop
make wp plugin list                         # WP-CLI
make wp ARGS="plugin list --status=active"  # flags must go through ARGS
make lint                                   # PHPCS; must pass before a commit
make check                                  # colour tokens + cascade layers
make verify                                 # smoke test of the running site
make db-export                              # dump into backups/
```

What a second `make bootstrap` does: pages and menus that exist are left alone.
The store options in `scripts/setup/store.php` and the language settings in
`translatepress.php` are set again, so change those **in the script**, not only
in wp-admin.

**No script in this repo may delete orders.**

## 3. Naming

| What | Form |
|---|---|
| Theme folder, slug, text domain | `dream` |
| PHP functions, hooks, globals, options | `dream_` |
| Constants | `DREAM_` |
| CSS classes | `dream-` |
| JS globals | `dream...` |

## 4. Theme

`wp-content/themes/dream/`. PHP is split by topic in `inc/`, markup is in
`template-parts/`, and source CSS and JS are in `src/`. Vite builds to `dist/`,
which is not committed; `inc/assets.php` reads its manifest. While
`make theme-dev` runs, a marker file in `dist/` switches the site to the dev
server.

- **WooCommerce: hooks before template overrides.** See `woocommerce/README.md`.
- **Cart and checkout stay on the classic shortcodes.** The theme's templates
  and CSS do not apply to the block versions.
- **No widget areas.** `sidebar.php` is an empty stub, because WordPress logs a
  notice when it is missing.
- `inc/customizer-content.php` is an engine for editable page copy. Describe
  sections in `dream_content_config()` and the Customizer panels appear; it is
  empty now.
- `template-parts/section-placeholder.php` marks a section still to be built.
  Only logged-in editors see it.
- Contact details live in Customizer -> Contact & Social. Empty fields are hidden. The
  form's recipient falls back to the WordPress admin email.
- Contact messages are also stored as a private `dream_message` post.

### Colours

TODO until the logo arrives: a neutral greyscale. Change colours in
`scripts/brand/tokens.py`, run it, then copy the values to
`src/css/tokens.css` and `theme.json`. `--check` fails on a WCAG AA failure and
when the copies differ. In components use semantic tokens (`--color-primary`,
`--color-ink`), not scale steps.

### Cascade layers - the rule that bites

An unlayered CSS rule beats a layered one, whatever the specificity.
WooCommerce's CSS is unlayered. So:

- Rules that override WooCommerce, and text on dark surfaces, are
  **unlayered**: `src/css/woocommerce.css` and `components/on-dark.css`.
- The theme's own components stay in `@layer components`.
- **`theme.json` holds presets only.** WordPress prints its `styles` block
  unlayered, where a link colour overrides every button and pill, and a body
  font replaces the Arabic one.

It fails silently, so run `make check` after a build.

## 5. Bilingual and RTL

- English at `/`, Arabic at `/ar/`, by TranslatePress (free).
- **Logical CSS only**: `margin-inline-start`, `inset-inline-end`,
  `text-align: start`. Never `left` or `right`. The one exception is
  `transform`, which has no logical form; mark it `DIRECTION EXCEPTION`.
- Every string goes through gettext with the `dream` text domain.
- Each language loads only its own font: Montserrat or Tajawal, self-hosted.
- Check every change on both `/` and `/ar/`.

After adding a string:

```bash
make pot            # then add the Arabic to languages/ar.po by hand
make mo
make translations
```

### TranslatePress traps

1. **The file is `languages/ar.mo`**, not `dream-ar.mo`. The wrong name loads
   nothing and says nothing.
2. **It caches gettext.** A string rendered before it had a translation stays
   English until `make translations` repairs the row.
3. **The dictionary is keyed on the text as rendered**, so `&` and `'` have
   several spellings. Seed with `dream_seed_dictionary()`, which writes all.
4. **Page titles carry a hidden marker tag inside the loop.** Strip tags before
   escaping, as `page-hero.php` does, or the title is never translated.
5. **Free does not translate `<title>` or the meta description.** Store the
   Arabic as `dream_seo_title_ar` and `dream_seo_description_ar` post meta;
   `inc/seo.php` prints it.
6. **It only sees text nodes.** For JSON, attributes and scripts, translate at
   the source with `dream_translate()`.
7. **Changing English copy drops its Arabic**, because English is the key.
   Translate it again afterwards.
8. **`admin-post.php` has no language.** A form must send its page's locale, as
   the contact form does with `dream_locale`.
9. **Never remove the switcher's `data-no-translation`.** Without it there is no
   way back to English.
10. The core Arabic language pack is what produces `dir="rtl"`.

## 6. Images

Drop raw files in `assets/_inbox/`. Its contents are ignored by git, and no
script may move, convert or import them. Finished sources go in
`assets/{brand,home,products,about}/`; list them in `SETS` in
`scripts/brand/prepare-images.py`, then `make images SET=home`.

## 7. Deployment target

Hostinger shared hosting: no Docker, no root, PHP 8.2, WP-CLI not guaranteed.

- Deploy files plus a database import. Build locally and upload `dist/`; there
  is no Node on the server.
- Never hardcode `localhost`. Replace the URL in the database with a tool that
  understands serialized data.
- Leave out: Query Monitor and its `wp-content/db.php`, `src/`,
  `node_modules/`, `vendor/`, `backups/`, `.env`, `scripts/`.
- `mu-plugins/local-mail.php` does nothing unless `WP_ENVIRONMENT_TYPE` is
  `local`. Keep that guard.
- `WP_DEBUG` off in production.

## 8. Not built yet

- **Brand**: logo (the site name is shown as text), colours, final typefaces.
- **Home**: hero, categories, featured products, spotlight, CTA.
- **About**: story, values, CTA. **Policies**: the page has no content.
- **Catalogue**: products, categories, prices, images.
- **Copy** in both languages, and SEO titles and descriptions.
- **Contact details**: phone, WhatsApp, email, address, social links.
- **Selling**: payment methods, shipping zones, terms and privacy pages.
- **Production**: real mail (SMTP), caching, backups, the deployment itself.
