#!/usr/bin/env bash
# Request every key page, optionally in one language only.
#
#   ./scripts/crawl.sh          both languages, prints status codes
#   ./scripts/crawl.sh ar       Arabic only
#   ./scripts/crawl.sh en       English only
#
# Crawling Arabic has a side effect we rely on: TranslatePress only stores a
# gettext string once it has rendered it, so the pages must be visited before
# scripts/setup/translations.php can repair those rows.
set -uo pipefail
cd "$(dirname "$0")/.."
. scripts/lib-env.sh

BASE=$(require_env WP_URL) || exit 1
WHICH="${1:-both}"

PATHS=(
	""
	"products/"
	"product-category/adults/"
	"product-category/kids/"
	"product/cruse/"
	"product/crystal/"
	"contact/?quote=crystal"
	"about/"
	"contact/"
	"policies/"
	"cart/"
	"checkout/"
	"my-account/"
	"?s=test&post_type=product"
	"no-such-page-404/"
)

case "$WHICH" in
	en) prefixes=( "/" ) ;;
	ar) prefixes=( "/ar/" ) ;;
	*)  prefixes=( "/" "/ar/" ) ;;
esac

fail=0
for prefix in "${prefixes[@]}"; do
	for path in "${PATHS[@]}"; do
		url="${BASE}${prefix}${path}"
		code=$(curl -sL --max-time 60 -o /dev/null -w '%{http_code}' "$url")
		expected=200
		[[ "$path" == "no-such-page-404/" ]] && expected=404
		if [[ "$code" != "$expected" ]]; then
			printf '  %-62s %s (expected %s)\n' "$url" "$code" "$expected"
			fail=1
		else
			printf '  %-62s %s\n' "$url" "$code"
		fi
	done
done

exit "$fail"
