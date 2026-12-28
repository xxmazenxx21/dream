#!/usr/bin/env bash
# Smoke-test the local Dream stack. Exits non-zero if any check fails.
#
# Depends on structure only: no check needs a product, a category or any page
# copy to exist, so it keeps passing on an empty site.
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
for field in name phone email message; do
	check "$(has "for=\"dream-$field\"" en-contact)" "contact field has a visible label: $field"
done
check "$(has 'name="dream_contact_nonce"' en-contact)" "contact form carries a nonce"
check "$(has 'name="dream_website"' en-contact)" "contact form carries a honeypot"
check "$(has 'name="dream_tsh"' en-contact)" "contact form carries a signed timestamp"
check "$(has 'action="[^"]*admin-post.php' en-contact)" "contact form works without JavaScript"
check "$(has 'aria-live="polite"' en-contact)" "contact status is a live region"
check "$(lacks 'href="#"' en-contact)" "no link goes nowhere"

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
