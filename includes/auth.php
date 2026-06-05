<?php
/**
 * includes/auth.php — Garde d'authentification unifié
 *
 * Supporte trois méthodes selon AUTH_METHOD dans config.php :
 *   - 'sso'   : SAML / token-exchange (Azure AD, ADFS, Shibboleth…)
 *   - 'ldap'  : Active Directory ou tout annuaire LDAP
 *   - 'local' : Comptes stockés en base de données (bcrypt)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__) . '/config.php';

$method = defined('AUTH_METHOD') ? AUTH_METHOD : 'sso';

// ── Méthode SSO ───────────────────────────────────────────────────────
if ($method === 'sso') {
    if (!isset($_SESSION['attributes'])) {
        $depth  = substr_count(trim($_SERVER['PHP_SELF'], '/'), '/');
        $prefix = str_repeat('../', max(0, $depth - 1));
        header('Location: ' . $prefix . 'SSO/authSSO.php');
        exit;
    }

// ── Méthode LDAP / AD ────────────────────────────────────────────────
} elseif ($method === 'ldap') {
    if (!isset($_SESSION['zilnik_user'])) {
        $depth  = substr_count(trim($_SERVER['PHP_SELF'], '/'), '/');
        $prefix = str_repeat('../', max(0, $depth - 1));
        header('Location: ' . $prefix . 'login.php');
        exit;
    }
    // Copie des variables de session dans le format attendu
    $_SESSION['prenom_sso']  = $_SESSION['zilnik_user']['prenom']  ?? '';
    $_SESSION['nom_sso']     = $_SESSION['zilnik_user']['nom']     ?? '';
    $_SESSION['mail_sso']    = $_SESSION['zilnik_user']['mail']    ?? '';
    $_SESSION['service_sso'] = $_SESSION['zilnik_user']['service'] ?? '';
    $_SESSION['poste_sso']   = $_SESSION['zilnik_user']['poste']   ?? '';

// ── Méthode locale ────────────────────────────────────────────────────
} elseif ($method === 'local') {
    if (!isset($_SESSION['zilnik_user'])) {
        $depth  = substr_count(trim($_SERVER['PHP_SELF'], '/'), '/');
        $prefix = str_repeat('../', max(0, $depth - 1));
        header('Location: ' . $prefix . 'login.php');
        exit;
    }
    $_SESSION['prenom_sso']  = $_SESSION['zilnik_user']['prenom']  ?? '';
    $_SESSION['nom_sso']     = $_SESSION['zilnik_user']['nom']     ?? '';
    $_SESSION['mail_sso']    = $_SESSION['zilnik_user']['mail']    ?? '';
    $_SESSION['service_sso'] = $_SESSION['zilnik_user']['service'] ?? '';
    $_SESSION['poste_sso']   = '';
}

// ── Variables utilisateur (communes aux trois méthodes) ───────────────
$user_prenom   = $_SESSION['prenom_sso']  ?? 'Utilisateur';
$user_nom      = $_SESSION['nom_sso']     ?? '';
$user_full     = trim($user_prenom . ' ' . $user_nom);
$user_mail     = $_SESSION['mail_sso']    ?? '';
$user_service  = $_SESSION['service_sso'] ?? '';
$user_poste    = $_SESSION['poste_sso']   ?? '';
$user_initials = strtoupper(
    ($user_prenom[0] ?? '') . ($user_nom[0] ?? '')
);

// ── Enregistrement & vérification d'accès ────────────────────────────
if (!isset($pdo)) {
    require_once __DIR__ . '/db.php';
}

$stmt = $pdo->prepare("
    INSERT INTO users (mail, nom, prenom, service)
    VALUES (:mail, :nom, :prenom, :service)
    ON DUPLICATE KEY UPDATE
        nom        = VALUES(nom),
        prenom     = VALUES(prenom),
        service    = VALUES(service),
        updated_at = current_timestamp()
");
$stmt->execute([
    ':mail'    => $user_mail,
    ':nom'     => $user_nom,
    ':prenom'  => $user_prenom,
    ':service' => $user_service,
]);

$stmtCheck = $pdo->prepare("SELECT autorise FROM users WHERE mail = ?");
$stmtCheck->execute([$user_mail]);
$userRow = $stmtCheck->fetch();

$user_autorise = $userRow && (bool) $userRow['autorise'];

if (!$user_autorise) {
    require __DIR__ . '/../acces_refuse.php';
    exit;
}
