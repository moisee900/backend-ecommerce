#!/bin/bash

echo "============================================"
echo "🚀 Démarrage de ShopPro Backend"
echo "============================================"

SSL_CA_TARGET="/var/www/html/storage/app/tidb-ca.pem"

if [ -n "${DB_SSL_CA_PEM:-}" ]; then
    echo "🧾 Écriture du certificat SSL MySQL depuis DB_SSL_CA_PEM..."
    printf '%s\n' "$DB_SSL_CA_PEM" > "$SSL_CA_TARGET"
    export DB_SSL_CA_PATH="$SSL_CA_TARGET"
    export DB_MYSQL_ATTR_SSL_CA="$SSL_CA_TARGET"
    export MYSQL_ATTR_SSL_CA="$SSL_CA_TARGET"
    echo "✓ Certificat SSL enregistré dans $SSL_CA_TARGET"
fi

# ============================================
# 1. CRÉER LE FICHIER .ENV DEPUIS LES VARIABLES RENDER
# ============================================
echo "📝 Création du fichier .env depuis les variables Render..."

cat > /var/www/html/.env <<EOF
APP_NAME=${APP_NAME:-ShopPro}
APP_ENV=${APP_ENV:-production}
APP_KEY=${APP_KEY:-}
APP_DEBUG=${APP_DEBUG:-false}
APP_URL=${APP_URL:-http://localhost}
APP_TIMEZONE=${APP_TIMEZONE:-UTC}

LOG_CHANNEL=${LOG_CHANNEL:-errorlog}
LOG_LEVEL=${LOG_LEVEL:-error}

DB_CONNECTION=${DB_CONNECTION:-mysql}
DB_HOST=${DB_HOST:-}
DB_PORT=${DB_PORT:-3306}
DB_DATABASE=${DB_DATABASE:-${DB_NAME:-}}
DB_USERNAME=${DB_USERNAME:-${DB_USER:-}}
DB_PASSWORD=${DB_PASSWORD:-${DB_PASS:-}}
DB_URL=${DB_URL:-}
if [ -z "${DB_HOST:-}" ] && [ -z "${DB_DATABASE:-${DB_NAME:-}}" ]; then
    DB_URL=${DATABASE_URL:-}
fi
DB_SSLMODE=${DB_SSLMODE:-${DB_SSL_MODE:-required}}
DB_SSL_CA_PATH=${DB_SSL_CA_PATH:-${DB_MYSQL_ATTR_SSL_CA:-${MYSQL_ATTR_SSL_CA:-certs/isrgrootx1.pem}}}
DB_MYSQL_ATTR_SSL_CA=${DB_MYSQL_ATTR_SSL_CA:-${MYSQL_ATTR_SSL_CA:-${DB_SSL_CA_PATH:-certs/isrgrootx1.pem}}}
MYSQL_ATTR_SSL_CA=${MYSQL_ATTR_SSL_CA:-${DB_MYSQL_ATTR_SSL_CA:-${DB_SSL_CA_PATH:-certs/isrgrootx1.pem}}}

CACHE_DRIVER=${CACHE_DRIVER:-file}
SESSION_DRIVER=${SESSION_DRIVER:-file}
QUEUE_CONNECTION=${QUEUE_CONNECTION:-sync}

JWT_SECRET=${JWT_SECRET:-}
JWT_TTL=${JWT_TTL:-60}

MAIL_MAILER=${MAIL_MAILER:-smtp}
MAIL_HOST=${MAIL_HOST:-${SMTP_HOST:-127.0.0.1}}
MAIL_PORT=${MAIL_PORT:-${SMTP_PORT:-465}}
MAIL_SCHEME=${MAIL_SCHEME:-$( [ "${SMTP_SECURE:-false}" = "true" ] && echo smtps || echo smtp )}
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

echo "✓ Fichier .env créé"

if [[ "${DB_HOST:-}" == *.aivencloud.com && "${DB_MYSQL_ATTR_SSL_VERIFY_SERVER_CERT:-true}" == "true" && -z "${DB_SSL_CA_PEM:-}" ]]; then
    echo "❌ Le certificat CA du projet Aiven manque. Définissez le secret Render DB_SSL_CA_PEM avec le contenu du certificat téléchargé depuis Aiven."
    exit 1
fi

# ============================================
# 2. AFFICHER L'ÉTAT DE LA CONFIGURATION
# ============================================
echo ""
echo "🔍 État de la configuration :"
echo "   APP_KEY: $([ -n "${APP_KEY:-}" ] && echo '✓ Défini' || echo '❌ MANQUANT')"
    echo "   DB_HOST: ${DB_HOST:-non configuré}"
    echo "   DB_PORT: ${DB_PORT:-3306}"
    echo "   DB_DATABASE: ${DB_DATABASE:-non configuré}"
    echo "   DB_USERNAME: $([ -n "${DB_USERNAME:-}" ] && echo 'défini' || echo 'non configuré')"
echo "   DB_SSLMODE: ${DB_SSLMODE:-verify-ca}"
    echo "   DB_MYSQL_ATTR_SSL_CA: ${DB_MYSQL_ATTR_SSL_CA:-certs/isrgrootx1.pem}"
    echo "   MYSQL_ATTR_SSL_CA: ${MYSQL_ATTR_SSL_CA:-certs/isrgrootx1.pem}"
echo "   JWT_SECRET: $([ -n "${JWT_SECRET:-}" ] && echo '✓ Défini' || echo '❌ MANQUANT')"
echo ""

SSL_CA_PATH="/var/www/html/${DB_SSL_CA_PATH:-${DB_MYSQL_ATTR_SSL_CA:-${MYSQL_ATTR_SSL_CA:-certs/isrgrootx1.pem}}}"
if [ -f "$SSL_CA_PATH" ]; then
    echo "✓ Certificat SSL MySQL trouvé: $SSL_CA_PATH"
else
    echo "❌ Certificat SSL MySQL introuvable: $SSL_CA_PATH"
fi
echo ""

# ============================================
# 3. OPTIMISER LARAVEL
# ============================================
echo "⚡ Optimisation de Laravel..."
php artisan optimize:clear 2>&1 || echo "⚠️ Erreur optimize:clear"
php artisan config:cache 2>&1 || echo "⚠️ Erreur config:cache"
php artisan route:cache 2>&1 || echo "⚠️ Erreur route:cache"
php artisan view:cache 2>&1 || echo "⚠️ Erreur view:cache"

# ============================================
# 4. EXÉCUTER LES MIGRATIONS AUTOMATIQUEMENT
# ============================================
if [ -n "$DB_HOST" ] && [ -n "$DB_DATABASE" ] && [ -n "$DB_USERNAME" ]; then
    echo "🗄️ Exécution automatique des migrations..."
    
    # Attendre que la DB soit prête
    sleep 3
    
    if php artisan migrate --force --no-interaction 2>&1; then
        echo "✓ Migrations exécutées avec succès"
        echo "📦 Chargement du catalogue de démonstration..."
        php artisan db:seed --class=BaseDataSeeder --force --no-interaction 2>&1 || echo "⚠️ Catégories et marques non chargées"
        php artisan db:seed --class=CatalogueProductsSeeder --force --no-interaction 2>&1 || echo "⚠️ Catalogue non chargé"
    else
        echo "⚠️ Erreur lors des migrations - l'application continuera quand même"
    fi
    
    # Créer le lien storage
    php artisan storage:link 2>/dev/null || echo "⚠️ storage:link ignoré"
else
    echo "⚠️ Variables DB manquantes - migrations ignorées"
    echo "   Configurez DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD sur Render"
fi

# ============================================
# 5. PERMISSIONS
# ============================================
echo "🔐 Configuration des permissions..."
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true

# ============================================
# 6. DÉMARRER APACHE
# ============================================
echo ""
echo "============================================"
echo "✅ Configuration terminée"
echo "🌐 Démarrage d'Apache sur le port 80..."
echo "============================================"
echo ""

exec apache2-foreground
