<?php
// ============================================================
// public/auth/logout/index.php
// ============================================================

define('ROOT_PATH', dirname(__DIR__, 3));
require_once ROOT_PATH . '/config/app.php';
require_once ROOT_PATH . '/core/functions.php';

startSecureSession();

if (isLoggedIn()) {
    auditLog('logout');
}

// Détruire proprement la session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
session_destroy();

header('Location: /auth/login');
exit;
