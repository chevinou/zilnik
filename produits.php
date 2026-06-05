<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// ── Filtres & Recherche ───────────────────────────────────────────
$search     = trim($_GET['q'] ?? '');
$cat_filter = intval_safe($_GET['cat'] ?? 0);
$filter     = $_GET['filter'] ?? '';  // 'alerte', 'rupture'
$sort       = in_array($_GET['sort'] ?? '', ['nom','reference','quantite','updated_at'])
                ? $_GET['sort'] : 'nom';
$order      = ($_GET['order'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

// ── Construction requête ──────────────────────────────────────────
$where  = ['p.actif = 1'];
$params = [];

if ($search) {
    $where[]  = '(p.nom LIKE ? OR p.reference LIKE ? OR p.description LIKE ? OR p.emplacement LIKE ?)';
    $like     = "%$search%";
    $params   = array_merge($params, [$like, $like, $like, $like]);
}
if ($cat_filter) {
    $where[]  = 'p.categorie_id = ?';
    $params[] = $cat_filter;
}
if ($filter === 'alerte') {
    $where[] = 'p.quantite <= p.seuil_alerte';
}
if ($filter === 'rupture') {
    $where[] = 'p.quantite = 0';
}

$sql = "
    SELECT p.*, c.nom AS cat_nom, c.couleur AS cat_couleur, c.icone AS cat_icone
    FROM produits p
    LEFT JOIN categories c ON c.id = p.categorie_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY p.`$sort` $order
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll();

// ── Catégories pour filtre ────────────────────────────────────────
$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();

// ── Titre de page ─────────────────────────────────────────────────
$page_title  = match($filter) {
    'alerte'  => '🔴 Stock faible',
    'rupture' => '⛔ Ruptures',
    default   => 'Produits',
};
$active_page = 'produits';
require_once __DIR__ . '/includes/layout_start.php';

// Helpers de tri
function sort_url($col): string {
    global $sort, $order, $search, $cat_filter, $filter;
    $new_order = ($sort === $col && $order === 'asc') ? 'desc' : 'asc';
    return '?' . http_build_query(array_filter([
        'sort'   => $col,
        'order'  => $new_order,
        'q'      => $search,
        'cat'    => $cat_filter ?: null,
        'filter' => $filter ?: null,
    ]));
}
function sort_arrow($col): string {
    global $sort, $order;
    if ($sort !== $col) return '';
    return ' ' . ($order === 'asc' ? '↑' : '↓');
}
?>

<?php if ($filter === 'alerte'): ?>
<div class="alert-box alert-warning" style="margin-bottom:18px">
    <span class="alert-icon">⚠️</span>
    <div>Ces produits ont atteint ou dépassé leur seuil d'alerte. Pensez à les réapprovisionner.</div>
</div>
<?php endif; ?>

<!-- Toolbar -->
<div class="section-header">
    <h1 class="section-title"><?php echo $page_title; ?> <span class="text-muted" style="font-weight:400;font-size:14px">(<?php echo count($produits); ?>)</span></h1>
    <a href="produit_form.php" class="btn btn-primary">➕ Nouveau produit</a>
</div>

<div class="toolbar">
    <form method="get" style="display:contents">
        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
        <div class="search-box">
            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>"
                   placeholder="Rechercher…" autocomplete="off">
        </div>
        <select name="cat" class="filter-select" onchange="this.form.submit()">
            <option value="">Toutes catégories</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?php echo $cat['id']; ?>" <?php echo $cat_filter == $cat['id'] ? 'selected' : ''; ?>>
                <?php echo $cat['icone']; ?> <?php echo htmlspecialchars($cat['nom']); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select name="filter" class="filter-select" onchange="this.form.submit()">
            <option value="" <?php echo !$filter ? 'selected' : ''; ?>>Tous les produits</option>
            <option value="alerte"  <?php echo $filter === 'alerte'  ? 'selected' : ''; ?>>⚠️ Stock faible</option>
            <option value="rupture" <?php echo $filter === 'rupture' ? 'selected' : ''; ?>>🔴 Rupture</option>
        </select>
        <button type="submit" class="btn btn-secondary">Rechercher</button>
        <?php if ($search || $cat_filter || $filter): ?>
            <a href="produits.php" class="btn btn-ghost">✕ Effacer</a>
        <?php endif; ?>
    </form>
    <div style="margin-left:auto">
        <a href="export.php<?php echo $search || $cat_filter || $filter ? '?' . http_build_query(array_filter(['q'=>$search,'cat'=>$cat_filter,'filter'=>$filter])) : ''; ?>"
           class="btn btn-secondary btn-sm">📥 Export CSV</a>
    </div>
</div>

<!-- Tableau des produits -->
<div class="card">
    <?php if (empty($produits)): ?>
        <div class="card-body">
            <div class="empty-state">
                <div class="empty-icon">🔍</div>
                <div class="empty-title">Aucun produit trouvé</div>
                <div class="empty-sub">Essayez de modifier vos critères de recherche.</div>
                <a href="produit_form.php" class="btn btn-primary mt-3">Créer un produit</a>
            </div>
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th><a href="<?php echo sort_url('reference'); ?>" style="color:inherit">Référence<?php echo sort_arrow('reference'); ?></a></th>
                    <th><a href="<?php echo sort_url('nom'); ?>" style="color:inherit">Produit<?php echo sort_arrow('nom'); ?></a></th>
                    <th>Catégorie</th>
                    <th>Emplacement</th>
                    <th style="text-align:center"><a href="<?php echo sort_url('quantite'); ?>" style="color:inherit">Stock<?php echo sort_arrow('quantite'); ?></a></th>
                    <th style="text-align:center">Seuil</th>
                    <th>État</th>
                    <th style="text-align:center">Mouvement</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produits as $p): ?>
                <?php
                    $badge_class = stock_badge_class($p['quantite'], $p['seuil_alerte']);
                    $badge_label = stock_label($p['quantite'], $p['seuil_alerte']);
                    $row_class   = $p['quantite'] <= 0 ? 'style="background:rgba(220,38,38,.04)"' : '';
                ?>
                <tr <?php echo $row_class; ?>>
                    <!-- Référence -->
                    <td class="font-mono" style="font-size:12.5px;color:var(--text2)">
                        <?php echo htmlspecialchars($p['reference']); ?>
                    </td>
                    <!-- Produit -->
                    <td>
                        <div style="font-weight:600"><?php echo htmlspecialchars($p['nom']); ?></div>
                        <?php if ($p['description']): ?>
                            <div class="text-sm text-muted" style="max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                <?php echo htmlspecialchars($p['description']); ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <!-- Catégorie -->
                    <td>
                        <?php if ($p['cat_nom']): ?>
                        <span style="display:inline-flex;align-items:center;gap:5px;font-size:12.5px">
                            <span style="font-size:15px"><?php echo $p['cat_icone']; ?></span>
                            <?php echo htmlspecialchars($p['cat_nom']); ?>
                        </span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <!-- Emplacement -->
                    <td class="text-sm text-muted">
                        <?php echo $p['emplacement'] ? '📍 ' . htmlspecialchars($p['emplacement']) : '—'; ?>
                    </td>
                    <!-- Stock -->
                    <td style="text-align:center">
                        <span class="qty-value" data-qty-id="<?php echo $p['id']; ?>" style="font-size:16px;font-weight:700">
                            <?php echo $p['quantite']; ?>
                        </span>
                        <div class="text-muted text-sm"><?php echo htmlspecialchars($p['unite']); ?></div>
                    </td>
                    <!-- Seuil -->
                    <td style="text-align:center;color:var(--text2);font-size:13px">
                        <?php echo $p['seuil_alerte']; ?>
                    </td>
                    <!-- État -->
                    <td>
                        <span class="badge <?php echo $badge_class; ?>" data-badge-id="<?php echo $p['id']; ?>">
                            <?php echo $badge_label; ?>
                        </span>
                    </td>
                    <!-- Boutons mouvement rapide -->
                    <td style="text-align:center">
                        <div class="qty-control">
                            <button class="qty-btn" title="Sortie"
                                onclick="openMvtModal(<?php echo $p['id']; ?>, '<?php echo addslashes($p['nom']); ?>', <?php echo $p['quantite']; ?>)">
                                –
                            </button>
                            <button class="qty-btn" style="background:var(--success-bg);border-color:var(--success);color:var(--success)"
                                title="Entrée"
                                onclick="openMvtModal(<?php echo $p['id']; ?>, '<?php echo addslashes($p['nom']); ?>', <?php echo $p['quantite']; ?>)">
                                +
                            </button>
                        </div>
                    </td>
                    <!-- Actions -->
                    <td>
                        <div class="flex gap-2">
                            <a href="produit_form.php?id=<?php echo $p['id']; ?>" class="btn btn-icon btn-secondary" title="Modifier">✏️</a>
                            <button class="btn btn-icon btn-ghost" title="Supprimer"
                                onclick="confirmDelete(<?php echo $p['id']; ?>, '<?php echo addslashes($p['nom']); ?>')">
                                🗑️
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Modal confirmation suppression -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">🗑️ Supprimer le produit</div>
            <button class="modal-close" onclick="document.getElementById('deleteModal').classList.remove('open')">✕</button>
        </div>
        <div class="modal-body">
            <div class="alert-box alert-danger">
                <span class="alert-icon">⚠️</span>
                <div>
                    Voulez-vous archiver <strong id="deleteProductName">ce produit</strong> ?
                    <div style="font-size:12px;margin-top:4px">L'historique des mouvements sera conservé.</div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="document.getElementById('deleteModal').classList.remove('open')">Annuler</button>
            <button class="btn btn-danger" id="deleteConfirmBtn">Archiver</button>
        </div>
    </div>
</div>

<script>
let deleteId = null;

function confirmDelete(id, nom) {
    deleteId = id;
    document.getElementById('deleteProductName').textContent = nom;
    document.getElementById('deleteModal').classList.add('open');
}

document.getElementById('deleteConfirmBtn').addEventListener('click', async function() {
    if (!deleteId) return;
    this.disabled = true;
    this.textContent = '…';
    try {
        const resp = await fetch('ajax.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({action:'delete_produit', id: deleteId})
        });
        const data = await resp.json();
        if (data.success) {
            document.getElementById('deleteModal').classList.remove('open');
            showToast('Produit archivé', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(data.error || 'Erreur', 'error');
        }
    } catch(e) {
        showToast('Erreur réseau', 'error');
    } finally {
        this.disabled = false;
        this.textContent = 'Archiver';
    }
});

document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('open');
});
</script>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
