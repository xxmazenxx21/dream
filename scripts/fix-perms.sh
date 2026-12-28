#!/bin/sh
# Runs as root inside a one-off container (see `make perms`).
#
# The host user edits the theme while www-data (gid 33) installs plugins and
# writes uploads, so the shared directories belong to host-user:33 and are
# setgid. A fresh clone has none of that, and WordPress then cannot write to
# wp-content at all. Only directories are touched - file ownership is left be.
set -eu
cd /var/www/html/wp-content
mkdir -p plugins themes uploads upgrade languages
for dir in . plugins themes uploads upgrade languages themes/dream/languages /backups; do
	[ -d "$dir" ] || continue
	chown "$HOST_UID:33" "$dir"
	chmod 2775 "$dir"
done
