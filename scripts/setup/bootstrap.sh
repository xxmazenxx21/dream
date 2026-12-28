#!/bin/sh
# The WP-CLI half of `make bootstrap`, run inside one wpcli container.
#
# Safe to run again: every step checks before it creates, and nothing here
# deletes or overwrites anything the client may have edited. The one clean-up
# step removes WordPress's sample content, and only straight after the install
# that created it.
set -eu

step() { printf '\n== %s\n' "$1"; }

# WordPress waits up to ten minutes on a stalled download. Give up sooner and
# try again: a fresh connection usually goes straight through.
download() {
	for attempt in 1 2 3; do
		timeout 120 "$@" && return 0
		echo "attempt $attempt failed: $*" >&2
	done
	return 1
}

step "WordPress core"
if wp core is-installed 2>/dev/null; then
	fresh=0
	echo "already installed"
else
	fresh=1
	wp core install --url="$WP_URL" --title="$WP_TITLE" --admin_user="$WP_ADMIN_USER" \
		--admin_password="$WP_ADMIN_PASSWORD" --admin_email="$WP_ADMIN_EMAIL" --skip-email
fi

if [ "$fresh" = 1 ]; then
	step "Removing WordPress sample content"
	wp eval-file /scripts/setup/clean-install.php
fi

step "Plugins"
# TranslatePress redirects to its onboarding screen and exits as soon as it is
# activated, which would end the WP-CLI process halfway. Unhook that first.
# WP_CLI::add_wp_hook, because --exec runs before WordPress defines add_action.
no_redirect="WP_CLI::add_wp_hook( 'activated_plugin', function () { remove_action( 'activated_plugin', 'trp_plugin_activation_redirect' ); }, 1 );"
for plugin in woocommerce translatepress-multilingual seo-by-rank-math query-monitor; do
	wp plugin is-installed "$plugin" || download wp plugin install "$plugin"
	wp plugin is-active "$plugin" || wp plugin activate "$plugin" --exec="$no_redirect"
done
wp plugin list --status=active --fields=name,version

# The Arabic core pack is what makes WordPress emit dir="rtl", so it is
# required. A plugin's pack only translates that plugin's own strings.
step "Arabic language packs"
wp language core is-installed ar || download wp language core install ar
wp language plugin is-installed woocommerce ar || download wp language plugin install woocommerce ar ||
	echo "warning: no Arabic pack for WooCommerce - its own strings stay English; run make bootstrap again to retry" >&2

step "Theme"
wp theme is-active dream || wp theme activate dream
wp i18n make-mo wp-content/themes/dream/languages wp-content/themes/dream/languages

step "Permalinks"
[ "$(wp option get permalink_structure)" = "/%postname%/" ] || wp rewrite structure '/%postname%/'

step "Store"
wp eval-file /scripts/setup/store.php

step "SEO"
wp eval-file /scripts/setup/seo.php

step "Languages"
wp eval-file /scripts/setup/translatepress.php

step "Media"
wp eval-file /scripts/setup/media.php

step "Product categories"
wp eval-file /scripts/setup/categories.php

step "Products"
wp eval-file /scripts/setup/products.php

step "Pages and menus"
wp eval-file /scripts/setup/pages.php

step "Contact details, tagline and email logo"
wp eval-file /scripts/setup/site-details.php

step "Policies"
wp eval-file /scripts/setup/policies.php

step "SEO titles and descriptions"
wp eval-file /scripts/setup/page-seo.php

step "Arabic translations"
wp eval-file /scripts/setup/translations.php

wp rewrite flush
