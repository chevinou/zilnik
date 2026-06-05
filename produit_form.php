<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$id       = intval_safe($_GET['id'] ?? 0);
$is_edit  = $id > 0;
$errors   = [];
$success  = false;
$produit  = [
    'id'           => 0,
    'reference'    => '',
    'nom'          => '',
    'categorie_id' => '',
    'description'  => '',
    'quantite'     => 0,
    'seuil_alerte' => 5,
    'unite'        => 'unité(s)',
    'fournisseur'  => '',
    'emplacement'  => '',
    'actif'        => 1,
];

// ── Chargement en mode édition ────────────────────────────────────
if ($is_edit) {
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ? AND actif = 1");
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) {
        header('Location: produits.php');
        exit;
    }
    $produit = $data;
}

// ── Traitement du formulaire ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produit = [
        'id'           => $id,
        'reference'    => trim($_POST['reference']    ?? ''),
        'nom'          => trim($_POST['nom']          ?? ''),
        'categorie_id' => intval_safe($_POST['categorie_id'] ?? 0) ?: null,
        'description'  => trim($_POST['description']  ?? ''),
        'quantite'     => intval_safe($_POST['quantite'] ?? 0),
        'seuil_alerte' => max(0, intval_safe($_POST['seuil_alerte'] ?? 5)),
        'unite'        => trim($_POST['unite']        ?? 'unité(s)'),
        'fournisseur'  => trim($_POST['fournisseur']  ?? ''),
        'emplacement'  => trim($_POST['emplacement']  ?? ''),
        'actif'        => 1,
    ];

    // Validation
    if (!$produit['reference'])  $errors[] = 'La référence est obligatoire.';
    if (!$produit['nom'])        $errors[] = 'Le nom du produit est obligatoire.';
    if (strlen($produit['reference']) > 50) $errors[] = 'La référence ne doit pas dépasser 50 caractères.';

    if (empty($errors)) {
        // Vérifier unicité référence
        $check = $pdo->prepare("SELECT id FROM produits WHERE reference = ? AND id != ?");
        $check->execute([$produit['reference'], $id]);
        if ($check->fetch()) {
            $errors[] = 'Cette référence est déjà utilisée par un autre produit.';
        }
    }

    if (empty($errors)) {
        if ($is_edit) {
            $stmt = $pdo->prepare("
                UPDATE produits SET
                    reference = ?, nom = ?, categorie_id = ?, description = ?,
                    quantite = ?, seuil_alerte = ?, unite = ?,
                    fournisseur = ?, emplacement = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $produit['reference'], $produit['nom'], $produit['categorie_id'],
                $produit['description'] ?: null,
                $produit['quantite'], $produit['seuil_alerte'], $produit['unite'],
                $produit['fournisseur'] ?: null, $produit['emplacement'] ?: null,
                $id,
            ]);

            // Log mouvement si quantité a changé
            $ancien = $pdo->prepare("SELECT quantite FROM produits WHERE id = ?");
            // On a déjà mis à jour, donc on utilise $data['quantite'] (avant)
            if (isset($data) && $data['quantite'] != $produit['quantite']) {
                $pdo->prepare("
                    INSERT INTO mouvements
                        (produit_id, type, quantite, quantite_avant, quantite_apres, commentaire, user_nom, user_mail, user_service)
                    VALUES (?, 'ajustement', ?, ?, ?, 'Modification via formulaire', ?, ?, ?)
                ")->execute([
                    $id,
                    abs($produit['quantite'] - $data['quantite']),
                    $data['quantite'],
                    $produit['quantite'],
                    $user_full, $user_mail, $user_service,
                ]);
            }

            header('Location: produits.php?success=edit');
            exit;
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO produits
                    (reference, nom, categorie_id, description, quantite, seuil_alerte, unite, fournisseur, emplacement)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $produit['reference'], $produit['nom'], $produit['categorie_id'],
                $produit['description'] ?: null,
                $produit['quantite'], $produit['seuil_alerte'], $produit['unite'],
                $produit['fournisseur'] ?: null, $produit['emplacement'] ?: null,
            ]);
            $new_id = (int)$pdo->lastInsertId();

            // Log création
            if ($produit['quantite'] > 0) {
                $pdo->prepare("
                    INSERT INTO mouvements
                        (produit_id, type, quantite, quantite_avant, quantite_apres, commentaire, user_nom, user_mail, user_service)
                    VALUES (?, 'entree', ?, 0, ?, 'Stock initial à la création', ?, ?, ?)
                ")->execute([
                    $new_id, $produit['quantite'], $produit['quantite'],
                    $user_full, $user_mail, $user_service,
                ]);
            }

            header('Location: produits.php?success=create');
            exit;
        }
    }
}

// ── Catégories ────────────────────────────────────────────────────
$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();

$page_title  = $is_edit ? '✏️ Modifier le produit' : '➕ Nouveau produit';
$active_page = 'produits';
require_once __DIR__ . '/includes/layout_start.php';
?>

<!-- Breadcrumb -->
<nav style="margin-bottom:16px;font-size:13px;color:var(--text2)">
    <a href="produits.php">Produits</a>
    <span style="margin:0 6px">›</span>
    <span><?php echo $is_edit ? 'Modifier : ' . htmlspecialchars($produit['nom']) : 'Nouveau produit'; ?></span>
</nav>

<!-- Erreurs -->
<?php foreach ($errors as $err): ?>
<div class="alert-box alert-danger" style="margin-bottom:12px">
    <span class="alert-icon">⚠️</span>
    <div><?php echo htmlspecialchars($err); ?></div>
</div>
<?php endforeach; ?>

<form method="post" id="productForm">
<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;align-items:start">

    <!-- Colonne principale -->
    <div style="display:flex;flex-direction:column;gap:16px">

        <!-- Identification -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">🏷️ Identification</div>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Référence <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="reference" maxlength="50" required
                               value="<?php echo htmlspecialchars($produit['reference']); ?>"
                               placeholder="Ex: USB-001, CAB-HDMI2…">
                        <span class="form-hint">Identifiant unique du produit (max 50 car.)</span>
                    </div>
                    <div class="form-group">
                        <label>Catégorie</label>
                        <select name="categorie_id">
                            <option value="">— Aucune catégorie —</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"
                                <?php echo $produit['categorie_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo $cat['icone']; ?> <?php echo htmlspecialchars($cat['nom']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label>Nom du produit <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="nom" required
                               value="<?php echo htmlspecialchars($produit['nom']); ?>"
                               placeholder="Ex: Clé USB 32 Go, Câble HDMI 2m…">
                    </div>
                    <div class="form-group full">
                        <label>Description</label>
                        <textarea name="description" placeholder="Détails, spécifications techniques…"><?php echo htmlspecialchars($produit['description']); ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Localisation -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">📍 Localisation & Fournisseur</div>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Emplacement</label>
                        <input type="text" name="emplacement"
                               value="<?php echo htmlspecialchars($produit['emplacement']); ?>"
                               placeholder="Ex: Armoire A - Étagère 2">
                        <span class="form-hint">Où est stocké ce produit ?</span>
                    </div>
                    <div class="form-group">
                        <label>Fournisseur</label>
                        <input type="text" name="fournisseur"
                               value="<?php echo htmlspecialchars($produit['fournisseur']); ?>"
                               placeholder="Ex: Amazon, Fnac Pro…">
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Colonne stock -->
    <div style="display:flex;flex-direction:column;gap:16px">

        <!-- Stock -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">📊 Gestion du stock</div>
            </div>
            <div class="card-body">
                <div style="display:flex;flex-direction:column;gap:14px">
                    <div class="form-group">
                        <label>Quantité en stock</label>
                        <input type="number" name="quantite" min="0" max="99999"
                               value="<?php echo (int)$produit['quantite']; ?>"
                               style="font-size:22px;font-weight:700;text-align:center;padding:14px">
                    </div>
                    <div class="form-group">
                        <label>Seuil d'alerte</label>
                        <input type="number" name="seuil_alerte" min="0" max="9999"
                               value="<?php echo (int)$produit['seuil_alerte']; ?>">
                        <span class="form-hint">Alerte déclenchée si stock ≤ seuil</span>
                    </div>
                    <div class="form-group">
                        <label>Unité</label>
                        <select name="unite">
                            <?php foreach (['unité(s)', 'exemplaire(s)', 'pièce(s)', 'boite(s)', 'ramette(s)', 'mètre(s)', 'rouleau(x)', 'lot(s)'] as $u): ?>
                            <option value="<?php echo $u; ?>" <?php echo $produit['unite'] === $u ? 'selected' : ''; ?>><?php echo $u; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Aperçu état stock -->
                <div style="margin-top:16px;padding:12px;background:var(--bg2);border-radius:8px;text-align:center" id="stockPreview">
                    <?php
                    $bc = stock_badge_class($produit['quantite'], $produit['seuil_alerte']);
                    $bl = stock_label($produit['quantite'], $produit['seuil_alerte']);
                    ?>
                    <div class="text-muted text-sm">État actuel</div>
                    <span class="badge <?php echo $bc; ?>" style="margin-top:4px;font-size:13px;padding:5px 14px">
                        <?php echo $bl; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="card">
            <div class="card-body" style="display:flex;flex-direction:column;gap:10px">
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px">
                    <?php echo $is_edit ? '💾 Enregistrer les modifications' : '✅ Créer le produit'; ?>
                </button>
                <a href="produits.php" class="btn btn-secondary" style="width:100%;justify-content:center">
                    Annuler
                </a>
                <?php if ($is_edit): ?>
                <hr style="border:none;border-top:1px solid var(--border);margin:4px 0">
                <a href="mouvements.php?produit=<?php echo $id; ?>" class="btn btn-ghost" style="width:100%;justify-content:center;font-size:12.5px">
                    📋 Voir l'historique de ce produit
                </a>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>
</form>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
