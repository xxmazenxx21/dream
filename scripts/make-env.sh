#!/usr/bin/env bash
# Create .env from .env.example with random passwords. Never overwrites an
# existing file and never prints a password.
set -euo pipefail
cd "$(dirname "$0")/.."

if [ -e .env ]; then
	echo ".env already exists - left untouched"
	exit 0
fi

umask 077
while IFS= read -r line || [ -n "$line" ]; do
	if [[ "$line" == *=generate ]]; then
		line="${line%generate}$(python3 -c 'import secrets; print(secrets.token_urlsafe(24))')"
	fi
	printf '%s\n' "$line"
done < .env.example > .env

echo "created .env with random passwords (readable by you only)"
