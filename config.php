<?php
// =====================================================================
// config.php — Configuration centrale de Zilnik
// Copiez ce fichier, adaptez les valeurs, ne committez jamais vos
// secrets (ajoutez config.php à votre .gitignore en production).
// =====================================================================

// ── Base de données ──────────────────────────────────────────────────
define('DB_HOST',    getenv('DB_HOST')    ?: 'localhost');
define('DB_PORT',    (int)(getenv('DB_PORT') ?: 3306));
define('DB_NAME',    getenv('DB_NAME')    ?: 'zilnik');
define('DB_USER',    getenv('DB_USER')    ?: 'zilnik');
define('DB_PASS',    getenv('DB_PASS')    ?: '');
define('DB_CHARSET', 'utf8mb4');

// ── Application ──────────────────────────────────────────────────────
define('APP_NAME',    getenv('APP_NAME')   ?: 'Zilnik');
define('APP_SLOGAN',  getenv('APP_SLOGAN') ?: 'Gestion des stocks et consommables');
define('APP_VERSION', '1.0.0');

// ── Seuils de stock ──────────────────────────────────────────────────
define('SEUIL_RUPTURE', 0);   // Quantité = 0 → rupture

// =====================================================================
// Authentification — choisissez UNE méthode parmi les trois ci-dessous
// en réglant AUTH_METHOD sur : 'sso' | 'ldap' | 'local'
// =====================================================================
define('AUTH_METHOD', getenv('AUTH_METHOD') ?: 'sso');

// ── Méthode SSO (SAML / token exchange) ─────────────────────────────
// Compatible avec tout fournisseur SAML exposant une API token_exchange
// (Azure AD / Entra ID, ADFS, Shibboleth, etc.)
define('SSO_LOGIN_URL',  getenv('SSO_LOGIN_URL')  ?: 'https://sso.exemple.fr/saml/index.php');
define('SSO_LOGOUT_URL', getenv('SSO_LOGOUT_URL') ?: 'https://sso.exemple.fr/saml/logoutSSO.php');
define('SSO_TOKEN_EXCHANGE_URL', getenv('SSO_TOKEN_EXCHANGE_URL') ?: 'https://sso.exemple.fr/saml/token_exchange.php');
// Désactivez la vérification SSL uniquement en développement local
define('SSO_SSL_VERIFY', filter_var(getenv('SSO_SSL_VERIFY') ?: 'true', FILTER_VALIDATE_BOOLEAN));

// ── Méthode LDAP / Active Directory ─────────────────────────────────
define('LDAP_HOST',        getenv('LDAP_HOST')        ?: 'ldap://dc.exemple.fr');
define('LDAP_PORT',        (int)(getenv('LDAP_PORT') ?: 389));
define('LDAP_BASE_DN',     getenv('LDAP_BASE_DN')     ?: 'dc=exemple,dc=fr');
define('LDAP_BIND_DN',     getenv('LDAP_BIND_DN')     ?: 'cn=svc-zilnik,ou=services,dc=exemple,dc=fr');
define('LDAP_BIND_PASS',   getenv('LDAP_BIND_PASS')   ?: '');
// Attributs LDAP → champs Zilnik
define('LDAP_ATTR_MAIL',    getenv('LDAP_ATTR_MAIL')    ?: 'mail');
define('LDAP_ATTR_NOM',     getenv('LDAP_ATTR_NOM')     ?: 'sn');
define('LDAP_ATTR_PRENOM',  getenv('LDAP_ATTR_PRENOM')  ?: 'givenName');
define('LDAP_ATTR_SERVICE', getenv('LDAP_ATTR_SERVICE') ?: 'department');
// Filtre de recherche (remplacez par un groupe AD si nécessaire)
define('LDAP_USER_FILTER',  getenv('LDAP_USER_FILTER')  ?: '(mail=%s)');

// ── Méthode locale (base de données interne) ─────────────────────────
// Les comptes sont gérés dans la table `local_users`.
// Mot de passe haché en bcrypt (password_hash()).
// Créez le premier compte administrateur via le script bin/create-user.php.
