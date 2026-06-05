<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// ── Traitement des actions POST ───────────────────────────────────

$flash = '';
$flash_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $target_mail = trim($_POST['mail'] ?? '');

    if (!$target_mail) {
        $flash = 'Utilisateur invalide.';
        $flash_type = 'error';
    } elseif ($action === 'autoriser') {
        $pdo->prepare("UPDATE users SET autorise = 1, updated_at = current_timestamp() WHERE mail = ?")
            ->execute([$target_mail]);
        $flash = "Accès accordé à <strong>" . htmlspecialchars($target_mail) . "</strong>.";
        $flash_type = 'success';
    } elseif ($action === 'refuser') {
        // On ne peut pas se bloquer soi-même
        if ($target_mail === $user_mail) {
            $flash = 'Vous ne pouvez pas révoquer votre propre accès.';
            $flash_type = 'error';
        } else {
            $pdo->prepare("UPDATE users SET autorise = 0, updated_at = current_timestamp() WHERE mail = ?")
                ->execute([$target_mail]);
            $flash = "Accès révoqué pour <strong>" . htmlspecialchars($target_mail) . "</strong>.";
            $flash_type = 'warning';
        }
    } elseif ($action === 'supprimer') {
        if ($target_mail === $user_mail) {
            $flash = 'Vous ne pouvez pas supprimer votre propre compte.';
            $flash_type = 'error';
        } else {
            $pdo->prepare("DELETE FROM users WHERE mail = ?")
                ->execute([$target_mail]);
            $flash = "Utilisateur <strong>" . htmlspecialchars($target_mail) . "</strong> supprimé.";
            $flash_type = 'success';
        }
    }
}

// ── Récupération des utilisateurs ────────────────────────────────

$filter = $_GET['filter'] ?? 'tous';  // tous | autorises | en_attente

$whereClause = match($filter) {
    'autorises'  => 'WHERE autorise = 1',
    'en_attente' => 'WHERE autorise = 0',
    default      => '',
};

$users = $pdo->query("
    SELECT *, (mail = " . $pdo->quote($user_mail) . ") AS is_me
    FROM users
    $whereClause
    ORDER BY autorise DESC, created_at DESC
")->fetchAll();

$counts = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(autorise = 1) AS autorises,
        SUM(autorise = 0) AS en_attente
    FROM users
")->fetch();

// ── Layout ───────────────────────────────────────────────────────
$active_page = 'admin_users';
$alert_count = $pdo->query("SELECT COUNT(*) FROM produits WHERE actif = 1 AND quantite <= seuil_alerte")->fetchColumn();

require_once __DIR__ . '/includes/layout_start.php';
?>

<div style="padding: 28px 32px;">

    <!-- En-tête -->
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
        <div>
            <h1 style="font-size:22px; font-weight:700; color:var(--text); margin-bottom:4px;">
                👥 Gestion des utilisateurs
            </h1>
            <p style="font-size:14px; color:var(--text2);">
                Gérez les accès à <?php echo htmlspecialchars(APP_NAME); ?>. Tout utilisateur SSO est inscrit automatiquement avec un accès refusé par défaut.
            </p>
        </div>
    </div>

    <!-- Flash message -->
    <?php if ($flash): ?>
    <div style="
        padding: 14px 18px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-size: 14px;
        font-weight: 500;
        background: <?php echo $flash_type === 'success' ? 'var(--success-bg, #f0fdf4)' : ($flash_type === 'warning' ? '#fffbeb' : '#fef2f2'); ?>;
        color: <?php echo $flash_type === 'success' ? '#166534' : ($flash_type === 'warning' ? '#92400e' : '#dc2626'); ?>;
        border: 1px solid <?php echo $flash_type === 'success' ? '#bbf7d0' : ($flash_type === 'warning' ? '#fde68a' : '#fecaca'); ?>;
    ">
        <?php echo $flash; ?>
    </div>
    <?php endif; ?>

    <!-- Compteurs -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:16px; margin-bottom:24px;">
        <div style="background:var(--card); border:1px solid var(--border); border-radius:12px; padding:18px 20px;">
            <div style="font-size:28px; font-weight:700; color:var(--primary);"><?php echo $counts['total']; ?></div>
            <div style="font-size:13px; color:var(--text2); margin-top:4px;">Utilisateurs total</div>
        </div>
        <div style="background:var(--card); border:1px solid var(--border); border-radius:12px; padding:18px 20px;">
            <div style="font-size:28px; font-weight:700; color:#16a34a;"><?php echo $counts['autorises']; ?></div>
            <div style="font-size:13px; color:var(--text2); margin-top:4px;">Accès autorisés</div>
        </div>
        <div style="background:var(--card); border:1px solid var(--border); border-radius:12px; padding:18px 20px; <?php echo $counts['en_attente'] > 0 ? 'border-color:#fca5a5;' : ''; ?>">
            <div style="font-size:28px; font-weight:700; color:#dc2626;"><?php echo $counts['en_attente']; ?></div>
            <div style="font-size:13px; color:var(--text2); margin-top:4px;">En attente</div>
        </div>
    </div>

    <!-- Filtres -->
    <div style="display:flex; gap:8px; margin-bottom:20px; flex-wrap:wrap;">
        <?php
        $filters = ['tous' => 'Tous', 'autorises' => '✅ Autorisés', 'en_attente' => '⏳ En attente'];
        foreach ($filters as $key => $label): ?>
            <a href="?filter=<?php echo $key; ?>"
               style="
                padding: 7px 14px;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 500;
                text-decoration: none;
                border: 1px solid var(--border);
                transition: all .15s;
                background: <?php echo $filter === $key ? 'var(--primary)' : 'var(--card)'; ?>;
                color: <?php echo $filter === $key ? '#fff' : 'var(--text2)'; ?>;
               ">
                <?php echo $label; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Tableau -->
    <div style="background:var(--card); border:1px solid var(--border); border-radius:12px; overflow:hidden;">
        <?php if (empty($users)): ?>
            <div style="text-align:center; padding:48px; color:var(--text2); font-size:14px;">
                Aucun utilisateur trouvé.
            </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:14px;">
            <thead>
                <tr style="background:var(--bg); border-bottom:1px solid var(--border);">
                    <th style="padding:12px 16px; text-align:left; font-weight:600; color:var(--text2); font-size:12px; text-transform:uppercase; letter-spacing:.05em;">Utilisateur</th>
                    <th style="padding:12px 16px; text-align:left; font-weight:600; color:var(--text2); font-size:12px; text-transform:uppercase; letter-spacing:.05em;">Service</th>
                    <th style="padding:12px 16px; text-align:left; font-weight:600; color:var(--text2); font-size:12px; text-transform:uppercase; letter-spacing:.05em;">1ère connexion</th>
                    <th style="padding:12px 16px; text-align:center; font-weight:600; color:var(--text2); font-size:12px; text-transform:uppercase; letter-spacing:.05em;">Statut</th>
                    <th style="padding:12px 16px; text-align:center; font-weight:600; color:var(--text2); font-size:12px; text-transform:uppercase; letter-spacing:.05em;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr style="border-bottom:1px solid var(--border); <?php echo $u['is_me'] ? 'background:rgba(0,90,156,.04);' : ''; ?>">
                    <td style="padding:14px 16px;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div style="
                                width:36px; height:36px;
                                border-radius:50%;
                                background: <?php echo $u['autorise'] ? 'var(--primary)' : '#94a3b8'; ?>;
                                color:#fff;
                                display:flex; align-items:center; justify-content:center;
                                font-weight:700; font-size:13px; flex-shrink:0;
                            ">
                                <?php echo strtoupper(substr($u['prenom'] ?? '?', 0, 1) . substr($u['nom'] ?? '', 0, 1)); ?>
                            </div>
                            <div>
                                <div style="font-weight:600; color:var(--text);">
                                    <?php echo htmlspecialchars(trim(($u['prenom'] ?? '') . ' ' . ($u['nom'] ?? ''))); ?>
                                    <?php if ($u['is_me']): ?>
                                        <span style="font-size:11px; background:#dbeafe; color:#1d4ed8; border-radius:4px; padding:1px 6px; margin-left:4px; font-weight:500;">Vous</span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size:12px; color:var(--text2);"><?php echo htmlspecialchars($u['mail']); ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="padding:14px 16px; color:var(--text2); font-size:13px;">
                        <?php echo htmlspecialchars($u['service'] ?? '—'); ?>
                    </td>
                    <td style="padding:14px 16px; color:var(--text2); font-size:13px; white-space:nowrap;">
                        <?php
                        $dt = new DateTime($u['created_at']);
                        echo $dt->format('d/m/Y H:i');
                        ?>
                    </td>
                    <td style="padding:14px 16px; text-align:center;">
                        <?php if ($u['autorise']): ?>
                            <span style="display:inline-flex; align-items:center; gap:5px; background:#dcfce7; color:#16a34a; border-radius:6px; padding:4px 10px; font-size:12px; font-weight:600;">
                                ✅ Autorisé
                            </span>
                        <?php else: ?>
                            <span style="display:inline-flex; align-items:center; gap:5px; background:#fee2e2; color:#dc2626; border-radius:6px; padding:4px 10px; font-size:12px; font-weight:600;">
                                🔒 Refusé
                            </span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:14px 16px; text-align:center; white-space:nowrap;">
                        <?php if (!$u['is_me']): ?>
                        <div style="display:inline-flex; gap:6px; align-items:center;">
                            <?php if (!$u['autorise']): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="mail" value="<?php echo htmlspecialchars($u['mail']); ?>">
                                <input type="hidden" name="action" value="autoriser">
                                <button type="submit"
                                    title="Autoriser l'accès"
                                    style="background:#16a34a; color:#fff; border:none; border-radius:7px; padding:6px 12px; font-size:12px; font-weight:600; cursor:pointer;">
                                    ✅ Autoriser
                                </button>
                            </form>
                            <?php else: ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="mail" value="<?php echo htmlspecialchars($u['mail']); ?>">
                                <input type="hidden" name="action" value="refuser">
                                <button type="submit"
                                    title="Révoquer l'accès"
                                    style="background:#f59e0b; color:#fff; border:none; border-radius:7px; padding:6px 12px; font-size:12px; font-weight:600; cursor:pointer;">
                                    🚫 Révoquer
                                </button>
                            </form>
                            <?php endif; ?>
                            <form method="post" style="display:inline;"
                                onsubmit="return confirm('Supprimer cet utilisateur ? Il devra se reconnecter pour être réinscrit.');">
                                <input type="hidden" name="mail" value="<?php echo htmlspecialchars($u['mail']); ?>">
                                <input type="hidden" name="action" value="supprimer">
                                <button type="submit"
                                    title="Supprimer"
                                    style="background:transparent; color:#94a3b8; border:1px solid var(--border); border-radius:7px; padding:6px 10px; font-size:13px; cursor:pointer;">
                                    🗑️
                                </button>
                            </form>
                        </div>
                        <?php else: ?>
                            <span style="font-size:12px; color:var(--text2);">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <p style="font-size:12px; color:var(--text2); margin-top:16px; line-height:1.6;">
        ℹ️ Tout utilisateur qui se connecte via SSO est automatiquement enregistré dans cette liste avec un accès <strong>refusé</strong> par défaut. Autorisez-le manuellement pour lui donner accès à l'outil.
    </p>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
