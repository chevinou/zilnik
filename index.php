<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// ── Statistiques ──────────────────────────────────────────────────
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN quantite = 0 THEN 1 ELSE 0 END) AS ruptures,
        SUM(CASE WHEN quantite > 0 AND quantite <= seuil_alerte THEN 1 ELSE 0 END) AS alertes,
        SUM(quantite) AS total_unites
    FROM produits WHERE actif = 1
")->fetch();

// ── Produits en alerte ou rupture ────────────────────────────────
$alertes = $pdo->query("
    SELECT p.*, c.nom AS cat_nom, c.couleur AS cat_couleur, c.icone AS cat_icone
    FROM produits p
    LEFT JOIN categories c ON c.id = p.categorie_id
    WHERE p.actif = 1 AND p.quantite <= p.seuil_alerte
    ORDER BY p.quantite ASC, p.nom ASC
    LIMIT 10
")->fetchAll();

// ── Derniers mouvements ───────────────────────────────────────────
$derniers_mvt = $pdo->query("
    SELECT m.*, p.nom AS produit_nom, p.reference
    FROM mouvements m
    JOIN produits p ON p.id = m.produit_id
    ORDER BY m.created_at DESC
    LIMIT 12
")->fetchAll();

// ── Répartition par catégorie ────────────────────────────────────
$par_cat = $pdo->query("
    SELECT c.nom, c.couleur, c.icone, COUNT(p.id) AS nb_produits, SUM(p.quantite) AS total_stock
    FROM categories c
    LEFT JOIN produits p ON p.categorie_id = c.id AND p.actif = 1
    GROUP BY c.id
    ORDER BY nb_produits DESC
")->fetchAll();

$page_title  = 'Tableau de bord';
$active_page = 'dashboard';
require_once __DIR__ . '/includes/layout_start.php';
?>

<!-- Alertes urgentes -->
<?php if (($stats['ruptures'] + $stats['alertes']) > 0): ?>
<div class="alert-box alert-danger">
    <span class="alert-icon">🚨</span>
    <div>
        <strong><?php echo (int)$stats['ruptures']; ?> rupture(s)</strong> et
        <strong><?php echo (int)$stats['alertes']; ?> produit(s) en stock critique</strong>
        nécessitent votre attention.
        <a href="produits.php?filter=alerte" style="color:inherit;font-weight:700;margin-left:6px;">Voir →</a>
    </div>
</div>
<?php endif; ?>

<!-- Cartes statistiques -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background:#dbeafe">📦</div>
        <div class="stat-body">
            <div class="stat-value"><?php echo (int)$stats['total']; ?></div>
            <div class="stat-label">Références actives</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#dcfce7">🔢</div>
        <div class="stat-body">
            <div class="stat-value"><?php echo number_format((int)$stats['total_unites']); ?></div>
            <div class="stat-label">Unités en stock</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#fef3c7">⚠️</div>
        <div class="stat-body">
            <div class="stat-value" style="color:var(--warning)"><?php echo (int)$stats['alertes']; ?></div>
            <div class="stat-label">Stock critique</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#fee2e2">🔴</div>
        <div class="stat-body">
            <div class="stat-value" style="color:var(--danger)"><?php echo (int)$stats['ruptures']; ?></div>
            <div class="stat-label">En rupture</div>
        </div>
    </div>
</div>

<!-- Grille principale -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px">

    <!-- Produits en alerte -->
    <div class="card" style="grid-column: <?php echo count($alertes) > 0 ? '1' : '1/-1'; ?>">
        <div class="card-header">
            <div class="card-title">🚨 Produits à réapprovisionner</div>
            <a href="produits.php?filter=alerte" class="btn btn-sm btn-secondary">Voir tout</a>
        </div>
        <?php if (empty($alertes)): ?>
            <div class="card-body">
                <div class="empty-state" style="padding:30px">
                    <div class="empty-icon">✅</div>
                    <div class="empty-title">Tous les stocks sont OK !</div>
                </div>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Produit</th>
                        <th>Quantité</th>
                        <th>État</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alertes as $p): ?>
                    <tr>
                        <td class="font-mono text-muted"><?php echo htmlspecialchars($p['reference']); ?></td>
                        <td>
                            <div style="font-weight:600"><?php echo htmlspecialchars($p['nom']); ?></div>
                            <?php if ($p['emplacement']): ?>
                                <div class="text-sm text-muted">📍 <?php echo htmlspecialchars($p['emplacement']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="qty-value" data-qty-id="<?php echo $p['id']; ?>">
                                <?php echo $p['quantite']; ?>
                            </span>
                            <span class="text-muted text-sm"> / <?php echo $p['seuil_alerte']; ?></span>
                        </td>
                        <td>
                            <span class="badge <?php echo stock_badge_class($p['quantite'], $p['seuil_alerte']); ?>"
                                  data-badge-id="<?php echo $p['id']; ?>">
                                <?php echo stock_label($p['quantite'], $p['seuil_alerte']); ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-primary"
                                onclick="openMvtModal(<?php echo $p['id']; ?>, '<?php echo addslashes($p['nom']); ?>', <?php echo $p['quantite']; ?>)">
                                + Stock
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Répartition par catégorie -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🏷️ Par catégorie</div>
        </div>
        <div class="card-body" style="padding:0">
            <?php foreach ($par_cat as $cat): ?>
            <?php if (!$cat['nb_produits']) continue; ?>
            <div style="display:flex;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid var(--border)">
                <span style="font-size:20px"><?php echo $cat['icone']; ?></span>
                <div style="flex:1">
                    <div style="font-weight:600;font-size:13.5px"><?php echo htmlspecialchars($cat['nom']); ?></div>
                    <div class="text-sm text-muted"><?php echo $cat['nb_produits']; ?> référence(s)</div>
                </div>
                <div style="text-align:right">
                    <div style="font-weight:700;font-size:15px"><?php echo number_format((int)$cat['total_stock']); ?></div>
                    <div class="text-sm text-muted">unités</div>
                </div>
                <div style="width:8px;height:8px;border-radius:50%;background:<?php echo htmlspecialchars($cat['couleur']); ?>;flex-shrink:0"></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Derniers mouvements -->
<div class="card">
    <div class="card-header">
        <div class="card-title">📋 Derniers mouvements</div>
        <a href="mouvements.php" class="btn btn-sm btn-secondary">Historique complet</a>
    </div>
    <?php if (empty($derniers_mvt)): ?>
        <div class="card-body">
            <div class="empty-state" style="padding:30px">
                <div class="empty-icon">📭</div>
                <div class="empty-title">Aucun mouvement enregistré</div>
            </div>
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Produit</th>
                    <th>Type</th>
                    <th>Qté</th>
                    <th>Avant → Après</th>
                    <th>Par</th>
                    <th>Commentaire</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($derniers_mvt as $m): ?>
                <tr>
                    <td class="text-sm text-muted" style="white-space:nowrap"><?php echo date_fr($m['created_at']); ?></td>
                    <td>
                        <div style="font-weight:600;font-size:13px"><?php echo htmlspecialchars($m['produit_nom']); ?></div>
                        <div class="font-mono text-muted" style="font-size:11px"><?php echo htmlspecialchars($m['reference']); ?></div>
                    </td>
                    <td>
                        <span class="<?php echo mouvement_class($m['type']); ?>">
                            <?php echo mouvement_icon($m['type']); ?> <?php echo mouvement_label($m['type']); ?>
                        </span>
                    </td>
                    <td style="font-weight:700"><?php echo (int)$m['quantite']; ?></td>
                    <td class="text-muted text-sm">
                        <?php echo $m['quantite_avant']; ?> → <strong><?php echo $m['quantite_apres']; ?></strong>
                    </td>
                    <td class="text-sm">
                        <?php echo htmlspecialchars($m['user_nom'] ?: '—'); ?>
                        <?php if ($m['user_service']): ?>
                            <div class="text-muted" style="font-size:11px"><?php echo htmlspecialchars($m['user_service']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted text-sm"><?php echo htmlspecialchars($m['commentaire'] ?: '—'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
