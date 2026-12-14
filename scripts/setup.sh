#!/bin/sh
# Prvo podesavanje lokalnog sajta. Moze da se pokrene vise puta bez stete.
# Pokretanje (iz korena projekta):
#   docker compose run --rm --entrypoint sh cli /scripts/setup.sh
#
# Ista skripta podesava i probni sajt na serveru; tada tools/deploy-staging.sh zada ove promenljive:
#   ZENYO_PHP      koji PHP se koristi            (podrazumevano: php)
#   ZENYO_WP_PATH  folder u kom je WordPress      (podrazumevano: /var/www/html)
#   ZENYO_URL      adresa sajta                   (podrazumevano: http://localhost:$WP_PORT)
#   ZENYO_SCRIPTS  folder sa ovim skriptama       (podrazumevano: /scripts)
#   ZENYO_SEED     folder sa pocetnim slikama     (podrazumevano: /seed)
#   ZENYO_WC_VERSION  verzija WooCommerce-a       (podrazumevano: najnovija)
set -e

ZENYO_PHP="${ZENYO_PHP:-php}"
ZENYO_WP_PATH="${ZENYO_WP_PATH:-/var/www/html}"
ZENYO_URL="${ZENYO_URL:-http://localhost:${WP_PORT}}"
ZENYO_SCRIPTS="${ZENYO_SCRIPTS:-/scripts}"
export ZENYO_SCRIPTS ZENYO_SEED

wp() { "$ZENYO_PHP" -d memory_limit=512M /usr/local/bin/wp --path="$ZENYO_WP_PATH" "$@"; }

echo "== 1/5 WordPress"
if ! wp core is-installed 2>/dev/null; then
  wp core install \
    --url="$ZENYO_URL" \
    --title="ZENYO Store" \
    --admin_user="${WP_ADMIN_USER}" \
    --admin_password="${WP_ADMIN_PASSWORD}" \
    --admin_email="${WP_ADMIN_EMAIL}" \
    --skip-email
fi
wp option update timezone_string "Europe/Belgrade"
wp option update blogdescription ""
wp rewrite structure '/%postname%/'

echo "== 2/5 Dodaci i tema"
wp plugin delete hello akismet 2>/dev/null || true
wp plugin is-installed woocommerce || wp plugin install woocommerce ${ZENYO_WC_VERSION:+--version=$ZENYO_WC_VERSION}
wp plugin is-active woocommerce || wp plugin activate woocommerce
wp theme activate zenyo
# Placanje karticama: dodatak Raiffeisen banke (RaiAccept). Podesava ga scripts/payments.php iz fajla .env.
wp plugin is-installed raiffeisen-payment-gateway || wp plugin install raiffeisen-payment-gateway --version=1.2.0 || echo "  (dodatak za kartice nije preuzet; pokreni setup ponovo kad bude interneta)"
wp plugin is-active raiffeisen-payment-gateway || wp plugin activate raiffeisen-payment-gateway || true
# Srpski jezicki paketi (WooCommerce poruke i mejlovi na srpskom). Sajt ih sam prebacuje u latinicu.
wp language core is-installed sr_RS || wp language core install sr_RS || echo "  (srpski paket nije preuzet; pokreni setup ponovo kad bude interneta)"
wp language plugin is-installed woocommerce sr_RS || wp language plugin install woocommerce sr_RS || true

echo "== 3/5 Podesavanja prodavnice"
wp eval-file "$ZENYO_SCRIPTS"/store-setup.php
wp eval-file "$ZENYO_SCRIPTS"/payments.php

echo "== 4/5 Katalog"
wp eval-file "$ZENYO_SCRIPTS"/catalog.php
wp eval-file "$ZENYO_SCRIPTS"/product-images.php
wp eval-file "$ZENYO_SCRIPTS"/categories.php
wp eval-file "$ZENYO_SCRIPTS"/product-content.php
wp eval-file "$ZENYO_SCRIPTS"/pages.php
wp eval-file "$ZENYO_SCRIPTS"/translations.php
wp eval-file "$ZENYO_SCRIPTS"/pages-sr.php

echo "== 5/5 Zavrsno"
wp rewrite flush
wp cache flush 2>/dev/null || true
echo "Gotovo: ${ZENYO_URL}  |  admin: ${ZENYO_URL}/wp-admin"
