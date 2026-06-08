<?php
/**
 * login.php — Page de connexion pour les méthodes 'ldap' et 'local'
 * Pour la méthode 'sso', cette page n'est pas utilisée.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';

// Connexion PDO nécessaire pour la méthode 'local'
if (!isset($pdo)) {
    require_once __DIR__ . '/includes/db.php';
}

$method = AUTH_METHOD;
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $error = 'Veuillez renseigner votre identifiant et votre mot de passe.';
    } elseif ($method === 'ldap') {
        // ── Authentification LDAP / AD ────────────────────────────────
        if (!extension_loaded('ldap')) {
            $error = 'Extension PHP LDAP non disponible sur ce serveur.';
        } else {
            $conn = @ldap_connect(LDAP_HOST, LDAP_PORT);
            if (!$conn) {
                $error = 'Impossible de joindre le serveur LDAP.';
            } else {
                ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
                ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);

                // Bind de service pour chercher l'utilisateur
                if (!@ldap_bind($conn, LDAP_BIND_DN, LDAP_BIND_PASS)) {
                    $error = 'Erreur de bind LDAP (vérifiez LDAP_BIND_DN / LDAP_BIND_PASS).';
                } else {
                    $filter = sprintf(LDAP_USER_FILTER, ldap_escape($login, '', LDAP_ESCAPE_FILTER));
                    $attrs  = [LDAP_ATTR_MAIL, LDAP_ATTR_NOM, LDAP_ATTR_PRENOM, LDAP_ATTR_SERVICE, 'dn'];
                    $res    = ldap_search($conn, LDAP_BASE_DN, $filter, $attrs);
                    $entries = ldap_get_entries($conn, $res);

                    if ($entries['count'] === 0) {
                        $error = 'Identifiant introuvable dans l\'annuaire.';
                    } else {
                        $dn = $entries[0]['dn'];
                        // Vérification du mot de passe via bind utilisateur
                        if (!@ldap_bind($conn, $dn, $password)) {
                            $error = 'Mot de passe incorrect.';
                        } else {
                            $e = $entries[0];
                            $_SESSION['zilnik_user'] = [
                                'mail'    => $e[LDAP_ATTR_MAIL][0]    ?? $login,
                                'nom'     => $e[LDAP_ATTR_NOM][0]     ?? '',
                                'prenom'  => $e[LDAP_ATTR_PRENOM][0]  ?? '',
                                'service' => $e[LDAP_ATTR_SERVICE][0] ?? '',
                                'poste'   => '',
                            ];
                            $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
                            header('Location: ' . $base . '/index.php');
                            exit;
                        }
                    }
                }
                ldap_close($conn);
            }
        }
    } elseif ($method === 'local') {
        // ── Authentification locale (base de données) ─────────────────
        try {
            $stmt = $pdo->prepare("
                SELECT lu.*, u.autorise
                FROM local_users lu
                JOIN users u ON u.mail = lu.mail
                WHERE lu.mail = :mail AND lu.actif = 1
            ");
            $stmt->execute([':mail' => $login]);
            $row = $stmt->fetch();
        } catch (\PDOException $e) {
            $error = 'Erreur base de données : ' . htmlspecialchars($e->getMessage())
                   . ' — Avez-vous bien exécuté install.sql et bin/create-user.php ?';
            $row = null;
        }

        if (!isset($error)) {
            if (!$row || !password_verify($password, $row['password_hash'])) {
                $error = 'Identifiant ou mot de passe incorrect.';
            } else {
                $_SESSION['zilnik_user'] = [
                    'mail'    => $row['mail'],
                    'nom'     => $row['nom']     ?? '',
                    'prenom'  => $row['prenom']  ?? '',
                    'service' => $row['service'] ?? '',
                    'poste'   => '',
                ];
                $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
                header('Location: ' . $base . '/index.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(APP_NAME); ?> – Connexion</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f0f4f8; --card: #ffffff; --primary: #005a9c;
            --primary-h: #004080; --text: #1e293b; --text2: #64748b;
            --border: #e2e8f0; --danger: #dc2626; --danger-bg: #fee2e2;
            --shadow: 0 8px 30px rgba(0,0,0,.12);
        }
        [data-theme="dark"] {
            --bg: #0f172a; --card: #1e293b; --primary: #3b82f6;
            --primary-h: #2563eb; --text: #f1f5f9; --text2: #94a3b8;
            --border: #334155; --shadow: 0 8px 30px rgba(0,0,0,.4);
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: var(--bg); min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
        }
        .card {
            background: var(--card); border-radius: 16px; box-shadow: var(--shadow);
            padding: 48px 40px; width: 420px; max-width: 94vw; text-align: center;
        }
        .logo { max-width: 120px; margin-bottom: 24px; }
        .app-name { font-size: 22px; font-weight: 700; color: var(--primary); margin-bottom: 4px; }
        .app-sub  { font-size: 13px; color: var(--text2); margin-bottom: 32px; }
        .field { margin-bottom: 16px; text-align: left; }
        .field label { display: block; font-size: 13px; font-weight: 500; color: var(--text); margin-bottom: 6px; }
        .field input {
            width: 100%; padding: 10px 14px; border: 1px solid var(--border);
            border-radius: 8px; font-size: 14px; background: var(--card); color: var(--text);
        }
        .field input:focus { outline: 2px solid var(--primary); border-color: transparent; }
        .btn {
            display: block; width: 100%; padding: 13px 20px; border: none;
            border-radius: 10px; font-size: 15px; font-weight: 600;
            cursor: pointer; background: var(--primary); color: #fff;
            margin-top: 8px; transition: background .2s;
        }
        .btn:hover { background: var(--primary-h); }
        .alert {
            background: var(--danger-bg); color: var(--danger);
            border-radius: 8px; padding: 10px 14px; font-size: 13px;
            margin-bottom: 20px; text-align: left;
        }
        .theme-toggle {
            position: fixed; top: 16px; right: 16px;
            background: var(--card); border: 1px solid var(--border);
            border-radius: 8px; padding: 8px 12px; cursor: pointer; font-size: 18px;
        }
    </style>
</head>
<body>
<button class="theme-toggle" onclick="toggleTheme()">🌙</button>
<div class="card">
    <img src="img/logo.png" alt="<?php echo htmlspecialchars(APP_NAME); ?>" class="logo">
    <div class="app-name"><?php echo htmlspecialchars(APP_NAME); ?></div>
    <div class="app-sub"><?php echo htmlspecialchars(APP_SLOGAN); ?></div>

    <?php if ($error): ?>
        <div class="alert">⚠️ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" action="login.php">
        <div class="field">
            <label for="login"><?php echo $method === 'ldap' ? 'Adresse e-mail / UPN' : 'Adresse e-mail'; ?></label>
            <input type="text" id="login" name="login"
                   value="<?php echo htmlspecialchars($_POST['login'] ?? ''); ?>"
                   autocomplete="username" required>
        </div>
        <div class="field">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn">🔐 Se connecter</button>
    </form>
</div>
<script>
    const html = document.documentElement;
    const saved = localStorage.getItem('zilnik_theme') || 'light';
    html.setAttribute('data-theme', saved);
    document.querySelector('.theme-toggle').textContent = saved === 'dark' ? '☀️' : '🌙';
    function toggleTheme() {
        const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-theme', next);
        localStorage.setItem('zilnik_theme', next);
        document.querySelector('.theme-toggle').textContent = next === 'dark' ? '☀️' : '🌙';
    }
</script>
</body>
</html>
