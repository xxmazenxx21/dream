# Putting Dream online (Hostinger)

You need: this repository running locally, the Hostinger login, and the domain
already added to the hosting plan. Wherever it says `example.com`, use the real
domain.

**Never write a password in a file of this project. The repository is public.**
Keep passwords in a password manager.

## 1. Make the package

1. Stop `make theme-dev` if it is running.
2. `make verify` must pass.
3. `make package URL=https://example.com`, with `https` and without `www`, unless
   the site will use `www`.

It writes three files to `.cache/package/` and changes nothing locally:

| File | What it is |
|---|---|
| `dream-files.zip` | theme, plugins, Arabic language packs |
| `dream-uploads.zip` | the Media Library |
| `dream-database.sql.gz` | the database, with the live address in it and without test data |

## 2. Prepare the hosting (hPanel)

4. **Websites -> Auto Installer -> WordPress**: install an empty WordPress on the
   domain, in English. Its content is replaced below.
5. **Advanced -> PHP Configuration**: PHP 8.2 or newer, `memory_limit` 256M or
   more, `upload_max_filesize` 64M.
6. **Security -> SSL**: install the free certificate and switch on **Force HTTPS**.

## 3. Upload and import

7. **Files -> File Manager -> `public_html`**: delete the folders
   `wp-content/themes`, `wp-content/plugins` and `wp-content/mu-plugins` of the
   empty WordPress. Upload `dream-files.zip` and `dream-uploads.zip` into
   `public_html` and extract both there, so that they land in `wp-content`.
   Delete the two zips afterwards.
8. **Databases -> phpMyAdmin**: open the database whose name is in
   `public_html/wp-config.php`. Select every table, **Drop**, then **Import**
   `dream-database.sql.gz`.
9. In `public_html/wp-config.php`:
   - `$table_prefix` must be `'wp_'`.
   - Above the line "That's all, stop editing!" there must be:

     ```php
     define( 'WP_DEBUG', false );
     define( 'DISALLOW_FILE_EDIT', true );
     define( 'WP_ENVIRONMENT_TYPE', 'production' );
     ```

10. Open the site at `/` and at `/ar/`.

## 4. First things in wp-admin

11. Log in at `/wp-admin/` with the **local** admin user and password (they are in
    your own `.env`).
12. **Users -> Add New**: a new administrator with a strong generated password, the
    client's real email, and a user name that is not `admin`. Log out, log in as
    the new user, and delete the old one. Choose "Attribute all content to" the
    new user.
13. **Settings -> General**: set the administration email to the client's address,
    and confirm it from the email WordPress sends.
14. **Settings -> Permalinks**: press **Save Changes** without changing anything.
    Without this every page except Home can be "not found".

## 5. Email

The server's own mail often ends up in spam, so use a real mailbox.

15. **hPanel -> Emails**: create a mailbox on the domain, such as
    `info@example.com`.
16. Install one SMTP plugin, such as WP Mail SMTP, and enter that mailbox (host
    `smtp.hostinger.com`, port 465, SSL). The password goes into the plugin's
    screen and nowhere else.
17. **WooCommerce -> Settings -> Emails**: set the "From" address to the same
    mailbox. It is still a local test address.
18. Send the plugin's test email. Then send a message with the site's contact form.
    It must arrive at `mbakr.gop@gmail.com`; look in the spam folder too. The
    order email goes to the same address and is tested in step 27.

## 6. Speed, backups and safety

19. Install **LiteSpeed Cache** (Hostinger uses LiteSpeed) and switch on the page
    cache. Under **Cache -> Excludes -> Do Not Cache URIs** add, one per line:

    ```
    /cart
    /checkout
    /my-account
    /ar/cart
    /ar/checkout
    /ar/my-account
    ```

    Leave its options that combine or delay CSS and JavaScript off: they can break
    the cart. Clear the cache after every change to the theme.
20. **hPanel -> Files -> Backups**: check that daily backups are on, make one by
    hand now, and download it once.
21. Look at **Dashboard -> Updates** once a month. Make a backup first.

## 7. Before opening the shop

These wait for the client. Until the first two are done the site works as a
catalogue: products ask for a quote and no order can be placed.

22. [ ] **Prices**: Products -> a product -> Regular price. A product with a price
    can be bought; one without a price keeps its "Request a Quote" button. For a
    product with options, enter the price of each variation.
23. [ ] **Delivery cost**: WooCommerce -> Settings -> Shipping -> Egypt -> Delivery:
    enter the cost **first**, save, then switch the method on. A flat rate
    without a cost is never offered. If delivery should really be free, add
    WooCommerce's own "Free shipping" method.
24. [ ] **WhatsApp**: press the green button on the site and send a test message to
    the number.
25. [ ] **Social links**: Appearance -> Customize -> Contact & Social. Empty ones
    stay hidden.
26. [ ] **Two draft products**, Qween Kids and Ninja with Beads: confirm them and
    publish, or delete them. **Policies**: the client reads the text in both
    languages and approves it.
27. [ ] **Test order**: place one order in English and one in Arabic, with cash on
    delivery. Check the thank-you page, the customer's email and the shop's email.
    Then cancel both orders.

## 8. Let search engines in

28. **Settings -> Reading**: "Discourage search engines" must be **off**.
29. Open `https://example.com/sitemap_index.xml`, then add the site in Google
    Search Console and submit that address.

## Changing the site later

- Text, images and products: in wp-admin.
- The theme: `make theme-build` locally, then replace
  `public_html/wp-content/themes/dream` with the `dream` folder from a new
  `dream-files.zip`, and clear the cache.
- **Never import the database again once the shop is open.** It would replace the
  real orders, messages and everything the client changed.
