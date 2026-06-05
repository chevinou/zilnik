<?php
/**
 * Retourne la classe CSS de badge selon le niveau de stock
 */
function stock_badge_class(int $quantite, int $seuil): string {
    if ($quantite <= 0)         return 'badge-rupture';
    if ($quantite <= $seuil)    return 'badge-alerte';
    if ($quantite <= $seuil * 2) return 'badge-warning';
    return 'badge-ok';
}

function stock_label(int $quantite, int $seuil): string {
    if ($quantite <= 0)         return 'Rupture';
    if ($quantite <= $seuil)    return 'Critique';
    if ($quantite <= $seuil * 2) return 'Faible';
    return 'OK';
}

/**
 * Formate une date en français
 */
function date_fr(string $date): string {
    $ts = strtotime($date);
    return $ts ? date('d/m/Y à H:i', $ts) : '–';
}

function date_fr_short(string $date): string {
    $ts = strtotime($date);
    return $ts ? date('d/m/Y', $ts) : '–';
}

/**
 * Icône pour le type de mouvement
 */
function mouvement_icon(string $type): string {
    return match($type) {
        'entree'     => '⬆️',
        'sortie'     => '⬇️',
        'ajustement' => '🔄',
        default      => '•',
    };
}

function mouvement_label(string $type): string {
    return match($type) {
        'entree'     => 'Entrée',
        'sortie'     => 'Sortie',
        'ajustement' => 'Ajustement',
        default      => $type,
    };
}

function mouvement_class(string $type): string {
    return match($type) {
        'entree'     => 'mov-in',
        'sortie'     => 'mov-out',
        'ajustement' => 'mov-adj',
        default      => '',
    };
}

/**
 * Nombre total de produits en alerte
 */
function count_alertes(PDO $pdo): int {
    $stmt = $pdo->query("SELECT COUNT(*) FROM produits WHERE actif=1 AND quantite <= seuil_alerte");
    return (int)$stmt->fetchColumn();
}

/**
 * Sécurise une valeur entière pour les formulaires
 */
function intval_safe(mixed $val, int $default = 0): int {
    return is_numeric($val) ? (int)$val : $default;
}
