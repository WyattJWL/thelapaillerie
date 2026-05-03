<?php
// ============================================================
// config/database.php — Connexion PDO sécurisée
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'lapaillerie_db');
define('DB_USER', 'lapaillerie_user');
define('DB_PASS', 'VOTRE_MOT_DE_PASSE_ICI');
define('DB_CHARSET', 'utf8mb4');

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST, DB_NAME, DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Ne pas exposer les détails en production
        error_log('DB Connection failed: ' . $e->getMessage());
        http_response_code(503);
        die('Service temporairement indisponible.');
    }

    return $pdo;
}
