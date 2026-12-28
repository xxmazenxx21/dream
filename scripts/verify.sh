#!/usr/bin/env bash
# Smoke-test the local Dream stack. Exits non-zero if any check fails.
#
# Depends on structure only: no check needs a particular product, price or page
# copy, so it keeps passing after the client's edits. The quote checks use the
# first product in the shop that has no price, and are skipped when all have one.
set -uo pipefail
cd "$(dirname "$0")/.."
. scripts/lib-env.sh

WP_URL=$(require_env WP_URL) || exit 1
PMA_PORT=$(require_env PMA_PORT) || exit 1
MAILPIT_PORT=$(require_env MAILPIT_PORT) || exit 1
THEME=wp-content/themes/dream

PASS=0
FAIL=0
check() { # check <yes|no> <label>
	if [ "$1" = "yes" ]; then
		printf '  \033[32mPASS\033[0m  %s\n' "$2"; PASS=$((PASS+1))
	else
		printf '  \033[31mFAIL\033[0m  %s\n' "$2"; FAIL=$((FAIL+1))
	fi
}
is()    { [ "$1" = "$2" ] && echo yes || echo no; }
has()   { grep -qE -- "$1" "$TMP/$2" 2>/dev/null && echo yes || echo no; }
lacks() { [ -s "$TMP/$2" ] && ! grep -qE -- "$1" "$TMP/$2" && echo yes || echo no; }

echo "Dream stack verification - $WP_URL"
echo

# --- fetch everything first, a few requests at a time --------------------------
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

fetch() { # fetch <name> <url>
	curl -sL --max-time 60 -o "$TMP/$1" -w '%{http_code}' "$2" > "$TMP/$1.code"
}
PAGES=(home: products:products/ about:about/ contact:contact/ policies:policies/ cart:cart/
	checkout:checkout/ my-account:my-account/ "search:?s=test&post_type=product" missing:no-such-page-404/)

fetch pma "http://localhost:$PMA_PORT/" &
fetch mail "http://localhost:$MAILPIT_PORT/" &
fetch login "$WP_URL/wp-login.php" &
wait
for page in "${PAGES[@]}"; do
	fetch "en-${page%%:*}" "$WP_URL/${page#*:}" &
	fetch "ar-${page%%:*}" "$WP_URL/ar/${page#*:}" &
	while [ "$(jobs -rp | wc -l)" -ge 4 ]; do wait -n; done
done
wait

# --- quotes: a product without a price, as the shop links to it ------------------
QUOTE=$(grep -oE 'contact/\?quote=[a-z0-9-]+' "$TMP/en-products" | head -1 | cut -d= -f2)
if [ -n "$QUOTE" ]; then
	for lang in en ar; do
		[ "$lang" = ar ] && prefix=/ar || prefix=
		fetch "$lang-quoted" "$WP_URL$prefix/product/$QUOTE/" &
		fetch "$lang-quote" "$WP_URL$prefix/contact/?quote=$QUOTE" &
	done
	fetch en-badquote "$WP_URL/contact/?quote=dream-no-such-product" &
	wait
fi

# --- reachability ----------------------------------------------------------------
for name in pma:phpMyAdmin mail:Mailpit login:wp-login.php; do
	code=$(cat "$TMP/${name%%:*}.code")
	check "$(is "$code" 200)" "${name#*:} returns 200 (got $code)"
done

for page in "${PAGES[@]}"; do
	name=${page%%:*}
	want=200; [ "$name" = missing ] && want=404
	for lang in en ar; do
		code=$(cat "$TMP/$lang-$name.code")
		check "$(is "$code" "$want")" "$lang $name returns $want (got $code)"
	done
	check "$(has '<html[^>]*lang="en-US"' "en-$name")" "en $name has lang=\"en-US\""
	check "$(lacks '<html[^>]*dir="rtl"' "en-$name")" "en $name is not RTL"
	check "$(has '<html[^>]*dir="rtl"[^>]*lang="ar"|<html[^>]*lang="ar"[^>]*dir="rtl"' "ar-$name")" "ar $name has dir=\"rtl\" lang=\"ar\""
done

# --- shell -------------------------------------------------------------------------
check "$(has 'themes/dream/dist/' en-home)" "the built theme assets are loaded"
for part in dream-header dream-footer dream-offcanvas dream-langs__item dream-cart__count; do
	check "$(has "$part" en-home)" "renders: $part"
done
check "$(has 'dream-brand__text|custom-logo' en-home)" "site name or logo renders"
for page in home products about contact policies; do
	check "$(is "$(grep -c '<h1' "$TMP/en-$page")" 1)" "$page has exactly one h1"
done
check "$(has 'dream-banner__title' en-home)" "home hero renders"
check "$(has 'dream-banner__accent"[^>]*>بحلم<' ar-home)" "the red word of the Arabic heading is translated"
check "$(lacks '(alt|title)="بحلم"|>بحلم</a>' ar-home)" "the site name stays Dream in Arabic"
check "$(has 'dream-shop-search' en-products)" "shop toolbar renders"
for lang in en ar; do
	check "$(has "<source[^>]*products-banner-desktop-$lang" "$lang-products")" "$lang shop banner renders its own image"
	check "$(has 'dream-banner__img[^>]*fetchpriority="high"|fetchpriority="high"[^>]*dream-banner__img' "$lang-products")" "$lang shop banner loads first"
done
check "$(has 'woocommerce-cart-form|cart-empty|wc-empty-cart-message' en-cart)" "cart renders the classic template"
check "$(lacks 'wp-block-woocommerce-(cart|checkout)' en-checkout)" "cart and checkout are not block templates"

# --- fonts: one family per language ---------------------------------------------------
check "$(has 'rel="preload"[^>]*montserrat' en-home)" "English preloads its own font"
check "$(lacks 'fonts-ar|tajawal' en-home)" "English does not load the Arabic font"
check "$(has 'rel="preload"[^>]*tajawal' ar-home)" "Arabic preloads its own font"
check "$(lacks 'fonts-en|montserrat' ar-home)" "Arabic does not load the English font"

# --- language switching both ways --------------------------------------------------------
# TranslatePress rewrites every href to the current language. Without
# data-no-translation it rewrites the switcher's links too, and there is then
# no way back from Arabic to English.
link() { # link <file> <lang>
	grep -oE "<a class=\"dream-langs__item[^>]*lang=\"$2\"" "$TMP/$1" | grep -oE 'https?://[^"]*' | head -1
}
check "$(has 'class="dream-langs"[^>]*data-no-translation' ar-home)" "switcher is marked data-no-translation"
EN_LINK=$(link ar-about en-US)
AR_LINK=$(link en-about ar)
check "$(is "$EN_LINK" "$WP_URL/about/")" "Arabic About links to English About ($EN_LINK)"
check "$(is "$AR_LINK" "$WP_URL/ar/about/")" "English About links to Arabic About ($AR_LINK)"
check "$(lacks 'Skip to content' ar-home)" "theme strings are translated on /ar/"

# --- contact form --------------------------------------------------------------------------
for field in name phone email company country message; do
	check "$(has "for=\"dream-$field\"" en-contact)" "contact field has a visible label: $field"
done
check "$(has 'name="dream_contact_nonce"' en-contact)" "contact form carries a nonce"
check "$(has 'name="dream_website"' en-contact)" "contact form carries a honeypot"
check "$(has 'name="dream_tsh"' en-contact)" "contact form carries a signed timestamp"
check "$(has 'action="[^"]*admin-post.php' en-contact)" "contact form works without JavaScript"
check "$(has 'aria-live="polite"' en-contact)" "contact status is a live region"
check "$(lacks 'href="#"' en-contact)" "no link goes nowhere"

# --- contact details, wherever they are shown ----------------------------------------------------
# Whatever is in the Customizer now, not a fixed value; an empty field is skipped.
DETAILS=$(docker compose run --rm -T wpcli eval \
	'foreach ( array( "phone", "email", "whatsapp" ) as $k ) { echo $k, "=", dream_option( $k ), "\n"; }' 2>/dev/null)
detail() { sed -n "s/^$1=//p" <<< "$DETAILS" | sed 's/[.+*]/\\&/g'; }
for lang in en ar; do
	for key in phone email; do
		value=$(detail "$key")
		[ -z "$value" ] && continue
		check "$(has "$value" "$lang-contact")" "$lang contact page shows the $key"
		check "$(has "$value" "$lang-home")" "$lang footer shows the $key"
	done
	if [ -n "$(detail whatsapp)" ]; then
		check "$(has 'data-whatsapp' "$lang-home")" "$lang has the WhatsApp button"
		check "$(has 'href="https://wa\.me/[0-9]+"' "$lang-contact")" "$lang WhatsApp link uses digits only"
		check "$(lacks 'data-whatsapp' "$lang-cart")" "$lang cart has no WhatsApp button"
	fi
done

# --- About, Policies and what search engines see ---------------------------------------------------
for lang in en ar; do
	for page in about contact; do
		check "$(has "<source[^>]*$page-banner-desktop-$lang" "$lang-$page")" "$lang $page banner renders its own image"
	done
	check "$(has 'dream-story' "$lang-about")" "$lang about has its story"
	check "$(is "$(grep -o '<li class="dream-value"' "$TMP/$lang-about" | wc -l)" 3)" "$lang about has three values"
	check "$(has 'id="returns"' "$lang-policies")" "$lang policies has its sections"
	for page in cart checkout my-account search; do
		check "$(has '<meta name="robots" content="[^"]*noindex' "$lang-$page")" "$lang $page is noindex"
	done
	for page in home products about contact policies; do
		check "$(lacks '<meta name="robots" content="[^"]*noindex' "$lang-$page")" "$lang $page can be indexed"
		check "$(has '<meta name="description"' "$lang-$page")" "$lang $page has a description"
	done
done
check "$(tr -d '\n\t' < "$TMP/ar-about" | grep -q '<h1 class="dream-banner__title">عن<' && echo yes || echo no)" "the Arabic About heading differs from its menu label"
fetch sitemap "$WP_URL/page-sitemap.xml" &
fetch users "$WP_URL/wp-json/wp/v2/users" &
fetch author "$WP_URL/?author=1" &
wait
check "$(has '/ar/about/' sitemap)" "the sitemap lists the Arabic pages"
check "$(lacks '/(cart|checkout|my-account)/' sitemap)" "the sitemap leaves out the cart, checkout and account"
check "$(is "$(cat "$TMP/users.code")" 404)" "the REST API does not list users"
check "$(is "$(cat "$TMP/author.code")" 404)" "there are no author pages"

# --- quotes ------------------------------------------------------------------------------------
if [ -n "$QUOTE" ]; then
	message() { # message <file>: what the message field starts with
		tr '\n' ' ' < "$TMP/$1" | grep -oE '<textarea[^>]*name="dream_message"[^>]*>[^<]*' | sed 's/.*>//'
	}
	for lang in en ar; do
		check "$(has "<a class=\"dream-btn[^>]*contact/\?quote=$QUOTE\"" "$lang-quoted")" "$lang product without a price has a quote button ($QUOTE)"
		check "$(lacks 'single_add_to_cart_button|class="stock|<p class="price' "$lang-quoted")" "$lang product without a price shows no price, cart or stock text"
	done
	MESSAGE=$(message en-quote)
	check "$([[ "$MESSAGE" == 'I would like a quote for: '?* ]] && echo yes || echo no)" "the contact message names the product ($MESSAGE)"
	MESSAGE=$(message ar-quote)
	check "$([[ "$MESSAGE" == 'أريد عرض سعر لمنتج: '?* ]] && echo yes || echo no)" "the Arabic contact message names the product ($MESSAGE)"
	check "$(is "$(message en-badquote)" "")" "an unknown product in the quote link is ignored"
	# The page's own address, escaped, stays in the language links and in the
	# form's hidden return address. Nothing else may contain the parameter.
	sed -E 's/href="[^"]*"//g; s/<input[^>]*name="_wp_http_referer"[^>]*>//g' "$TMP/en-badquote" > "$TMP/en-badquote-rest"
	check "$(lacks 'dream-no-such-product' en-badquote-rest)" "the quote parameter is never printed"
else
	echo "  SKIP  quote checks: every product in the shop has a price"
fi

# --- WordPress side --------------------------------------------------------------------------
docker compose run --rm -T wpcli eval-file /scripts/setup/verify.php > "$TMP/wp" 2> "$TMP/wp.err"
WP_STATUS=$?
while IFS='|' read -r result label; do
	case "$result" in yes|no) check "$result" "$label" ;; esac
done < "$TMP/wp"
check "$(is "$WP_STATUS" 0)" "the WP-CLI checks ran to the end"
[ "$WP_STATUS" -eq 0 ] || tail -5 "$TMP/wp.err"

# --- build and static checks -------------------------------------------------------------------
for file in dist/.vite/manifest.json languages/dream.pot languages/ar.mo; do
	check "$([ -f "$THEME/$file" ] && echo yes || echo no)" "exists: $file"
done
check "$([ ! -e "$THEME/dist/.vite-dev-server" ] && echo yes || echo no)" "testing the build, not a running dev server"
check "$(python3 scripts/check-css-layers.py >/dev/null 2>&1 && echo yes || echo no)" "cascade layers (scripts/check-css-layers.py)"
check "$(python3 scripts/brand/tokens.py --check >/dev/null 2>&1 && echo yes || echo no)" "colour tokens (scripts/brand/tokens.py --check)"

THEME_ERRORS=$(grep -c 'themes/dream' wp-content/debug.log 2>/dev/null)
check "$(is "${THEME_ERRORS:-0}" 0)" "debug.log has no entries from the theme (${THEME_ERRORS:-0})"

echo
printf 'passed: %s   failed: %s\n' "$PASS" "$FAIL"
[ "$FAIL" -eq 0 ]
