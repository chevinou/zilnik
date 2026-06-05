<?php
/**
 * logout.php — Déconnexion unifiée (SSO / LDAP / local)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';

$method = AUTH_METHOD;

session_destroy();

if ($method === 'sso') {
    // Redirection vers la déconnexion SSO (invalide aussi le ticket côté IdP)
    header('Location: ' . SSO_LOGOUT_URL);
} else {
    header('Location: login.php');
}
exit;
