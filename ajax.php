<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) session_start();

// Guard SSO
if (!isset($_SESSION['attributes'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Non authentifié']);
    exit;
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$user_nom     = trim(($_SESSION['prenom_sso'] ?? '') . ' ' . ($_SESSION['nom_sso'] ?? ''));
$user_mail    = $_SESSION['mail_sso']    ?? '';
$user_service = $_SESSION['service_sso'] ?? '';

$input  = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // ── Mouvement de stock rapide ─────────────────────────────────
    case 'mouvement':
        $produit_id = intval_safe($input['produit_id'] ?? 0);
        $type       = in_array($input['type'] ?? '', ['entree','sortie','ajustement'])
                        ? $input['type']
                        : '';
        $qty        = intval_safe($input['qty'] ?? 0);
        $comment    = trim($input['comment'] ?? '');

        if (!$produit_id || !$type || $qty <= 0) {
            echo json_encode(['success' => false, 'error' => 'Paramètres invalides']);
            exit;
        }

        // Récupération du produit
        $stmt = $pdo->prepare("SELECT id, nom, quantite, seuil_alerte FROM produits WHERE id = ? AND actif = 1");
        $stmt->execute([$produit_id]);
        $produit = $stmt->fetch();

        if (!$produit) {
            echo json_encode(['success' => false, 'error' => 'Produit introuvable']);
            exit;
        }

        $qty_avant = (int)$produit['quantite'];

        // Calcul nouvelle quantité
        $qty_apres = match($type) {
            'entree'     => $qty_avant + $qty,
            'sortie'     => max(0, $qty_avant - $qty),
            'ajustement' => $qty,
            default      => $qty_avant,
        };
        $qty_reel = abs($qty_apres - $qty_avant);
        if ($type === 'ajustement') $qty_reel = $qty;

        // Mise à jour produit
        $pdo->prepare("UPDATE produits SET quantite = ? WHERE id = ?")
            ->execute([$qty_apres, $produit_id]);

        // Log mouvement
        $pdo->prepare("
            INSERT INTO mouvements
                (produit_id, type, quantite, quantite_avant, quantite_apres, commentaire, user_nom, user_mail, user_service)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $produit_id, $type,
            ($type === 'ajustement') ? $qty : $qty,
            $qty_avant, $qty_apres,
            $comment ?: null,
            $user_nom, $user_mail, $user_service,
        ]);

        $badge_class = stock_badge_class($qty_apres, (int)$produit['seuil_alerte']);
        $badge_label = stock_label($qty_apres, (int)$produit['seuil_alerte']);

        echo json_encode([
            'success'     => true,
            'new_qty'     => $qty_apres,
            'badge_class' => $badge_class,
            'badge_label' => $badge_label,
            'message'     => 'Mouvement enregistré (' . mouvement_label($type) . ' : ' . $qty . ')',
        ]);
        break;

    // ── Suppression produit ────────────────────────────────────────
    case 'delete_produit':
        $id = intval_safe($input['id'] ?? 0);
        if (!$id) { echo json_encode(['success' => false, 'error' => 'ID manquant']); exit; }
        $pdo->prepare("UPDATE produits SET actif = 0 WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Produit archivé']);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Action inconnue']);
}
