<?php
// Ce fichier est chargé par authSSO.php.
// Depuis la v1.0, toutes les valeurs proviennent de config.php.
// Il n'est conservé que pour la compatibilité avec d'éventuels
// déploiements existants ; préférez définir les constantes dans config.php.

require_once dirname(__DIR__) . '/config.php';

$linkSSO    = SSO_LOGIN_URL;
$linkLogout = SSO_LOGOUT_URL;
$appliName  = APP_NAME;
$linkto     = '../index.php';
