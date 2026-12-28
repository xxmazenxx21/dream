#!/usr/bin/env bash
# Build everything a live server needs, into .cache/package/:
#
#   dream-files.zip         theme, plugins, language packs and our mu-plugin
#   dream-uploads.zip       the Media Library
#   dream-database.sql.gz   the database, with the live address already in it
#
#   make package URL=https://example.com
#
# It uploads nothing and does not change the local site: the database is copied,
# and only the copy is cleaned, rewritten and dropped again.
set -euo pipefail
cd "$(dirname "$0")/.."
. scripts/lib-env.sh

fail() { echo "error: $*" >&2; exit 1; }

URL="${URL:-}"
URL="${URL%/}"
[ -n "$URL" ] || fail "say where the site will live: make package URL=https://example.com"
[[ "$URL" =~ ^https?://[A-Za-z0-9.-]+(:[0-9]+)?(/[A-Za-z0-9._/-]+)?$ ]] || fail "not a web address: $URL"

THEME=wp-content/themes/dream
OUT=.cache/package
LOCAL_URL=$(require_env WP_URL) || exit 1
DB_USER=$(require_env DB_USER) || exit 1
VITE_PORT=$(require_env VITE_PORT) || exit 1
[ "$URL" != "$LOCAL_URL" ] || fail "that is the local address"

if [ -e "$THEME/dist/.vite-dev-server" ] || (exec 3<>"/dev/tcp/localhost/$VITE_PORT") 2>/dev/null; then
	fail "the Vite dev server is running; stop 'make theme-dev' first"
fi

echo "building the theme"
(cd "$THEME" && npm run build >/dev/null)

# --- database ------------------------------------------------------------------
# The name is fixed: package-clean.php refuses to run on any other database.
COPY=dream_package_copy
root_sql() { docker compose exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD"'; }
STAGE=$(mktemp -d)
cleanup() {
	rm -rf "$STAGE"
	echo "DROP DATABASE IF EXISTS $COPY; REVOKE ALL PRIVILEGES ON $COPY.* FROM '$DB_USER'@'%';" | root_sql 2>/dev/null || true
}
trap cleanup EXIT

echo "copying the database"
echo "DROP DATABASE IF EXISTS $COPY; CREATE DATABASE $COPY DEFAULT CHARACTER SET utf8mb4; GRANT ALL PRIVILEGES ON $COPY.* TO '$DB_USER'@'%';" | root_sql
docker compose exec -T db sh -c 'set -e
	mariadb-dump --single-transaction --quick --default-character-set=utf8mb4 -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" > /tmp/dream-copy.sql
	mariadb --default-character-set=utf8mb4 -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" '"$COPY"' < /tmp/dream-copy.sql
	rm /tmp/dream-copy.sql' </dev/null

echo "cleaning the copy and writing $URL into it"
docker compose run --rm -T -e WORDPRESS_DB_NAME="$COPY" -e FROM="$LOCAL_URL" -e TO="$URL" --entrypoint sh wpcli -ec '
	wp eval-file /scripts/package-clean.php
	replace() { wp search-replace "$1" "$2" --all-tables --precise --format=count --skip-plugins --skip-themes; }
	slashed() { printf %s "$1" | sed "s#/#\\\\/#g"; }
	encoded() { printf %s "$1" | sed "s#:#%3A#g; s#/#%2F#g"; }
	replace "$FROM" "$TO"
	replace "$(slashed "$FROM")" "$(slashed "$TO")"
	replace "$(encoded "$FROM")" "$(encoded "$TO")"
' </dev/null 2>"$STAGE/err" || { cat "$STAGE/err" >&2; fail "the database copy could not be prepared"; }

mkdir -p "$OUT"
rm -f "$OUT"/dream-files.zip "$OUT"/dream-uploads.zip "$OUT"/dream-database.sql.gz
# The first line of newer dumps is a MariaDB-only command that MySQL refuses.
docker compose exec -T -e COPY="$COPY" db sh -c 'exec mariadb-dump --single-transaction --quick --default-character-set=utf8mb4 -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$COPY"' </dev/null |
	sed '1{/enable the sandbox mode/d}' > "$STAGE/database.sql"
tail -1 "$STAGE/database.sql" | grep -q 'Dump completed' || fail "the database dump is incomplete"
if LEFT=$(grep -oE ".{0,60}${LOCAL_URL#*://}.{0,40}" "$STAGE/database.sql" | head -3) && [ -n "$LEFT" ]; then
	echo "$LEFT" >&2
	fail "the local address is still in the database"
fi

# --- files -----------------------------------------------------------------------
echo "collecting the files"
FILES="$STAGE/files/wp-content"
MEDIA="$STAGE/media/wp-content"
mkdir -p "$FILES"/{themes,plugins,mu-plugins} "$MEDIA"

rsync -a --exclude='/src' --exclude='/node_modules' --exclude='/vendor' --exclude='/woocommerce/README.md' \
	--exclude='/composer.*' --exclude='/package*.json' --exclude='/vite.config.js' --exclude='/phpcs.xml.dist' \
	--exclude='/.editorconfig' --exclude='/.nvmrc' --exclude='/languages/*.po' --exclude='/languages/*.pot' \
	--prune-empty-dirs "$THEME/" "$FILES/themes/dream/"
for plugin in woocommerce translatepress-multilingual seo-by-rank-math; do
	rsync -a "wp-content/plugins/$plugin" "$FILES/plugins/"
done
cp wp-content/mu-plugins/dream-hardening.php "$FILES/mu-plugins/"
rsync -a --exclude='query-monitor*' wp-content/languages "$FILES/"
rsync -a --exclude='/uploads/wc-logs' --exclude='/uploads/rank-math' --exclude='*.log' wp-content/uploads "$MEDIA/"

ROOT=$PWD
(cd "$STAGE/files" && zip -qr "$ROOT/$OUT/dream-files.zip" wp-content) &
(cd "$STAGE/media" && zip -qr "$ROOT/$OUT/dream-uploads.zip" wp-content) &
gzip -9 < "$STAGE/database.sql" > "$OUT/dream-database.sql.gz" &
wait
for file in dream-files.zip dream-uploads.zip; do unzip -tq "$OUT/$file" >/dev/null || fail "$file is damaged"; done
gzip -t "$OUT/dream-database.sql.gz"

echo
ls -lh "$OUT"/dream-* | awk '{print "  " $5 "\t" $9}'
echo "ready for $URL - the steps are in DEPLOY.md"
