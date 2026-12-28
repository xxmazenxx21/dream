#!/usr/bin/env bash
# From an empty database to a working site. Idempotent: `make bootstrap`.
#
# This half runs on the host: it waits for the stack, runs the WP-CLI half
# (scripts/setup/bootstrap.sh) in one container, then crawls the Arabic pages.
set -euo pipefail
cd "$(dirname "$0")/.."
. scripts/lib-env.sh

WP_URL=$(require_env WP_URL)
WP_PORT=$(require_env WP_PORT)
for key in WP_TITLE WP_ADMIN_USER WP_ADMIN_EMAIL WP_ADMIN_PASSWORD; do
	require_env "$key" >/dev/null
done

if [[ "$WP_URL" == *localhost* && "$WP_URL" != *":$WP_PORT" ]]; then
	echo "error: WP_URL ($WP_URL) does not use WP_PORT ($WP_PORT) - fix .env" >&2
	exit 1
fi

# Apache only answers once the image has finished copying WordPress core into
# the volume, so any HTTP response means WP-CLI has something to work with.
printf 'waiting for WordPress at %s ' "$WP_URL"
for _ in $(seq 1 90); do
	if curl -s -o /dev/null --max-time 5 "$WP_URL/wp-login.php"; then
		ready=1
		break
	fi
	printf '.'
	sleep 1
done
echo
[ "${ready:-0}" = 1 ] || { echo "error: no response - is the stack up? (make up)" >&2; exit 1; }

# Copying core into a new volume also resets the ownership of wp-content, so the
# permissions `make up` set have to be put back before anything is installed.
make -s perms

docker compose run --rm -T --entrypoint sh wpcli /scripts/setup/bootstrap.sh

echo "== crawling the Arabic pages so TranslatePress captures the theme strings"
./scripts/crawl.sh ar

cat <<DONE

Bootstrap complete.
  English     $WP_URL/
  Arabic      $WP_URL/ar/
  Admin       $WP_URL/wp-admin/   (credentials are in .env)
  phpMyAdmin  http://localhost:$(require_env PMA_PORT)/
  Mailpit     http://localhost:$(require_env MAILPIT_PORT)/
DONE
