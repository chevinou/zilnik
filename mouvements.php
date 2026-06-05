<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// ── Filtres ───────────────────────────────────────────────────────
$search     = trim($_GET['q']       ?? '');
$type_filter= in_array($_GET['type'] ?? '', ['entree','sortie','ajustement']) ? $_GET['type'] : '';
$produit_id = intval_safe($_GET['produit'] ?? 0);
$date_from  = $_GET['date_from'] ?? '';
$date_to    = $_GET['date_to']   ?? '';
$page       = max(1, intval_safe($_GET['page'] ?? 1));
$per_page   = 30;

// ── Construction requête ──────────────────────────────────────────
$where  = ['1=1'];
$params = [];

if ($search) {
    $where[]  = '(p.nom LIKE ? OR p.reference LIKE ? OR m.commentaire LIKE ? OR m.user_nom LIKE ?)';
    $like     = "%$search%";
    $params   = array_merge($params, [$like, $like, $like, $like]);
}
if ($type_filter) {
    $where[]  = 'm.type = ?';
    $params[] = $type_filter;
}
if ($produit_id) {
    $where[]  = 'm.produit_id = ?';
    $params[] = $produit_id;
}
if ($date_from) {
    $where[]  = 'DATE(m.created_at) >= ?';
    $params[] = $date_from;
}
if ($date_to) {
    $where[]  = 'DATE(m.created_at) <= ?';
    $params[] = $date_to;
}

$where_sql = implode(' AND ', $where);

// Comptage total
$count_stmt = $pdo->prepare("
    SELECT COUNT(*) FROM mouvements m
    JOIN produits p ON p.id = m.produit_id
    WHERE $where_sql
");
$count_stmt->execute($params);
$total = (int)$count_stmt->fetchColumn();
$total_pages = max(1, ceil($total / $per_page));
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

// Résultats
$stmt = $pdo->prepare("
    SELECT m.*, p.nom AS produit_nom, p.reference, c.nom AS cat_nom, c.icone AS cat_icone
    FROM mouvements m
    JOIN produits p ON p.id = m.produit_id
    LEFT JOIN categories c ON c.id = p.categorie_id
    WHERE $where_sql
    ORDER BY m.created_at DESC
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$mouvements = $stmt->fetchAll();

// Récupère le produit filtré pour l'affichage
$produit_filtre = null;
if ($produit_id) {
    $ps = $pdo->prepare("SELECT nom, reference FROM produits WHERE id = ?");
    $ps->execute([$produit_id]);
    $produit_filtre = $ps->fetch();
}

// Stats globales
$stats_stmt = $pdo->query("SELECT type, COUNT(*) AS nb, SUM(quantite) AS total_qte FROM mouvements GROUP BY type");
$stats = [];
foreach ($stats_stmt->fetchAll() as $row) {
    $stats[$row['type']] = $row;
}

function pagination_url(int $p, array $filters): string {
    return '?' . http_build_query(array_filter(array_merge($filters, ['page' => $p])));
}
$filters_arr = array_filter([
    'q' => $search, 'type' => $type_filter,
    'produit' => $produit_id ?: null,
    'date_from' => $date_from, 'date_to' => $date_to,
]);

$page_title  = 'Historique des mouvements';
$active_page = 'mouvements';
require_once __DIR__ . '/includes/layout_start.php';
?>

<!-- Stats rapides mouvements -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--success-bg)">⬆️</div>
        <div class="stat-body">
            <div class="stat-value" style="color:var(--success)"><?php echo number_format($stats['entree']['nb'] ?? 0); ?></div>
            <div class="stat-label">Entrées · <?php echo number_format($stats['entree']['total_qte'] ?? 0); ?> unités</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--danger-bg)">⬇️</div>
        <div class="stat-body">
            <div class="stat-value" style="color:var(--danger)"><?php echo number_format($stats['sortie']['nb'] ?? 0); ?></div>
            <div class="stat-label">Sorties · <?php echo number_format($stats['sortie']['total_qte'] ?? 0); ?> unités</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--warning-bg)">🔄</div>
        <div class="stat-body">
            <div class="stat-value" style="color:var(--warning)"><?php echo number_format($stats['ajustement']['nb'] ?? 0); ?></div>
            <div class="stat-label">Ajustements</div>
        </div>
    </div>
</div>

<!-- En-tête + filtres -->
<div class="section-header">
    <h1 class="section-title">
        📋 Historique
        <?php if ($produit_filtre): ?>
            <span class="text-muted" style="font-size:14px;font-weight:400">
                — <?php echo htmlspecialchars($produit_filtre['nom']); ?>
                (<?php echo htmlspecialchars($produit_filtre['reference']); ?>)
            </span>
        <?php endif; ?>
    </h1>
    <span class="text-muted"><?php echo number_format($total); ?> résultat(s)</span>
</div>

<!-- Filtres -->
<div class="card" style="margin-bottom:18px">
    <div class="card-body" style="padding:14px 18px">
        <form method="get" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end">
            <div class="search-box" style="flex:1;min-width:180px">
                <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="Produit, commentaire, utilisateur…">
            </div>
            <select name="type" class="filter-select">
                <option value="">Tous types</option>
                <option value="entree"     <?php echo $type_filter === 'entree'     ? 'selected' : ''; ?>>⬆️ Entrées</option>
                <option value="sortie"     <?php echo $type_filter === 'sortie'     ? 'selected' : ''; ?>>⬇️ Sorties</option>
                <option value="ajustement" <?php echo $type_filter === 'ajustement' ? 'selected' : ''; ?>>🔄 Ajustements</option>
            </select>
            <div style="display:flex;align-items:center;gap:6px">
                <label style="font-size:12px;color:var(--text2);text-transform:none;letter-spacing:0">Du</label>
                <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>"
                       style="padding:8px;border:1px solid var(--border);border-radius:6px;background:var(--card);color:var(--text);outline:none;font-size:13px">
                <label style="font-size:12px;color:var(--text2);text-transform:none;letter-spacing:0">au</label>
                <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>"
                       style="padding:8px;border:1px solid var(--border);border-radius:6px;background:var(--card);color:var(--text);outline:none;font-size:13px">
            </div>
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <?php if (!empty($filters_arr)): ?>
                <a href="mouvements.php" class="btn btn-ghost">✕ Effacer</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Tableau mouvements -->
<div class="card">
    <?php if (empty($mouvements)): ?>
        <div class="card-body">
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <div class="empty-title">Aucun mouvement trouvé</div>
                <div class="empty-sub">Modifiez vos critères de recherche.</div>
            </div>
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date & heure</th>
                    <th>Produit</th>
                    <th>Type</th>
                    <th style="text-align:center">Quantité</th>
                    <th style="text-align:center">Avant → Après</th>
                    <th>Par qui</th>
                    <th>Service</th>
                    <th>Commentaire</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mouvements as $m): ?>
                <tr>
                    <td style="white-space:nowrap;font-size:12.5px;color:var(--text2)">
                        <?php echo date_fr($m['created_at']); ?>
                    </td>
                    <td>
                        <div style="font-weight:600;font-size:13px">
                            <?php echo htmlspecialchars($m['produit_nom']); ?>
                        </div>
                        <div style="font-family:monospace;font-size:11.5px;color:var(--text2)">
                            <?php echo htmlspecialchars($m['reference']); ?>
                        </div>
                    </td>
                    <td>
                        <span class="<?php echo mouvement_class($m['type']); ?>" style="font-size:13px">
                            <?php echo mouvement_icon($m['type']); ?>&nbsp;<?php echo mouvement_label($m['type']); ?>
                        </span>
                    </td>
                    <td style="text-align:center;font-weight:700;font-size:15px">
                        <?php
                            $sign = match($m['type']) {
                                'entree' => '+',
                                'sortie' => '−',
                                default  => '±',
                            };
                            $color = match($m['type']) {
                                'entree' => 'var(--success)',
                                'sortie' => 'var(--danger)',
                                default  => 'var(--warning)',
                            };
                        ?>
                        <span style="color:<?php echo $color ?>">
                            <?php echo $sign . (int)$m['quantite']; ?>
                        </span>
                    </td>
                    <td style="text-align:center;font-size:13px;color:var(--text2)">
                        <?php echo $m['quantite_avant']; ?>
                        <span style="color:var(--text3);margin:0 3px">→</span>
                        <strong style="color:var(--text)"><?php echo $m['quantite_apres']; ?></strong>
                    </td>
                    <td style="font-size:13px">
                        <?php echo htmlspecialchars($m['user_nom'] ?: '—'); ?>
                    </td>
                    <td style="font-size:12px;color:var(--text2)">
                        <?php echo htmlspecialchars($m['user_service'] ?: '—'); ?>
                    </td>
                    <td style="font-size:12.5px;color:var(--text2);max-width:200px">
                        <?php echo htmlspecialchars($m['commentaire'] ?: '—'); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="card-footer" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
        <div class="text-muted text-sm">
            Page <?php echo $page; ?> sur <?php echo $total_pages; ?>
            · <?php echo number_format($total); ?> résultat(s)
        </div>
        <div style="display:flex;gap:6px">
            <?php if ($page > 1): ?>
                <a href="<?php echo pagination_url(1, $filters_arr); ?>" class="btn btn-secondary btn-sm">«</a>
                <a href="<?php echo pagination_url($page - 1, $filters_arr); ?>" class="btn btn-secondary btn-sm">‹</a>
            <?php endif; ?>
            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <a href="<?php echo pagination_url($i, $filters_arr); ?>"
                   class="btn btn-sm <?php echo $i === $page ? 'btn-primary' : 'btn-secondary'; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
                <a href="<?php echo pagination_url($page + 1, $filters_arr); ?>" class="btn btn-secondary btn-sm">›</a>
                <a href="<?php echo pagination_url($total_pages, $filters_arr); ?>" class="btn btn-secondary btn-sm">»</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
