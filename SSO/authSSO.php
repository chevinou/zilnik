<?php
/**
 * SSO/authSSO.php — Page de connexion / callback SSO (SAML token-exchange)
 *
 * Flux :
 *   1. L'utilisateur arrive sans session → il est redirigé vers l'IdP.
 *   2. L'IdP renvoie un sso_token en paramètre GET.
 *   3. Ce script échange le token contre les attributs SAML via l'API
 *      token_exchange de l'IdP, puis établit la session PHP.
 */

session_start();
require('config.php');   // charge config.php de ce répertoire (qui inclut config.php racine)

/* ── 1. Callback IdP : échange du token ─────────────────────────────── */
if (isset($_GET['sso_token']) && !isset($_SESSION['attributes'])) {
    $token = $_GET['sso_token'];

    if (!ctype_xdigit($token) || strlen($token) !== 64) {
        http_response_code(400);
        die('Token SSO invalide.');
    }

    $ctx = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query(['sso_token' => $token]),
            'timeout' => 5,
        ],
        'ssl' => [
            'verify_peer'      => SSO_SSL_VERIFY,
            'verify_peer_name' => SSO_SSL_VERIFY,
        ],
    ]);

    $response = @file_get_contents(SSO_TOKEN_EXCHANGE_URL, false, $ctx);

    if ($response === false) {
        http_response_code(502);
        die('Impossible de joindre le serveur SSO. Vérifiez SSO_TOKEN_EXCHANGE_URL dans config.php.');
    }

    $data = json_decode($response, true);

    if (empty($data['ok'])) {
        http_response_code(403);
        die('Échec SSO : ' . htmlspecialchars($data['error'] ?? 'Erreur inconnue'));
    }

    $_SESSION['user']       = $data['user'];
    $_SESSION['attributes'] = $data['attributes'];

    // Nettoyage du sso_token dans l'URL puis redirection
    $queryParams = $_GET;
    unset($queryParams['sso_token']);
    $cleanPath = strtok($_SERVER['REQUEST_URI'], '?');
    $cleanUrl  = $cleanPath . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');
    header('Location: ' . $cleanUrl);
    exit;
}

/* ── 2. Attributs déjà en session : on peuple les variables ─────────── */
if (isset($_SESSION['attributes'])) {
    $attributes = $_SESSION['attributes'];

    $attr = static function (array $attributes, string $key): string {
        return $attributes[$key][0] ?? 'Non renseigné';
    };

    // Champs standards SAML (compatibles Azure AD / ADFS / Shibboleth)
    $_SESSION['prenom_sso']        = $attr($attributes, 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/givenname');
    $_SESSION['nom_sso']           = $attr($attributes, 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/surname');
    $_SESSION['mail_sso']          = $attr($attributes, 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress');
    $_SESSION['service_sso']       = $attr($attributes, 'department');
    $_SESSION['poste_sso']         = $attr($attributes, 'jobtitle');
    $_SESSION['telephone_sso']     = $attr($attributes, 'telephone');
    $_SESSION['mobile_sso']        = $attr($attributes, 'mobile');
    $_SESSION['matricule_sso']     = $attr($attributes, 'employeenumber');
    $_SESSION['site_sso']          = $attr($attributes, 'officelocation');
    $_SESSION['name_sso']          = $attr($attributes, 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/name');
    $_SESSION['samaccountname_sso']= $attr($attributes, 'samaccountname');
}

/* ── 3. Construction de l'URL de connexion IdP ──────────────────────── */
$protocol   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$returnUrl  = urlencode($protocol . '://' . $_SERVER['HTTP_HOST'] . strtok($_SERVER['REQUEST_URI'], '?'));
$ssoLoginUrl = $linkSSO . '?return=' . $returnUrl;
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($appliName); ?> – Connexion</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:#f0f4f8;--card:#ffffff;--primary:#005a9c;--primary-h:#004080;
            --text:#1e293b;--text2:#64748b;--border:#e2e8f0;--shadow:0 8px 30px rgba(0,0,0,.12);
        }
        [data-theme="dark"]{
            --bg:#0f172a;--card:#1e293b;--primary:#3b82f6;--primary-h:#2563eb;
            --text:#f1f5f9;--text2:#94a3b8;--border:#334155;--shadow:0 8px 30px rgba(0,0,0,.4);
        }
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Inter',Arial,sans-serif}
        body{background:var(--bg);min-height:100vh;display:flex;align-items:center;justify-content:center}
        .card{background:var(--card);border-radius:16px;box-shadow:var(--shadow);padding:48px 40px;width:420px;max-width:94vw;text-align:center}
        .logo{max-width:120px;margin-bottom:24px}
        .app-name{font-size:22px;font-weight:700;color:var(--primary);margin-bottom:4px}
        .app-sub{font-size:13px;color:var(--text2);margin-bottom:32px}
        .user-welcome{background:linear-gradient(135deg,var(--primary),var(--primary-h));color:#fff;border-radius:12px;padding:20px;margin-bottom:24px;text-align:left}
        .user-welcome .name{font-size:18px;font-weight:600;margin-bottom:6px}
        .user-welcome .detail{font-size:13px;opacity:.85}
        .btn{display:block;width:100%;padding:14px 20px;border:none;border-radius:10px;font-size:15px;font-weight:600;cursor:pointer;text-decoration:none;margin-bottom:12px;transition:all .2s}
        .btn-primary{background:var(--primary);color:#fff}
        .btn-primary:hover{background:var(--primary-h);transform:translateY(-1px)}
        .btn-secondary{background:transparent;color:var(--text2);border:1px solid var(--border)}
        .btn-secondary:hover{background:var(--border)}
        .theme-toggle{position:fixed;top:16px;right:16px;background:var(--card);border:1px solid var(--border);border-radius:8px;padding:8px 12px;cursor:pointer;font-size:18px;box-shadow:var(--shadow)}
    </style>
</head>
<body>
<button class="theme-toggle" onclick="toggleTheme()" title="Changer le thème">🌙</button>

<div class="card">
    <img src="../img/logo.png" alt="<?php echo htmlspecialchars($appliName); ?>" class="logo">
    <div class="app-name"><?php echo htmlspecialchars($appliName); ?></div>
    <div class="app-sub"><?php echo htmlspecialchars(APP_SLOGAN); ?></div>

    <?php if (!isset($_SESSION['attributes'])): ?>
        <p style="color:var(--text2);margin-bottom:24px;font-size:14px;">
            Connectez-vous avec votre compte organisationnel pour accéder à l'application.
        </p>
        <form action="<?php echo htmlspecialchars($ssoLoginUrl); ?>" method="post">
            <button type="submit" class="btn btn-primary">
                🔐 Connexion via SSO
            </button>
        </form>
    <?php else: ?>
        <div class="user-welcome">
            <div class="name">👋 Bonjour, <?php echo htmlspecialchars($_SESSION['prenom_sso']); ?> !</div>
            <div class="detail"><?php echo htmlspecialchars($_SESSION['poste_sso']); ?> – <?php echo htmlspecialchars($_SESSION['service_sso']); ?></div>
        </div>
        <form action="<?php echo htmlspecialchars($linkto); ?>" method="post">
            <button type="submit" class="btn btn-primary">
                ➜ Accéder à <?php echo htmlspecialchars($appliName); ?>
            </button>
        </form>
        <form action="../logout.php" method="post">
            <button type="submit" class="btn btn-secondary">Se déconnecter</button>
        </form>
    <?php endif; ?>
</div>

<script>
    const html = document.documentElement;
    const saved = localStorage.getItem('zilnik_theme') || 'light';
    html.setAttribute('data-theme', saved);
    document.querySelector('.theme-toggle').textContent = saved === 'dark' ? '☀️' : '🌙';
    function toggleTheme(){
        const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-theme', next);
        localStorage.setItem('zilnik_theme', next);
        document.querySelector('.theme-toggle').textContent = next === 'dark' ? '☀️' : '🌙';
    }
</script>
</body>
</html>
