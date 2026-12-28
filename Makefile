# ---------------------------------------------------------------------------
# Dream - local development
# Run `make help` for the list of targets.
# ---------------------------------------------------------------------------

SHELL      := /bin/bash
THEME_DIR  := wp-content/themes/dream
COMPOSE    := docker compose
WPCLI      := $(COMPOSE) run --rm wpcli
COMPOSER   := docker run --rm --network host -u $(shell id -u):$(shell id -g) -e HOME=/tmp -e COMPOSER_CACHE_DIR=/cache -v "$(CURDIR)/.cache/composer:/cache:z" -v "$(CURDIR)/$(THEME_DIR):/app:z" -w /app composer:2
STAMP      := $(shell date +%Y%m%d-%H%M%S)

.DEFAULT_GOAL := help
.PHONY: help env up down restart ps logs shell perms bootstrap wp db-export db-import \
        theme-install theme-dev theme-build pot mo lint lint-fix check store-setup \
        translatepress media categories products pages site-details policies page-seo \
        translations images crawl mail-test verify package

help: ## Show this help
	@grep -hE '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | sort | \
		awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

# --- stack ------------------------------------------------------------------

env: ## Create .env with random passwords (never overwrites one)
	@./scripts/make-env.sh

up: perms ## Start the stack on the ports set in .env
	$(COMPOSE) up -d

down: ## Stop the stack (named volumes are kept)
	$(COMPOSE) down

restart: ## Restart the stack
	$(COMPOSE) restart

ps: ## Show container status
	$(COMPOSE) ps

logs: ## Tail logs from all services
	$(COMPOSE) logs -f --tail=100

shell: ## Open a bash shell in the WordPress container
	$(COMPOSE) exec wordpress bash

perms: ## Let both you and WordPress write to wp-content (runs with `make up`)
	@$(COMPOSE) run --rm --no-deps -T --user 0:0 -e HOST_UID=$(shell id -u) --entrypoint sh wpcli /scripts/fix-perms.sh

bootstrap: ## Empty database -> working site; safe to run again
	@./scripts/bootstrap.sh

# --- wp-cli -----------------------------------------------------------------

# Bare words work for simple commands; anything containing a flag must go
# through ARGS, because make would otherwise parse the flag as its own option.
#   make wp plugin list
#   make wp ARGS="plugin list --fields=name,status"
wp: ## Run WP-CLI: `make wp plugin list` or `make wp ARGS="... --flag"`
	@$(WPCLI) $(if $(ARGS),$(ARGS),$(filter-out $@,$(MAKECMDGOALS)))

# --- database ---------------------------------------------------------------

db-export: ## Dump the database to ./backups/dream-<timestamp>.sql.gz
	@mkdir -p backups
	@set -o pipefail; $(COMPOSE) exec -T db sh -c 'exec mariadb-dump --single-transaction --quick --default-character-set=utf8mb4 -u"$$MARIADB_USER" -p"$$MARIADB_PASSWORD" "$$MARIADB_DATABASE"' | gzip > backups/dream-$(STAMP).sql.gz
	@echo "wrote backups/dream-$(STAMP).sql.gz"

db-import: ## Import a dump: `make db-import FILE=backups/dream-....sql.gz`
	@test -n "$(FILE)" || { echo "usage: make db-import FILE=backups/dream-....sql.gz"; exit 1; }
	@test -f "$(FILE)" || { echo "no such file: $(FILE)"; exit 1; }
	@if [[ "$(FILE)" == *.gz ]]; then gunzip -c "$(FILE)"; else cat "$(FILE)"; fi | $(COMPOSE) exec -T db sh -c 'exec mariadb -u"$$MARIADB_USER" -p"$$MARIADB_PASSWORD" "$$MARIADB_DATABASE"'
	@echo "imported $(FILE)"

# --- theme ------------------------------------------------------------------

theme-install: ## Install the theme's npm dependencies from the lockfile
	cd $(THEME_DIR) && npm ci

theme-dev: ## Vite dev server with hot reload on VITE_PORT (Ctrl-C to stop)
	cd $(THEME_DIR) && npm run dev

theme-build: ## Production build into the theme's dist/
	cd $(THEME_DIR) && npm run build

pot: ## Regenerate languages/dream.pot from the theme source
	$(WPCLI) i18n make-pot $(THEME_DIR) $(THEME_DIR)/languages/dream.pot --domain=dream --exclude=node_modules,dist,vendor --headers='{"Report-Msgid-Bugs-To":""}'

mo: ## Compile languages/*.po into the .mo files WordPress loads
	$(WPCLI) i18n make-mo $(THEME_DIR)/languages $(THEME_DIR)/languages

# --- quality ----------------------------------------------------------------

# Installed once, and again only when composer.lock changes. The download cache
# is kept in .cache/, so a run cut short by a bad connection resumes.
$(THEME_DIR)/vendor/bin/phpcs: $(THEME_DIR)/composer.lock
	@mkdir -p .cache/composer
	$(COMPOSER) composer install --no-interaction --no-progress
	@touch $@

lint: $(THEME_DIR)/vendor/bin/phpcs ## Run PHPCS (WordPress Coding Standards) over the theme
	@$(COMPOSER) vendor/bin/phpcs

lint-fix: $(THEME_DIR)/vendor/bin/phpcs ## Auto-fix what PHPCS can fix
	@$(COMPOSER) sh -c 'vendor/bin/phpcbf; [ $$? -le 1 ]'

check: ## Audit the colour tokens and the built stylesheet's cascade layers
	@python3 scripts/brand/tokens.py --check
	@python3 scripts/check-css-layers.py

# --- data -------------------------------------------------------------------
# `make bootstrap` runs all of these except images; the targets re-run one step.

store-setup: ## Set the store options and the classic cart/checkout pages
	$(WPCLI) eval-file /scripts/setup/store.php

translatepress: ## Set the languages and create the TranslatePress tables
	$(WPCLI) eval-file /scripts/setup/translatepress.php

media: ## Import the logos, banners and product photos, and set the logo and site icon
	$(WPCLI) eval-file /scripts/setup/media.php

categories: ## Create the Adults and Kids product categories
	$(WPCLI) eval-file /scripts/setup/categories.php

products: ## Create missing products, without prices; never changes an existing one
	$(WPCLI) eval-file /scripts/setup/products.php

pages: ## Create missing pages and menus; never overwrites existing content
	$(WPCLI) eval-file /scripts/setup/pages.php

site-details: ## Fill in empty contact details, the tagline and the email logo
	$(WPCLI) eval-file /scripts/setup/site-details.php

policies: ## Write the Policies page, only while it is empty
	$(WPCLI) eval-file /scripts/setup/policies.php

page-seo: ## Fill in empty SEO titles and descriptions, English and Arabic
	$(WPCLI) eval-file /scripts/setup/page-seo.php

translations: ## Push languages/ar.po and the page titles into TranslatePress
	@echo "crawling Arabic pages so TranslatePress captures every string"
	@./scripts/crawl.sh ar >/dev/null || true
	$(WPCLI) eval-file /scripts/setup/translations.php

images: ## Convert the configured image sets to WebP: `make images SET=home`
	python3 scripts/brand/prepare-images.py $(or $(SET),all)

# --- checks -----------------------------------------------------------------

crawl: ## Request every page in both languages and report status codes
	@./scripts/crawl.sh

mail-test: ## Send a test email to Mailpit
	$(WPCLI) eval 'WP_CLI::log( wp_mail( get_option( "admin_email" ), "Dream mail test", "It works." ) ? "sent - open Mailpit" : "wp_mail() failed" );'

verify: ## Smoke-test the running stack
	@./scripts/verify.sh

# Swallow the extra words of `make wp ...` so make does not treat them as
# targets of their own. Only for `wp`, so that a mistyped target still fails.
ifeq (wp,$(firstword $(MAKECMDGOALS)))
%:
	@:
endif

# --- launch -----------------------------------------------------------------

package: ## Files and database for the live site: `make package URL=https://example.com`
	@URL="$(URL)" ./scripts/package.sh
