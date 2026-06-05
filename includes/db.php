<?php
require_once dirname(__DIR__) . '/config.php';

try {
	$dsn = sprintf(
		'mysql:host=%s;port=%s;dbname=%s;charset=%s',
		DB_HOST,
		DB_PORT,
		DB_NAME,
		DB_CHARSET
	);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die('<div style="font-family:sans-serif;padding:40px;color:#dc2626;">
        <h2>⚠️ Erreur de connexion à la base de données</h2>
        <p>Vérifiez la configuration dans <code>config.php</code></p>
        <pre>' . htmlspecialchars($e->getMessage()) . '</pre>
    </div>');
}
