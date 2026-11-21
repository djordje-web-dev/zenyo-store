#!/bin/sh
# Postavlja ili osvezava PROBNI sajt na Hostingeru (test.zenyostore.com).
# Pokretanje iz korena projekta, u Git Bash-u:      sh tools/deploy-staging.sh
#
# Sta radi:
#   1. prebaci temu, skripte i pocetne slike na server
#   2. prvi put: instalira WordPress u folder poddomena i poveze ga sa bazom
#   3. pusti scripts/setup.sh (isto podesavanje kao lokalno: katalog, stranice, prevodi, placanje)
#   4. zakljuca sajt lozinkom, sakrije ga od Google-a i preusmeri sve mejlove na jednu adresu
# Moze da se pokrene vise puta; ne brise porudzbine ni izmene iz admina.
#
# Radi SAMO u folderu poddomena. Glavni sajt i ostale sajtove na nalogu ne dira.
# Podatke cita iz .env (HOSTINGER_SSH_*, STAGING_*, RAIACCEPT_*). Treba PuTTY (plink).
set -e

ROOT=$(cd "$(dirname "$0")/.." && pwd)
ENVF="$ROOT/.env"
val() { grep "^$1=" "$ENVF" | head -1 | cut -d= -f2- | tr -d '\r'; }
# Vrednost u jednostrukim navodnicima, bezbedna za slanje u skriptu na serveru.
q() { printf "'%s'" "$(printf '%s' "$1" | sed "s/'/'\\\\''/g")"; }

HOST=$(val HOSTINGER_SSH_HOST); PORT=$(val HOSTINGER_SSH_PORT); SSHUSER=$(val HOSTINGER_SSH_USER)
HOSTKEY=$(val HOSTINGER_SSH_HOSTKEY)
STAGING_DIR=$(val STAGING_DIR)                       # npr. /public_html/test
STAGING_DOMAIN=$(val STAGING_DOMAIN); STAGING_DOMAIN=${STAGING_DOMAIN:-zenyostore.com}
STAGING_URL=$(val STAGING_URL); STAGING_URL=${STAGING_URL:-https://test.zenyostore.com}
MAIL_TO=$(val STAGING_MAIL_TO); MAIL_TO=${MAIL_TO:-zenyofightstore@gmail.com}

case "$STAGING_DIR" in
  */test|*/staging) ;;
  *) echo "STAGING_DIR mora da se zavrsava sa /test ili /staging (sada: '$STAGING_DIR'). Prekidam, da ne bih dirao glavni sajt."; exit 1 ;;
esac
[ -n "$HOSTKEY" ] || { echo "U .env nedostaje HOSTINGER_SSH_HOSTKEY (otisak servera, oblika SHA256:...)."; exit 1; }

# Lozinke za probni sajt pravimo jednom i cuvamo u .env.
gen() { python -I -c "import secrets,string; print(''.join(secrets.choice(string.ascii_letters+string.digits) for _ in range($1)))"; }
ensure() { [ -n "$(val "$1")" ] || { printf '%s=%s\n' "$1" "$2" >> "$ENVF"; echo "  u .env upisano: $1"; }; }
[ -z "$(tail -c1 "$ENVF")" ] || echo >> "$ENVF"
ensure STAGING_WP_ADMIN_USER zenyoadmin
ensure STAGING_WP_ADMIN_PASSWORD "$(gen 24)"
ensure STAGING_HTTP_USER zenyo
ensure STAGING_HTTP_PASSWORD "$(gen 14)"

PW=$(mktemp); trap 'rm -f "$PW"' EXIT
val HOSTINGER_SSH_PASSWORD > "$PW"
remote() { plink -ssh -batch -T -P "$PORT" -l "$SSHUSER" -pwfile "$(cygpath -w "$PW")" -hostkey "$HOSTKEY" "$HOST" "$@" 2>&1 | grep -v "Server refused our key" || true; }

echo "== 1/3 Prenos fajlova"
remote 'rm -rf ~/zenyo-deploy/incoming && mkdir -p ~/zenyo-deploy/incoming'
tar czf - -C "$ROOT" theme/zenyo scripts seed staging/mu-plugins | remote 'tar xzf - -C ~/zenyo-deploy/incoming && echo "  preneto: $(find ~/zenyo-deploy/incoming -type f | wc -l) fajlova"'

echo "== 2/3 WordPress i podesavanje"
{
  echo "STAGING_DIR=$(q "$STAGING_DIR"); STAGING_DOMAIN=$(q "$STAGING_DOMAIN"); ZENYO_URL=$(q "$STAGING_URL"); MAIL_TO=$(q "$MAIL_TO")"
  echo "DB_NAME=$(q "$(val STAGING_DB_NAME)"); DB_USER=$(q "$(val STAGING_DB_USER)"); DB_PASSWORD=$(q "$(val STAGING_DB_PASSWORD)")"
  echo "WP_ADMIN_USER=$(q "$(val STAGING_WP_ADMIN_USER)"); WP_ADMIN_PASSWORD=$(q "$(val STAGING_WP_ADMIN_PASSWORD)"); WP_ADMIN_EMAIL=$(q "$MAIL_TO")"
  echo "HTTP_USER=$(q "$(val STAGING_HTTP_USER)"); HTTP_PASSWORD=$(q "$(val STAGING_HTTP_PASSWORD)")"
  echo "RAIACCEPT_API_USERNAME=$(q "$(val RAIACCEPT_API_USERNAME)"); RAIACCEPT_API_PASSWORD=$(q "$(val RAIACCEPT_API_PASSWORD)"); RAIACCEPT_MODE=sandbox"
  cat <<'REMOTE'
set -e
export WP_ADMIN_USER WP_ADMIN_PASSWORD WP_ADMIN_EMAIL RAIACCEPT_API_USERNAME RAIACCEPT_API_PASSWORD RAIACCEPT_MODE ZENYO_URL
export ZENYO_PHP=/opt/alt/php83/usr/bin/php
export ZENYO_WP_PATH="$HOME/domains/$STAGING_DOMAIN$STAGING_DIR"
export ZENYO_SCRIPTS="$HOME/zenyo-deploy/scripts" ZENYO_SEED="$HOME/zenyo-deploy/seed"
export ZENYO_WC_VERSION=11.3.1
IN="$HOME/zenyo-deploy/incoming"
W="$ZENYO_WP_PATH"
wp() { "$ZENYO_PHP" -d memory_limit=512M /usr/local/bin/wp --path="$W" "$@"; }

[ -d "$W" ] || { echo "Nema foldera poddomena: $W"; exit 1; }

if [ ! -f "$W/wp-load.php" ]; then
  echo "  instaliram WordPress u $STAGING_DIR"
  rm -f "$W/default.php"   # Hostingerova pocetna stranica praznog poddomena
  wp core download --version=7.1.5 --locale=en_US
  wp config create --dbname="$DB_NAME" --dbuser="$DB_USER" --dbpass="$DB_PASSWORD" --dbhost=localhost --dbprefix=zt_
fi
wp config set WP_ENVIRONMENT_TYPE staging
wp config set DISALLOW_FILE_EDIT true --raw
wp config set WP_DEBUG false --raw
wp config set ZENYO_STAGING_MAIL_TO "$MAIL_TO"
chmod 600 "$W/wp-config.php"

# Tema, skripte i slike: stare zamenjujemo novim.
mkdir -p "$W/wp-content/themes" "$W/wp-content/mu-plugins"
rm -rf "$W/wp-content/themes/zenyo" && mv "$IN/theme/zenyo" "$W/wp-content/themes/zenyo"
cp "$IN/staging/mu-plugins/"*.php "$W/wp-content/mu-plugins/"
rm -rf "$HOME/zenyo-deploy/scripts" "$HOME/zenyo-deploy/seed"
mv "$IN/scripts" "$HOME/zenyo-deploy/scripts" && mv "$IN/seed" "$HOME/zenyo-deploy/seed"
rm -rf "$IN"

# Zakljucavanje lozinkom. Otvorena ostaje samo adresa na koju banka javlja rezultat placanja.
printf '%s:%s\n' "$HTTP_USER" "$(openssl passwd -apr1 "$HTTP_PASSWORD")" > "$HOME/zenyo-deploy/.htpasswd"
chmod 644 "$HOME/zenyo-deploy/.htpasswd"
cat > "$W/.htaccess" <<HT
# Ovaj fajl pise tools/deploy-staging.sh; rucne izmene se gube pri sledecem postavljanju.

# --- Probni sajt: ulaz samo sa lozinkom ---
SetEnvIf Request_URI "/wc-api/raiaccept_notify" zy_open=1
SetEnvIf Request_URI "/\.well-known/" zy_open=1
AuthType Basic
AuthName "ZENYO test"
AuthUserFile $HOME/zenyo-deploy/.htpasswd
Require valid-user
Order allow,deny
Allow from env=zy_open
Allow from env=REDIRECT_zy_open
Satisfy any

# --- WordPress ---
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
HT

sh "$ZENYO_SCRIPTS/setup.sh"

# Sakriven od pretrazivaca; mejlovi krecu sa adrese na nasem domenu.
wp option update blog_public 0
wp option update woocommerce_email_from_address "no-reply@$STAGING_DOMAIN"
wp option update admin_email "$MAIL_TO"
wp rewrite flush
echo "  WordPress $(wp core version), WooCommerce $(wp plugin get woocommerce --field=version), proizvoda: $(wp post list --post_type=product --post_status=publish --format=count)"
REMOTE
} | remote sh -s

echo "== 3/3 Provera spolja"
code() { curl -s -o /dev/null -m 30 -w '%{http_code}' "$@"; }
echo "  bez lozinke:  $(code "$STAGING_URL/")   (treba 401)"
echo "  sa lozinkom:  $(code -u "$(val STAGING_HTTP_USER):$(val STAGING_HTTP_PASSWORD)" "$STAGING_URL/")   (treba 200)"
echo "  adresa banke: $(code -X POST -H 'Content-Type: application/json' -d '{}' "$STAGING_URL/wc-api/raiaccept_notify/")   (ne sme 401)"
echo
echo "Probni sajt: $STAGING_URL   (ulaz: STAGING_HTTP_USER / STAGING_HTTP_PASSWORD iz .env)"
echo "Admin:       $STAGING_URL/wp-admin   (STAGING_WP_ADMIN_USER / STAGING_WP_ADMIN_PASSWORD iz .env)"
