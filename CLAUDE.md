# CLAUDE.md - Dream

Bilingual (English + Arabic) WooCommerce store on a custom classic PHP theme.
It is both a shop for retail customers (cart, checkout, EGP prices) and a
catalogue for export buyers ("Request a Quote" links to the Contact page).
Every page is built. What still waits for the client is at the end, and the steps
to go online are in `DEPLOY.md`.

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
make media                                  # import logos, banners and photos
make categories                             # create Adults and Kids
make products                               # create missing products, no prices
make site-details                           # contact details, tagline, email logo
make policies                               # write the Policies page
make page-seo                               # fill in empty SEO titles
make db-export                              # dump into backups/
make package URL=https://example.com        # files and database for the live site
```

What a second `make bootstrap` does: pages, menus, images, categories, products,
SEO texts, contact details and the Policies text that exist are left alone. A product in the trash counts as
existing; one deleted for good comes back.
The store options in `scripts/setup/store.php` and the language settings in
`translatepress.php` are set again, so change those **in the script**, not only
in wp-admin.

**No script in this repo may delete orders.** `package-clean.php` removes them
from the throwaway copy that `make package` makes, and refuses to run on any
other database.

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
  sections in `dream_content_config()` and the Customizer panels appear. The Home,
  Our Products, About and Contact texts are there. The markup is in
  `template-parts/home/`, `about/` and `contact/`, and each part hides itself when
  empty.
- `template-parts/banner.php` is the photo banner for every page: live text, one
  image per language and viewport. Describe its images with
  `dream_content_banner_fields()`. Use it instead of a new hero, and print it on
  top of a page with `dream_page_banner()`. Its `name` gives it a class with the
  crop and fade for phones, in `banner.css`. Both are measured per photo, so that
  no pack is cut or faded: measure again when a photo changes.
- `dream_logo()` takes a `placement`. The footer uses its own Customizer image,
  the logo for dark backgrounds. The logo heights are in `tokens.css` and are
  repeated in `dream_logo_sizes()`: change both.
- `--dream-page-inset` in `tokens.css` is the side padding of the header and the
  photo banners from 48rem up, so the logo and the banner text share one edge.
  Other sections use `.dream-container`; on Home it is 90rem wide.
- Contact details live in Customizer -> Contact & Social, first filled by
  `site-details-data.php`. Empty fields are hidden. The form's recipient falls back
  to the WordPress admin email.
- `dream_whatsapp_button()` floats on every page except the cart and checkout, when
  a number is set. `whatsapp.js` hides it while it would cover a control.
- Contact messages are also stored as a private `dream_message` post.

### Products and quotes

The shop sells online and takes quote requests. The price decides, in
`inc/quotes.php`:

- **No price**: no price and no cart, but a red "Request a Quote" button on the
  card and the product page. A variable product counts as unpriced until one of
  its variations has a price. WooCommerce's form is never printed for it, because
  that would say "out of stock and unavailable".
- **A price**: WooCommerce's own price and cart, plus an "Ordering in bulk?" line
  on the product page. Entering the price in wp-admin is the whole switch.
- Quote links go to `/contact/?quote=<slug>`, which starts the message with the
  product's name. The slug only looks up a published product and is never
  printed. What the visitor typed always wins over it.
- `scripts/setup/products-data.php` holds the products, attributes and category
  descriptions in both languages. It only creates: once a product exists, change
  it in wp-admin. Its claims come from the packaging; do not add or move any.
- Bristles, Contents and Made in are global attributes, shown in the product
  summary instead of a tab. Reviews are off, in `store.php`.
- Product photos have the slug `product-<file name>`. Without the prefix they
  would clash with other images and the products.
- Prices read "EGP 25.00", and "25.00 ج.م" in Arabic.

### Selling

`inc/checkout.php`, `inc/emails.php` and `scripts/setup/store.php`.

- The shop sells and delivers to Egypt only, with cash on delivery. Export goes
  through quotes.
- **No order without a delivery cost.** The flat rate starts switched off and
  empty. A flat rate of 0 is never offered, and an order without a delivery method
  is refused, even when somebody deletes the method. Free delivery on purpose is
  WooCommerce's own "Free shipping" method.
- `store.php` creates the zone once and never touches it again, whatever happens to
  it. The same goes for payment, the store address and the email recipient.
- Customers get their emails in the language of the order; the shop always gets
  English. Use `dream_is_arabic_output()` for text that can end up in an email:
  those are often sent from wp-admin, where `is_admin()` is true.
- WooCommerce's order attribution is off: it sets marketing cookies, and the
  Policies page says there are none.

### Colours

Navy `#1B2F78` (primary-800), red `#E01B24` (accent-600), light blue `#29ABE2`
(highlight-400). Change colours in `scripts/brand/tokens.py`, run it, then copy
the values to `src/css/tokens.css` and `theme.json`. `--check` fails on a WCAG AA
failure and when the copies differ. In components use semantic tokens
(`--color-primary`, `--color-ink`), not scale steps.

- `--color-accent` is the brand red: buttons, fills, and large text on white.
  Small red text uses `--color-accent-strong`, because the brand red fails AA on
  the tinted backgrounds.
- Buttons have a 12px radius, `--radius-button`, in the theme and WooCommerce.
- `tokens.py` also audits text on the banner photos, against pixels sampled from
  them. Sample again when a photo changes.

### Motion

The rules are in the `dream-motion` skill; read it before changing any motion.

- `data-reveal` makes one element appear on scroll; product cards do it by
  themselves. Put it on the items, never on the section too. `reveal.js` skips what
  is on screen at load and cleans up after the entrance.
- Entrances use `translate` and hovers use `transform`, so neither cancels the other.
- The cart, the checkout, the account and Policies stay still: body class
  `dream-still`.
- `components/motion.css` holds all of it except the WooCommerce cards and buttons,
  which are in `woocommerce.css`.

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
   Arabic as `dream_seo_title_ar` and `dream_seo_description_ar`, in post meta or
   a category's term meta; `inc/seo.php` prints it.
6. **It only sees text nodes.** For JSON, attributes and scripts, translate at
   the source with `dream_translate()`. Alt texts, prices, attribute values and
   product names inside WooCommerce's labels are done in `inc/woocommerce.php`.
7. **Changing English copy drops its Arabic**, because English is the key.
   Translate it again afterwards.
8. **`admin-post.php` has no language.** A form must send its page's locale, as
   the contact form does with `dream_locale`.
9. **Never remove the switcher's `data-no-translation`.** Without it there is no
   way back to English.
10. The core Arabic language pack is what produces `dir="rtl"`.
11. **"Dream" is two strings.** The site name stays "Dream" in Arabic; the last
    word of the home heading is بحلم. The heading's uses a gettext context, and
    `translations.php` matches on it. Never add plain "Dream" to the dictionary.
    "About" in the About page's heading works the same way.
12. **Text added by JavaScript is hidden for a moment** while TranslatePress looks
    it up. Wait before taking a screenshot of it.

## 6. Images

| Folder | Contents |
|---|---|
| `assets/brand/` | logo, logo for dark backgrounds, favicon, share image (`scripts/brand/share-image.py`) |
| `assets/home/` | hero and export banners, category images, `icons/` |
| `assets/products/` | banners, `photos/` (white background), `transparent/` |
| `assets/about/`, `assets/contact/` | banners and one image each |
| `assets/website-texts.txt` | the approved copy in both languages |

- **These images are finished. Never run `make images` on them**: it converts to
  RGB and destroys the transparency.
- `preview/` folders show the approved design with its text. Match them; never
  import or ship them.
- Banners come as `-en` and `-ar`, desktop and mobile. The Arabic ones are
  already mirrored: never flip an image in CSS.
- `make media` imports what the site uses, matching by attachment slug (the file
  name). To replace an image, delete the old attachment first.
- New raw files go in `assets/_inbox/`. Its contents are ignored by git, and no
  script may move, convert or import them. For those, list a set in `SETS` in
  `scripts/brand/prepare-images.py`, then `make images SET=home`.

## 7. Deployment target

Hostinger shared hosting: no Docker, no root, PHP 8.2, WP-CLI not guaranteed.

- `make package URL=...` builds everything to upload: the files production needs, the
  media, and a clean database with the live address in it. `DEPLOY.md` has the steps.
  There is no Node on the server.
- Never hardcode `localhost`. Replace the URL in the database with a tool that
  understands serialized data.
- A new file or plugin that production needs, or must not get, goes into the lists
  in `scripts/package.sh`.
- `mu-plugins/dream-hardening.php` goes along: no file editor, no XML-RPC, and no
  user names in the REST API or on author pages.
- **The repository is public**: no password, key or database dump in any file.
- `mu-plugins/local-mail.php` does nothing unless `WP_ENVIRONMENT_TYPE` is
  `local`. Keep that guard.
- `WP_DEBUG` off in production.

## 8. Waiting for the client

- **Prices**: none yet, so every product asks for a quote.
- **Delivery cost**: orders stay blocked until it is entered and switched on.
- **Two draft products**, Qween Kids and Ninja with Beads: to be confirmed.
- **Policies**: to be approved, in both languages.
- **Social links**: none yet, so nothing is shown.
- **WhatsApp**: a test message to the number.
- **Going online**: domain, mailbox and SMTP, following `DEPLOY.md`.
