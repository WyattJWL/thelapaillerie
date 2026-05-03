<?php
// ============================================================
// config/app.php — Constantes globales de l'application
// ============================================================

define('APP_NAME',   'The Lapaillerie Family');
define('APP_DOMAIN', 'http://tlb.jwlmarketing.fr/');
define('APP_ENV',    'production'); // 'development' pour le debug

// Chemins
define('ROOT_PATH',      dirname(__DIR__));
define('PAGES_PATH',     ROOT_PATH . '/public/pages');
define('TEMPLATES_PATH', ROOT_PATH . '/templates');

// Email
define('MAIL_FROM',      'inscription@tlb.jwlmarketing.fr/');
define('MAIL_FROM_NAME', 'The Lapaillerie Family');
define('MAIL_ADMIN',     'admin@tlb.jwlmarketing.fr/');

// Sécurité session
define('SESSION_LIFETIME', 3600); // 1 heure

// Bcrypt cost (12 = bon équilibre sécurité/performance)
define('BCRYPT_COST', 12);
