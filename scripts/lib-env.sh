# shellcheck shell=bash
# Read settings from the repo's .env. Sourced by the other host-side scripts.
#
# .env is parsed rather than sourced, so a value containing spaces or shell
# metacharacters is safe. It is also the only source: an exported WP_URL is
# ignored, because a stray one would point the checks at a different site.

ENV_FILE="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/.env"

# Print the value of a key, or exit with an error when it is missing or empty.
require_env() {
	local value=""
	if [ ! -f "$ENV_FILE" ]; then
		echo "error: no .env file - run 'make env' first" >&2
		exit 1
	fi
	value=$(sed -n "s/^$1=//p" "$ENV_FILE" | tail -1 | tr -d '\r')
	if [ -z "$value" ]; then
		echo "error: $1 is not set in .env" >&2
		exit 1
	fi
	printf '%s' "$value"
}
