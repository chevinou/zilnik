<?php
// Ce fichier est inclus par auth.php — la session est déjà démarrée
// et les variables $user_* sont disponibles.
$app_name = defined('APP_NAME') ? APP_NAME : 'Zilnik';
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($app_name); ?> – Accès refusé</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:      #f0f4f8;
            --card:    #ffffff;
            --primary: #005a9c;
            --primary-h:#004080;
            --text:    #1e293b;
            --text2:   #64748b;
            --border:  #e2e8f0;
            --shadow:  0 8px 30px rgba(0,0,0,.12);
            --danger:  #dc2626;
            --danger-bg:#fef2f2;
            --danger-border:#fecaca;
        }
        [data-theme="dark"] {
            --bg:      #0f172a;
            --card:    #1e293b;
            --primary: #3b82f6;
            --primary-h:#2563eb;
            --text:    #f1f5f9;
            --text2:   #94a3b8;
            --border:  #334155;
            --shadow:  0 8px 30px rgba(0,0,0,.4);
            --danger:  #f87171;
            --danger-bg:#450a0a;
            --danger-border:#7f1d1d;
        }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter',Arial,sans-serif; }
        body {
            background: var(--bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background .3s;
        }
        .card {
            background: var(--card);
            border-radius: 16px;
            box-shadow: var(--shadow);
            padding: 48px 40px;
            width: 460px;
            max-width: 94vw;
            text-align: center;
            transition: background .3s;
        }
        .logo { max-width: 140px; margin-bottom: 28px; }
        .app-name { font-size: 22px; font-weight: 700; color: var(--primary); margin-bottom: 4px; }
        .app-sub  { font-size: 13px; color: var(--text2); margin-bottom: 32px; }

        .icon-block {
            font-size: 56px;
            margin-bottom: 20px;
            line-height: 1;
        }
        h1 {
            font-size: 20px;
            font-weight: 700;
            color: var(--danger);
            margin-bottom: 12px;
        }
        .message {
            font-size: 14px;
            color: var(--text2);
            line-height: 1.7;
            margin-bottom: 28px;
        }
        .user-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--danger-bg);
            border: 1px solid var(--danger-border);
            border-radius: 8px;
            padding: 10px 16px;
            font-size: 13px;
            color: var(--danger);
            font-weight: 500;
            margin-bottom: 28px;
        }
        .divider { height: 1px; background: var(--border); margin: 24px 0; }
        .info-text { font-size: 12px; color: var(--text2); line-height: 1.6; }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            border: none; border-radius: 10px;
            font-size: 14px; font-weight: 600;
            cursor: pointer; text-decoration: none;
            transition: all .2s;
        }
        .btn-secondary {
            background: transparent;
            color: var(--text2);
            border: 1px solid var(--border);
        }
        .btn-secondary:hover { background: var(--border); }

        .theme-toggle {
            position: absolute; top: 20px; right: 20px;
            background: var(--card); border: 1px solid var(--border);
            border-radius: 8px; padding: 8px 12px;
            cursor: pointer; font-size: 18px;
            box-shadow: var(--shadow);
        }
    </style>
</head>
<body>
<button class="theme-toggle" onclick="toggleTheme()" title="Changer le thème">🌙</button>

<div class="card">
    <?php
    // Chercher le logo en remontant si nécessaire
    $logo_path = 'img/logo.png';
    if (!file_exists($logo_path)) $logo_path = '../img/logo.png';
    ?>
    <img src="<?php echo $logo_path; ?>" alt="Logo" class="logo">
    <div class="app-name"><?php echo htmlspecialchars($app_name); ?></div>
    <div class="app-sub">Gestion des consommables informatiques</div>

    <div class="icon-block">🔒</div>
    <h1>Accès non autorisé</h1>

    <p class="message">
        Votre compte a bien été reconnu, mais vous n'avez pas encore accès à cet outil.<br>
        Votre demande d'accès doit être validée par un administrateur.
    </p>

    <?php if (!empty($user_mail)): ?>
    <div class="user-badge">
        👤 <?php echo htmlspecialchars(trim($user_prenom . ' ' . $user_nom)); ?>
        &nbsp;·&nbsp;
        <?php echo htmlspecialchars($user_mail); ?>
    </div>
    <?php endif; ?>

    <div class="divider"></div>

    <p class="info-text">
        Si vous pensez qu'il s'agit d'une erreur, contactez le <strong>Service Informatique</strong><br>
        en précisant votre nom et votre adresse e-mail professionnelle.
    </p>

    <div style="margin-top:24px;">
        <a href="SSO/logoutSSO.php" class="btn btn-secondary">Se déconnecter</a>
    </div>
</div>

<script>
    const html = document.documentElement;
    const savedTheme = localStorage.getItem('stockit_theme') || 'light';
    html.setAttribute('data-theme', savedTheme);
    document.querySelector('.theme-toggle').textContent = savedTheme === 'dark' ? '☀️' : '🌙';
    function toggleTheme(){
        const current = html.getAttribute('data-theme');
        const next = current === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-theme', next);
        localStorage.setItem('stockit_theme', next);
        document.querySelector('.theme-toggle').textContent = next === 'dark' ? '☀️' : '🌙';
    }
</script>
</body>
</html>
