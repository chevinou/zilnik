# =====================================================================
# Dockerfile — Zilnik
# Image légère PHP 8.3 + Apache sur Debian Bookworm slim
# =====================================================================

FROM php:8.3-apache-bookworm

# Extensions PHP nécessaires
RUN apt-get update && apt-get install -y --no-install-recommends \
        libldap2-dev \
        libonig-dev \
    && docker-php-ext-configure ldap --with-libdir=lib/x86_64-linux-gnu \
    && docker-php-ext-install pdo pdo_mysql ldap mbstring \
    && a2enmod rewrite \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Dossier de l'application
WORKDIR /var/www/html

# Copie du code source
COPY . .

# Permissions
RUN chown -R www-data:www-data /var/www/html \
    && find /var/www/html -type f -name "*.php" -exec chmod 644 {} \; \
    && find /var/www/html -type d -exec chmod 755 {} \;

# Configuration Apache : AllowOverride pour .htaccess
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

EXPOSE 80

# Variables d'environnement par défaut (à surcharger via docker-compose ou -e)
ENV APP_NAME="Zilnik" \
    APP_SLOGAN="Gestion des stocks et consommables" \
    AUTH_METHOD="sso" \
    DB_HOST="db" \
    DB_PORT="3306" \
    DB_NAME="zilnik" \
    DB_USER="zilnik" \
    DB_PASS="" \
    SSO_LOGIN_URL="" \
    SSO_LOGOUT_URL="" \
    SSO_TOKEN_EXCHANGE_URL="" \
    SSO_SSL_VERIFY="true" \
    LDAP_HOST="" \
    LDAP_PORT="389" \
    LDAP_BASE_DN="" \
    LDAP_BIND_DN="" \
    LDAP_BIND_PASS="" \
    LDAP_ATTR_MAIL="mail" \
    LDAP_ATTR_NOM="sn" \
    LDAP_ATTR_PRENOM="givenName" \
    LDAP_ATTR_SERVICE="department" \
    LDAP_USER_FILTER="(mail=%s)"

CMD ["apache2-foreground"]
