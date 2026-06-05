#!/usr/bin/env php
<?php
/**
 * bin/create-user.php — Crée un compte local (AUTH_METHOD = 'local')
 *
 * Usage :
 *   php bin/create-user.php --mail=prenom.nom@exemple.fr \
 *                           --prenom=Prénom --nom=Nom \
 *                           --service="Direction SI" \
 *                           --password=MonMotDePasse
 *
 * Le compte est créé dans local_users ET autorisé dans users.
 */

if (PHP_SAPI !== 'cli') {
    die("Ce script doit être exécuté en ligne de commande.\n");
}

// Parsing des arguments
$opts = getopt('', ['mail:', 'prenom:', 'nom:', 'service:', 'password:']);

foreach (['mail', 'prenom', 'nom', 'password'] as $required) {
    if (empty($opts[$required])) {
        fwrite(STDERR, "Argument manquant : --{$required}\n");
        fwrite(STDERR, "Usage : php bin/create-user.php --mail=... --prenom=... --nom=... --password=...\n");
        exit(1);
    }
}

$mail     = $opts['mail'];
$prenom   = $opts['prenom'];
$nom      = $opts['nom'];
$service  = $opts['service'] ?? '';
$password = $opts['password'];

if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Adresse e-mail invalide : {$mail}\n");
    exit(1);
}

if (strlen($password) < 8) {
    fwrite(STDERR, "Le mot de passe doit contenir au moins 8 caractères.\n");
    exit(1);
}

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/db.php';

$hash = password_hash($password, PASSWORD_BCRYPT);

try {
    // Upsert dans local_users
    $stmt = $pdo->prepare("
        INSERT INTO local_users (mail, nom, prenom, service, password_hash)
        VALUES (:mail, :nom, :prenom, :service, :hash)
        ON DUPLICATE KEY UPDATE
            nom           = VALUES(nom),
            prenom        = VALUES(prenom),
            service       = VALUES(service),
            password_hash = VALUES(password_hash),
            actif         = 1,
            updated_at    = current_timestamp()
    ");
    $stmt->execute([
        ':mail'    => $mail,
        ':nom'     => $nom,
        ':prenom'  => $prenom,
        ':service' => $service,
        ':hash'    => $hash,
    ]);

    // Upsert dans users + autorisation
    $stmt2 = $pdo->prepare("
        INSERT INTO users (mail, nom, prenom, service, autorise)
        VALUES (:mail, :nom, :prenom, :service, 1)
        ON DUPLICATE KEY UPDATE
            nom      = VALUES(nom),
            prenom   = VALUES(prenom),
            service  = VALUES(service),
            autorise = 1
    ");
    $stmt2->execute([
        ':mail'    => $mail,
        ':nom'     => $nom,
        ':prenom'  => $prenom,
        ':service' => $service,
    ]);

    echo "✅ Compte créé et autorisé : {$prenom} {$nom} <{$mail}>\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Erreur base de données : " . $e->getMessage() . "\n");
    exit(1);
}
