<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$errors  = [];
$success = '';
$edit_cat = null;
$edit_id  = intval_safe($_GET['edit'] ?? 0);

if ($edit_id) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_cat = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $nom      = trim($_POST['nom']     ?? '');
    $couleur  = preg_match('/^#[0-9a-f]{6}$/i', $_POST['couleur'] ?? '') ? $_POST['couleur'] : '#005a9c';
    $icone    = trim($_POST['icone']   ?? '📦');
    $cat_id   = intval_safe($_POST['cat_id'] ?? 0);

    if ($action === 'delete' && $cat_id) {
        $pdo->prepare("UPDATE produits SET categorie_id = NULL WHERE categorie_id = ?")->execute([$cat_id]);
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$cat_id]);
        header('Location: categories.php?msg=deleted');
        exit;
    }

    if (!$nom) $errors[] = 'Le nom de la catégorie est obligatoire.';

    if (empty($errors)) {
        if ($cat_id) {
            $pdo->prepare("UPDATE categories SET nom = ?, couleur = ?, icone = ? WHERE id = ?")
                ->execute([$nom, $couleur, $icone, $cat_id]);
            header('Location: categories.php?msg=updated');
        } else {
            $pdo->prepare("INSERT INTO categories (nom, couleur, icone) VALUES (?, ?, ?)")
                ->execute([$nom, $couleur, $icone]);
            header('Location: categories.php?msg=created');
        }
        exit;
    }
}

$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) AS nb_produits
    FROM categories c
    LEFT JOIN produits p ON p.categorie_id = c.id AND p.actif = 1
    GROUP BY c.id
    ORDER BY c.nom
")->fetchAll();

$msg = $_GET['msg'] ?? '';
$page_title  = 'Catégories';
$active_page = 'categories';
require_once __DIR__ . '/includes/layout_start.php';
?>

<?php if ($msg === 'created'): ?>
<div class="alert-box alert-success mb-3"><span class="alert-icon">✅</span>Catégorie créée.</div>
<?php elseif ($msg === 'updated'): ?>
<div class="alert-box alert-success mb-3"><span class="alert-icon">✅</span>Catégorie mise à jour.</div>
<?php elseif ($msg === 'deleted'): ?>
<div class="alert-box alert-info mb-3"><span class="alert-icon">ℹ️</span>Catégorie supprimée. Les produits associés ont été dissociés.</div>
<?php endif; ?>

<?php foreach ($errors as $e): ?>
<div class="alert-box alert-danger mb-3"><span class="alert-icon">⚠️</span><?php echo htmlspecialchars($e); ?></div>
<?php endforeach; ?>

<div style="display:grid;grid-template-columns:1fr 360px;gap:20px;align-items:start">

    <!-- Liste des catégories -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🏷️ Catégories existantes</div>
        </div>
        <?php if (empty($categories)): ?>
        <div class="card-body">
            <div class="empty-state" style="padding:30px">
                <div class="empty-icon">🏷️</div>
                <div class="empty-title">Aucune catégorie</div>
            </div>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Catégorie</th><th>Couleur</th><th>Produits</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td>
                            <span style="font-size:20px"><?php echo $cat['icone']; ?></span>
                            <strong style="margin-left:8px"><?php echo htmlspecialchars($cat['nom']); ?></strong>
                        </td>
                        <td>
                            <span style="display:inline-flex;align-items:center;gap:6px">
                                <span style="width:16px;height:16px;border-radius:4px;background:<?php echo $cat['couleur']; ?>;display:inline-block"></span>
                                <span class="font-mono text-sm"><?php echo $cat['couleur']; ?></span>
                            </span>
                        </td>
                        <td><?php echo $cat['nb_produits']; ?> produit(s)</td>
                        <td>
                            <div class="flex gap-2">
                                <a href="categories.php?edit=<?php echo $cat['id']; ?>" class="btn btn-icon btn-secondary" title="Modifier">✏️</a>
                                <?php if (!$cat['nb_produits']): ?>
                                <form method="post" onsubmit="return confirm('Supprimer cette catégorie ?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="cat_id" value="<?php echo $cat['id']; ?>">
                                    <button type="submit" class="btn btn-icon btn-ghost" title="Supprimer">🗑️</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Formulaire création/édition -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><?php echo $edit_cat ? '✏️ Modifier' : '➕ Nouvelle catégorie'; ?></div>
        </div>
        <div class="card-body">
            <form method="post" style="display:flex;flex-direction:column;gap:14px">
                <?php if ($edit_cat): ?>
                <input type="hidden" name="cat_id" value="<?php echo $edit_cat['id']; ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="nom" required
                           value="<?php echo htmlspecialchars($edit_cat['nom'] ?? ''); ?>"
                           placeholder="Ex: Stockage, Câbles…">
                </div>
                <div class="form-group">
                    <label>Icône (emoji)</label>
                    <input type="text" name="icone"
                           value="<?php echo htmlspecialchars($edit_cat['icone'] ?? '📦'); ?>"
                           placeholder="Ex: 💾 🔌 🖱️"
                           style="font-size:22px;text-align:center">
                </div>
                <div class="form-group">
                    <label>Couleur</label>
                    <div style="display:flex;gap:8px;align-items:center">
                        <input type="color" name="couleur"
                               value="<?php echo htmlspecialchars($edit_cat['couleur'] ?? '#005a9c'); ?>"
                               style="width:48px;height:40px;padding:3px;border:1px solid var(--border);border-radius:6px;cursor:pointer;background:var(--card)">
                        <input type="text" name="couleur_text" placeholder="#005a9c" readonly
                               style="flex:1;font-family:monospace" id="couleurText"
                               value="<?php echo htmlspecialchars($edit_cat['couleur'] ?? '#005a9c'); ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px">
                    <?php echo $edit_cat ? '💾 Enregistrer' : '✅ Créer la catégorie'; ?>
                </button>
                <?php if ($edit_cat): ?>
                <a href="categories.php" class="btn btn-ghost" style="width:100%;justify-content:center">Annuler</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelector('input[type="color"]').addEventListener('input', function() {
    document.getElementById('couleurText').value = this.value;
    this.nextElementSibling.value = this.value;
});
</script>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
