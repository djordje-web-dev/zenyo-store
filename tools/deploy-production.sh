#!/bin/sh
# Postavlja ili osvezava PRAVI sajt na Hostingeru (zenyostore.com).
# Pokretanje iz korena projekta, u Git Bash-u:
#   sh tools/deploy-production.sh --check    samo pregled: sta je na serveru i sta bi se uradilo; nista ne menja
#   sh tools/deploy-production.sh --from-test   PRVO postavljanje: preuzima ceo probni sajt (vidi ispod)
#   sh tools/deploy-production.sh            osvezavanje (pre pocetka trazi da upises naziv domena)
#
# Na pravoj adresi vec postoji WordPress (napravio ga je Hostinger) sa stranicom "Uskoro"
# (dodatak "ZENYO Coming Soon"). Skripta koristi taj WordPress i njegovu bazu; ne pravi nov.
#
# Sta radi:
#   1. sacuva kopiju baze na serveru (~/zenyo-deploy-prod/backup/, cuva se poslednjih 10)
#   2. prebaci temu, skripte, pocetne slike i kljuceve za kartice
#   3. samo prvi put: skloni u kantu Hostingerove stranice (Home, Shop, Contact) i iskljuci dodatke
#      koje nasa tema ne koristi (Elementor, Hostinger AI/Onboarding/Reach, LiteSpeed Cache),
#      da pravi sajt bude isti kao probni na kom je sve isprobano
#   4. pusti scripts/setup.sh (katalog, stranice, prevodi, placanje) sa PRAVIM podacima banke
# Moze da se pokrene vise puta; ne brise porudzbine ni izmene iz admina.
#
# --from-test (jednom, za prvo postavljanje): pravi sajt postaje kopija probnog. Preuzima se cela baza
# probnog sajta (katalog, cene, zalihe, stranice, podesavanja, slike), jer je tamo sve uneto i provereno.
# Probne porudzbine se brisu, adrese se menjaju u prave, kartice prelaze na PRAVE podatke banke.
# Dok se kopija priprema posetioci nista ne primete; prelazak je jedan trenutak na kraju.
# Stare tabele pravog sajta ostaju u bazi (povratak: skripta na kraju ispise kako).
# Posle ovoga se u admin pravog sajta ulazi nalogom probnog sajta (STAGING_WP_ADMIN_* u .env).
#
# Stranicu "Uskoro" NE dira: posetioci je vide sve dok je ne iskljucis u adminu
# (Settings -> ZENYO Coming Soon). Prijavljen administrator vidi ceo sajt.
#
# Razlike u odnosu na probni sajt (tools/deploy-staging.sh): nema ulaza sa lozinkom, mejlovi idu
# pravim kupcima, kartice se zaista naplacuju. Folder probnog sajta (public_html/test) se ne dira.
# Podatke cita iz .env: HOSTINGER_SSH_*, PROD_DIR, PROD_URL, PROD_UPC_*, SMTP_*. Treba PuTTY (plink).
set -e

MODE=deploy
case "${1:-}" in
  --check) MODE=check ;;
  --from-test) MODE=fromtest ;;
  "") ;;
  *) echo "Nepoznata opcija: $1 (postoje --check i --from-test)"; exit 1 ;;
esac

ROOT=$(cd "$(dirname "$0")/.." && pwd)
ENVF="$ROOT/.env"
val() { grep "^$1=" "$ENVF" | head -1 | cut -d= -f2- | tr -d '\r'; }
# Vrednost u jednostrukim navodnicima, bezbedna za slanje u skriptu na serveru.
q() { printf "'%s'" "$(printf '%s' "$1" | sed "s/'/'\\\\''/g")"; }

HOST=$(val HOSTINGER_SSH_HOST); PORT=$(val HOSTINGER_SSH_PORT); SSHUSER=$(val HOSTINGER_SSH_USER)
HOSTKEY=$(val HOSTINGER_SSH_HOSTKEY)
PROD_DIR=$(val PROD_DIR)                             # /public_html
PROD_DOMAIN=$(val PROD_DOMAIN); PROD_DOMAIN=${PROD_DOMAIN:-zenyostore.com}
PROD_URL=$(val PROD_URL); PROD_URL=${PROD_URL:-https://zenyostore.com}
MERCHANT=$(val PROD_UPC_MERCHANT_ID); TERMINAL=$(val PROD_UPC_TERMINAL_ID); GATEWAY=$(val PROD_UPC_GATEWAY_URL)
BANKCERT=$(val PROD_UPC_SERVER_CERT); DELAY=$(val PROD_UPC_DELAY); DELAY=${DELAY:-1}

fail() { echo "$1 Prekidam."; exit 1; }
[ -n "$HOSTKEY" ] || fail "U .env nedostaje HOSTINGER_SSH_HOSTKEY (otisak servera, oblika SHA256:...)."
case "$PROD_DIR" in
  /public_html) ;;
  *) fail "PROD_DIR mora da bude /public_html (sada: '$PROD_DIR')." ;;
esac
# Pravi sajt radi samo sa pravim podacima banke. Probni podaci ovde ne smeju da zavrse.
[ -n "$MERCHANT" ] && [ -n "$TERMINAL" ] && [ -n "$GATEWAY" ] && [ -n "$BANKCERT" ] \
  || fail "U .env nedostaje PROD_UPC_MERCHANT_ID, PROD_UPC_TERMINAL_ID, PROD_UPC_GATEWAY_URL ili PROD_UPC_SERVER_CERT."
case "$GATEWAY" in
  *test*) fail "PROD_UPC_GATEWAY_URL je probna adresa banke ($GATEWAY)." ;;
esac
case "$BANKCERT" in
  *test*) fail "PROD_UPC_SERVER_CERT je probni sertifikat banke ($BANKCERT)." ;;
esac
KEYS="secrets/upc/$MERCHANT.pem secrets/upc/$BANKCERT"
for f in $KEYS; do
  [ -f "$ROOT/$f" ] || fail "Nema fajla $f."
done

if [ "$MODE" != check ]; then
  [ "$MODE" != fromtest ] || echo "PREUZIMAM PROBNI SAJT: pravi sajt postaje kopija probnog (baza, slike, podesavanja)."
  echo "Postavljam PRAVI sajt: $PROD_URL  (banka: trgovac $MERCHANT, terminal $TERMINAL)"
  echo "Posetioci i dalje vide stranicu \"Uskoro\" dok je ne iskljucis u adminu."
  printf 'Za nastavak upisi naziv domena (%s): ' "$PROD_DOMAIN"
  read -r ANSWER
  [ "$ANSWER" = "$PROD_DOMAIN" ] || fail "Nije potvrdjeno."
fi

PW=$(mktemp); trap 'rm -f "$PW"' EXIT
val HOSTINGER_SSH_PASSWORD > "$PW"
remote() { plink -ssh -batch -T -P "$PORT" -l "$SSHUSER" -pwfile "$(cygpath -w "$PW")" -hostkey "$HOSTKEY" "$HOST" "$@" 2>&1 | grep -v "Server refused our key" || true; }

if [ "$MODE" != check ]; then
  echo "== 1/3 Prenos fajlova"
  remote 'rm -rf ~/zenyo-deploy-prod/incoming && mkdir -p ~/zenyo-deploy-prod/incoming'
  # Od kljuceva saljemo samo ono sto pravom sajtu treba: privatni kljuc pravog trgovca i sertifikat banke.
  # staging/mu-plugins se NE salje: taj dodatak preusmerava sve mejlove i sme da bude samo na probnom sajtu.
  tar czf - -C "$ROOT" theme/zenyo scripts seed $KEYS | remote 'tar xzf - -C ~/zenyo-deploy-prod/incoming && echo "  preneto: $(find ~/zenyo-deploy-prod/incoming -type f | wc -l) fajlova"'
  echo "== 2/3 Podesavanje"
else
  echo "== Pregled (nista se ne menja)"
fi

{
  echo "MODE=$(q "$MODE"); PROD_DIR=$(q "$PROD_DIR"); PROD_DOMAIN=$(q "$PROD_DOMAIN"); ZENYO_URL=$(q "$PROD_URL")"
  echo "UPC_MERCHANT_ID=$(q "$MERCHANT"); UPC_TERMINAL_ID=$(q "$TERMINAL"); UPC_GATEWAY_URL=$(q "$GATEWAY")"
  echo "UPC_SERVER_CERT=$(q "$BANKCERT"); UPC_DELAY=$(q "$DELAY")"
  echo "SMTP_HOST=$(q "$(val SMTP_HOST)"); SMTP_PORT=$(q "$(val SMTP_PORT)"); SMTP_USER=$(q "$(val SMTP_USER)"); SMTP_PASSWORD=$(q "$(val SMTP_PASSWORD)")"
  cat <<'REMOTE'
set -e
export ZENYO_URL
export UPC_MERCHANT_ID UPC_TERMINAL_ID UPC_GATEWAY_URL UPC_SERVER_CERT UPC_DELAY
D="$HOME/zenyo-deploy-prod"
export UPC_KEYS_DIR="$D/secrets/upc"
export ZENYO_PHP=/opt/alt/php83/usr/bin/php
export ZENYO_WP_PATH="$HOME/domains/$PROD_DOMAIN$PROD_DIR"
export ZENYO_SCRIPTS="$D/scripts" ZENYO_SEED="$D/seed"
IN="$D/incoming"
W="$ZENYO_WP_PATH"
wp() { "$ZENYO_PHP" -d memory_limit=512M /usr/local/bin/wp --path="$W" "$@"; }
# Dodaci koje nasa tema ne koristi; na probnom sajtu ih nema, pa ih i ovde gasimo (ne brisemo).
EXTRA="elementor hostinger-ai-assistant hostinger-easy-onboarding hostinger-reach litespeed-cache"
# Stranice koje je napravio Hostinger; nasa tema ima svoje.
OLD_PAGES="home shop contact"

[ -f "$W/wp-load.php" ] || { echo "Na $W nema WordPress-a. Prekidam."; exit 1; }
wp core is-installed || { echo "WordPress na $W nije instaliran do kraja. Prekidam."; exit 1; }

state() {
  echo "  WordPress $(wp core version), adresa: $(wp option get home)"
  echo "  tema: $(wp theme list --status=active --field=name)"
  echo "  ukljuceni dodaci: $(wp plugin list --status=active --field=name | tr '\n' ' ')"
  if wp plugin is-active zenyo-coming-soon; then
    echo "  stranica \"Uskoro\": $(wp eval '$o = (array) get_option( "zenyo_coming_soon", array( "enabled" => 1 ) ); echo empty( $o["enabled"] ) ? "ISKLJUCENA (sajt je otvoren za posetioce)" : "ukljucena (posetioci ne vide prodavnicu)";')"
  else
    echo "  stranica \"Uskoro\": dodatak nije ukljucen (sajt je otvoren za posetioce)"
  fi
  echo "  proizvoda: $(wp post list --post_type=product --post_status=publish --format=count), porudzbina: $(wp eval 'echo function_exists( "wc_get_orders" ) ? count( wc_get_orders( array( "limit" => -1, "return" => "ids" ) ) ) : 0;' 2>/dev/null || echo 0)"
  echo "  kartice: $(wp eval '$s = (array) get_option( "woocommerce_zenyo_upc_settings", array() ); echo empty( $s["merchant_id"] ) ? "nisu podesene" : ( "trgovac " . $s["merchant_id"] . ", " . $s["gateway_url"] . ", ukljucene: " . $s["enabled"] );')"
}

if [ "$MODE" = check ]; then
  state
  if [ -f "$D/.first-run-done" ]; then
    echo "  prvo postavljanje je vec uradjeno; sledece samo osvezava temu i podesavanja."
  else
    echo "  prvo postavljanje bi:"
    for slug in $OLD_PAGES; do
      id=$(wp post list --post_type=page --name="$slug" --post_status=publish,draft --field=ID | head -1)
      [ -z "$id" ] || echo "    - sklonilo u kantu stranicu \"$slug\" (ID $id)"
    done
    for p in $EXTRA; do
      ! wp plugin is-active "$p" 2>/dev/null || echo "    - iskljucilo dodatak $p"
    done
    echo "    - ukljucilo temu zenyo i WooCommerce, napravilo katalog i stranice"
  fi
  echo "  kljucevi na serveru: $(ls "$UPC_KEYS_DIR" 2>/dev/null | tr '\n' ' ')"
  exit 0
fi

echo "  stanje pre:"; state

# Kopija baze pre bilo kakve izmene. Folder je van sajta i citljiv samo nasem nalogu.
mkdir -p "$D/backup" && chmod 700 "$D" "$D/backup"
BK="$D/backup/db-$(date +%Y%m%d-%H%M%S).sql"
wp db export "$BK" >/dev/null && gzip "$BK" && chmod 600 "$BK.gz"
echo "  kopija baze: $BK.gz"
ls -1t "$D/backup"/db-*.sql.gz | tail -n +11 | xargs -r rm -f

PP=$(sed -n "s/^\$table_prefix = '\([A-Za-z0-9_]*\)';.*/\1/p" "$W/wp-config.php")
# Ako je ranije preuzimanje prekinuto na pola, red sa prefiksom je u prelaznom obliku; stari prefiks je na njegovom kraju.
[ -n "$PP" ] || PP=$(sed -n "s/^\$table_prefix = getenv.* : '\([A-Za-z0-9_]*\)';.*/\1/p" "$W/wp-config.php")
SWITCH_TO=""
if [ "$MODE" = fromtest ]; then
  T="$W/test"
  wpt() { "$ZENYO_PHP" -d memory_limit=512M /usr/local/bin/wp --path="$T" "$@"; }
  [ -f "$T/wp-load.php" ] || { echo "Nema probnog sajta na $T. Prekidam."; exit 1; }
  TP=$(sed -n "s/^\$table_prefix = '\([A-Za-z0-9_]*\)';.*/\1/p" "$T/wp-config.php")
  [ -n "$PP" ] && [ -n "$TP" ] || { echo "Ne mogu da procitam prefiks tabela iz wp-config.php. Prekidam."; exit 1; }
  [ "$PP" != "$TP" ] || { echo "Pravi sajt vec koristi tabele probnog ($TP): preuzimanje je vec uradjeno. Za osvezavanje pusti skriptu bez --from-test. Prekidam."; exit 1; }
  THOST=$(wpt option get home | sed 's#^https\?://##; s#/$##')
  echo "  preuzimam probni sajt ($THOST): proizvoda $(wpt post list --post_type=product --post_status=publish --format=count), tabele $TP* -> baza pravog sajta"

  # 1) Isti WordPress i WooCommerce kao na probnom (baza i kod moraju da se slazu).
  TV=$(wpt core version)
  if [ "$(wp core version)" != "$TV" ]; then
    wp core update --version="$TV" --force >/dev/null && wp core update-db >/dev/null
    echo "  WordPress -> $(wp core version)"
  fi
  # LiteSpeed Cache se gasi pre prelaska: njegov kes bi mesao podatke starih i novih tabela.
  ! wp plugin is-active litespeed-cache 2>/dev/null || wp plugin deactivate litespeed-cache
  if [ -f "$W/wp-content/object-cache.php" ]; then mv "$W/wp-content/object-cache.php" "$D/backup/object-cache.php.staro"; fi
  rm -rf "$W/wp-content/plugins/woocommerce" && cp -a "$T/wp-content/plugins/woocommerce" "$W/wp-content/plugins/woocommerce"
  mkdir -p "$W/wp-content/languages" "$W/wp-content/uploads"
  cp -a "$T/wp-content/languages/." "$W/wp-content/languages/"
  cp -a "$T/wp-content/uploads/." "$W/wp-content/uploads/"
  rm -rf "$W/wp-content/uploads/wc-logs"/*.log     # dnevnici probnih placanja
  echo "  slike i jezicki paketi preneti ($(du -sh "$W/wp-content/uploads" | cut -f1))"

  # 2) Tabele probnog sajta u bazu pravog, pod svojim prefiksom. Stare tabele ($PP*) ostaju netaknute.
  LEFT=$(wp db tables --all-tables | grep "^$TP" || true)
  if [ -n "$LEFT" ]; then
    echo "  brisem nedovrsenu kopiju od ranije ($(echo "$LEFT" | wc -l) tabela $TP*)"
    wp db query "SET FOREIGN_KEY_CHECKS=0; DROP TABLE $(echo "$LEFT" | sed 's/.*/`&`/' | paste -sd, -);"
  fi
  TD="$D/backup/test-$(date +%Y%m%d-%H%M%S).sql"
  wpt db export "$TD" >/dev/null && chmod 600 "$TD"
  wp db import "$TD" >/dev/null && gzip "$TD"
  echo "  baza probnog sajta uvezena ($(wp db tables --all-tables | grep -c "^$TP") tabela)"

  # 3) Do kraja skripte samo ova skripta (preko promenljive ZENYO_PREFIX) vidi nove tabele; posetioci i dalje stare.
  cp -p "$W/wp-config.php" "$D/backup/wp-config-pre-preuzimanja.php" && chmod 600 "$D/backup/wp-config-pre-preuzimanja.php"
  sed -i "s/^\$table_prefix = '$PP';/\$table_prefix = getenv( 'ZENYO_PREFIX' ) ? getenv( 'ZENYO_PREFIX' ) : '$PP';/" "$W/wp-config.php"
  OLDCS=$(wp option get zenyo_coming_soon --format=json 2>/dev/null || true)
  export ZENYO_PREFIX="$TP"
  [ "$(wp db prefix)" = "$TP" ] || { echo "Prelazak na nove tabele nije uspeo. Prekidam (posetioci i dalje vide stari sajt)."; exit 1; }
  SWITCH_TO="$TP"

  # 4) Kopija postaje pravi sajt: adrese, stranica "Uskoro", bez probnih porudzbina, vidljiv za Google.
  wp search-replace "$THOST" "$PROD_DOMAIN" --all-tables-with-prefix --skip-columns=guid --report-changed-only --format=count | sed 's/^/  zamenjeno adresa probnog sajta: /'
  wp search-replace "$PROD_DIR/test" "$PROD_DIR" --all-tables-with-prefix --skip-columns=guid --format=count >/dev/null
  wp plugin activate zenyo-coming-soon
  case "$OLDCS" in
    \{*) wp option update zenyo_coming_soon "$OLDCS" --format=json ;;
    *) wp option update zenyo_coming_soon '{"enabled":1,"launch":""}' --format=json ;;
  esac
  wp eval '$n = 0; foreach ( wc_get_orders( array( "limit" => -1, "status" => "any", "type" => array( "shop_order", "shop_order_refund" ) ) ) as $o ) { $o->delete( true ); $n++; } echo "  obrisano probnih porudzbina: $n\n";'
  wp eval 'global $wpdb; $wpdb->query( "TRUNCATE {$wpdb->prefix}woocommerce_sessions" ); echo "  korpe probnih posetilaca ispraznjene\n";'
  wp transient delete --all >/dev/null
  wp option update blog_public 1
  touch "$D/.first-run-done"
fi

wp config set WP_ENVIRONMENT_TYPE production
wp config set DISALLOW_FILE_EDIT true --raw
# Slanje mejlova preko sanduceta na nasem domenu (theme/zenyo/inc/mail.php). Bez podataka u .env ostaje staro slanje.
if [ -n "$SMTP_USER" ] && [ -n "$SMTP_PASSWORD" ]; then
  wp config set ZENYO_SMTP_HOST "${SMTP_HOST:-smtp.hostinger.com}"
  wp config set ZENYO_SMTP_PORT "${SMTP_PORT:-465}" --raw
  wp config set ZENYO_SMTP_USER "$SMTP_USER"
  wp config set ZENYO_SMTP_PASSWORD "$SMTP_PASSWORD" >/dev/null && echo "  mejlovi idu preko $SMTP_USER"
else
  echo "  (u .env nema SMTP_USER / SMTP_PASSWORD; mejlove salje sam server i lako zavrse u nezeljenoj posti)"
fi
chmod 600 "$W/wp-config.php"

# Tema, skripte i slike: stare zamenjujemo novim.
rm -rf "$W/wp-content/themes/zenyo" && mv "$IN/theme/zenyo" "$W/wp-content/themes/zenyo"
rm -rf "$D/scripts" "$D/seed"
mv "$IN/scripts" "$D/scripts" && mv "$IN/seed" "$D/seed"
# Kljucevi za kartice: van foldera sajta, citljivi samo nasem nalogu.
mkdir -p "$D/secrets" && rm -rf "$UPC_KEYS_DIR" && mv "$IN/secrets/upc" "$UPC_KEYS_DIR"
chmod 700 "$D/secrets" "$UPC_KEYS_DIR" && chmod 600 "$UPC_KEYS_DIR"/*
rm -rf "$IN"
# Dodatak probnog sajta preusmerava sve mejlove; na pravom sajtu ne sme da postoji.
rm -f "$W/wp-content/mu-plugins/zenyo-staging.php"

# Sajt radi na https adresi.
wp option update home "$ZENYO_URL"
wp option update siteurl "$ZENYO_URL"

if [ ! -f "$D/.first-run-done" ]; then
  echo "  prvo postavljanje: sklanjam Hostingerove stranice i dodatke"
  for slug in $OLD_PAGES; do
    id=$(wp post list --post_type=page --name="$slug" --post_status=publish,draft --field=ID | head -1)
    [ -z "$id" ] || wp post delete "$id"     # u kantu, ne trajno
  done
  wp option update show_on_front posts
  for p in $EXTRA; do
    ! wp plugin is-active "$p" 2>/dev/null || wp plugin deactivate "$p"
  done
  wp option update woocommerce_email_from_address "no-reply@$PROD_DOMAIN"
  touch "$D/.first-run-done"
fi

sh "$ZENYO_SCRIPTS/setup.sh"

# Stranice prodavnice (Shop, Cart, Checkout, My account): ako neka nedostaje, WooCommerce je pravi ponovo.
for p in shop cart checkout myaccount; do
  id=$(wp option get "woocommerce_${p}_page_id" 2>/dev/null || true)
  if [ -z "$id" ] || [ "$(wp post get "$id" --field=post_status 2>/dev/null || true)" != publish ]; then
    echo "  nedostaje stranica prodavnice ($p); WooCommerce pravi stranice"
    wp wc tool run install_pages --user="$(wp user list --role=administrator --field=ID | head -1)"
    break
  fi
done

wp rewrite flush
wp cache flush 2>/dev/null || true

if [ -n "$SWITCH_TO" ]; then
  # Prelazak: od ovog trenutka i posetioci dobijaju novi sajt (i dalje iza stranice "Uskoro").
  wp plugin is-active zenyo-coming-soon || { echo "Stranica \"Uskoro\" nije ukljucena na kopiji. Ne prelazim; posetioci i dalje vide stari sajt. Prekidam."; exit 1; }
  sed -i "s/^\$table_prefix = getenv( 'ZENYO_PREFIX' ).*/\$table_prefix = '$SWITCH_TO';/" "$W/wp-config.php"
  unset ZENYO_PREFIX
  [ "$(wp db prefix)" = "$SWITCH_TO" ] || { echo "PAZNJA: wp-config.php nije prebacen na $SWITCH_TO. Proveri red sa table_prefix."; exit 1; }
  "$ZENYO_PHP" -l "$W/wp-config.php" >/dev/null
  echo "  PRELAZAK URADJEN: pravi sajt koristi tabele $SWITCH_TO* (kopija probnog sajta)."
  echo "  Povratak na staro: u $W/wp-config.php vratiti \$table_prefix = '$PP'; (kopija fajla: $D/backup/wp-config-pre-preuzimanja.php)"
fi
echo "  stanje posle:"; state
REMOTE
} | remote sh -s

echo "== ${MODE} : provera spolja"
code() { curl -s -o /dev/null -m 30 -w '%{http_code}' "$@"; }
echo "  pocetna:      $(code "$PROD_URL/")   (treba 200)"
echo "  adresa banke: $(code -X POST -d 'OrderID=0' "$PROD_URL/wc-api/zenyo_upc_notify/")   (treba 200)"
echo
echo "U Trgovackom portalu banke (kartica Terminal) treba da stoji:"
echo "  SUCCESS_URL i FAILURE_URL: $PROD_URL/wc-api/zenyo_upc_return/"
echo "  NOTIFY_URL:                $PROD_URL/wc-api/zenyo_upc_notify/"
echo
echo "Pravi sajt: $PROD_URL   |   admin: $PROD_URL/wp-admin"
echo "Otvaranje za posetioce: admin -> Settings -> ZENYO Coming Soon -> iskljuciti."
