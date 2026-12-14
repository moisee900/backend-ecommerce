#!/bin/bash
set -u

APP_DIR="/var/www/html"
SSL_CA_TARGET="/tmp/aiven-ca.pem"
HAS_AIVEN_CA="false"

echo "🚀 Démarrage de ShopPro Backend"

if [ -n "${AIVEN_CA_CERT:-}" ]; then
    echo "🧾 Écriture du certificat CA Aiven dans ${SSL_CA_TARGET}..."
    printf "%b\n" "$AIVEN_CA_CERT" > "$SSL_CA_TARGET"
    chmod 644 "$SSL_CA_TARGET"
    if [ -s "$SSL_CA_TARGET" ]; then
        HAS_AIVEN_CA="true"
        echo "✓ Certificat CA Aiven valide: ${SSL_CA_TARGET}"
    else
        echo "❌ AIVEN_CA_CERT est défini, mais ${SSL_CA_TARGET} est vide."
    fi
else
    echo "⚠️ AIVEN_CA_CERT n'est pas défini."
fi

cd "$APP_DIR"

cat > "${APP_DIR}/.env" <<EOF
APP_NAME=${APP_NAME:-ShopPro}
APP_ENV=${APP_ENV:-production}
APP_KEY=${APP_KEY:-}
APP_DEBUG=${APP_DEBUG:-false}
APP_URL=${APP_URL:-http://localhost}
DB_CONNECTION=${DB_CONNECTION:-mysql}
DB_HOST=${DB_HOST:-}
DB_PORT=${DB_PORT:-3306}
DB_DATABASE=${DB_DATABASE:-${DB_NAME:-}}
DB_USERNAME=${DB_USERNAME:-${DB_USER:-}}
DB_PASSWORD=${DB_PASSWORD:-${DB_PASS:-}}
DB_URL=${DB_URL:-${DATABASE_URL:-}}
DB_SSLMODE=${DB_SSLMODE:-${DB_SSL_MODE:-required}}
DB_SSL_CA_PATH=${DB_SSL_CA_PATH:-}
DB_MYSQL_ATTR_SSL_CA=${DB_MYSQL_ATTR_SSL_CA:-}
MYSQL_ATTR_SSL_CA=${MYSQL_ATTR_SSL_CA:-}
CACHE_DRIVER=${CACHE_DRIVER:-file}
SESSION_DRIVER=${SESSION_DRIVER:-file}
QUEUE_CONNECTION=${QUEUE_CONNECTION:-sync}
JWT_SECRET=${JWT_SECRET:-}
JWT_TTL=${JWT_TTL:-60}
MAIL_MAILER=${MAIL_MAILER:-smtp}
MAIL_HOST=${MAIL_HOST:-${SMTP_HOST:-127.0.0.1}}
MAIL_PORT=${MAIL_PORT:-${SMTP_PORT:-465}}
MAIL_USERNAME=${MAIL_USERNAME:-${SMTP_USER:-}}
MAIL_PASSWORD=${MAIL_PASSWORD:-${SMTP_PASS:-}}
MAIL_FROM_ADDRESS=${MAIL_FROM_ADDRESS:-${SMTP_USER:-noreply@shoppro.com}}
MAIL_FROM_NAME="${MAIL_FROM_NAME:-ShopPro}"
STORAGE_PUBLIC_URL=${STORAGE_PUBLIC_URL:-${APP_URL:-http://localhost}/storage}
FILESYSTEM_DISK=${FILESYSTEM_DISK:-public}
MAISHAPAY_ENV=${MAISHAPAY_ENV:-sandbox}
MAISHAPAY_MERCHANT_ID=${MAISHAPAY_MERCHANT_ID:-}
MAISHAPAY_PUBLIC_KEY=${MAISHAPAY_PUBLIC_KEY:-}
MAISHAPAY_SECRET_KEY=${MAISHAPAY_SECRET_KEY:-}
MAISHAPAY_WEBHOOK_SECRET=${MAISHAPAY_WEBHOOK_SECRET:-}
MAISHAPAY_API_URL=${MAISHAPAY_API_URL:-https://marchand.maishapay.online}
MAISHAPAY_CHECKOUT_URL=${MAISHAPAY_CHECKOUT_URL:-https://marchand.maishapay.online/payment/vers1.0/merchant/checkout}
FRONTEND_URL=${FRONTEND_URL:-http://localhost:3000}
CORS_ORIGIN=${CORS_ORIGIN:-${FRONTEND_URL:-http://localhost:3000}}
EOF

if [ "$HAS_AIVEN_CA" = "true" ]; then
    echo "DB_MYSQL_ATTR_SSL_CA=${SSL_CA_TARGET}" >> "${APP_DIR}/.env"
    echo "MYSQL_ATTR_SSL_CA=${SSL_CA_TARGET}" >> "${APP_DIR}/.env"
fi

if [ -n "${AIVEN_CA_CERT:-}" ] && [ ! -s "${SSL_CA_TARGET}" ]; then
    echo "❌ ${SSL_CA_TARGET} est absent ou vide: migrations annulées."
    exit 1
fi

echo "⚡ Optimisation de Laravel..."
php artisan optimize:clear 2>&1 || echo "⚠️ Erreur optimize:clear"
php artisan config:cache 2>&1 || echo "⚠️ Erreur config:cache"
php artisan route:cache 2>&1 || echo "⚠️ Erreur route:cache"
php artisan view:cache 2>&1 || echo "⚠️ Erreur view:cache"

if [ -n "${DB_HOST:-}" ] && [ -n "${DB_DATABASE:-${DB_NAME:-}}" ] && [ -n "${DB_USERNAME:-${DB_USER:-}}" ]; then
    if [ "$HAS_AIVEN_CA" = "true" ] && [ -s "${SSL_CA_TARGET}" ]; then
        echo "🗄️ Exécution des migrations avec ${SSL_CA_TARGET}..."
        php artisan migrate --force --no-interaction 2>&1 || echo "⚠️ Erreur lors des migrations"
    elif [ -n "${AIVEN_CA_CERT:-}" ]; then
        echo "❌ Migrations annulées: ${SSL_CA_TARGET} est absent ou vide."
    else
        echo "⚠️ Certificat CA Aiven absent - migrations ignorées."
    fi
else
    echo "⚠️ Variables DB manquantes - migrations ignorées"
fi

php artisan storage:link 2>/dev/null || true
chown -R www-data:www-data "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache" 2>/dev/null || true
chmod -R 775 "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache" 2>/dev/null || true

echo "✅ Configuration terminée; démarrage d'Apache..."
exec apache2-foreground
