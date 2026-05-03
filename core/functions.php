<?php
// ============================================================
// core/functions.php — Helpers sécurité, session, XSS, audit
// ============================================================

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/config/app.php';

// ------------------------------------------------------------
// SESSION SÉCURISÉE
// ------------------------------------------------------------
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'domain'   => '',
            'secure'   => true,   // HTTPS uniquement
            'httponly' => true,   // Inaccessible en JS
            'samesite' => 'Lax',
        ]);
        session_start();
        // Regénérer l'ID pour prévenir la fixation de session
        if (empty($_SESSION['_initiated'])) {
            session_regenerate_id(true);
            $_SESSION['_initiated'] = true;
        }
    }
}

// ------------------------------------------------------------
// XSS : échapper les sorties HTML
// ------------------------------------------------------------
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// ------------------------------------------------------------
// CSRF Token
// ------------------------------------------------------------
function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    startSecureSession();
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Token CSRF invalide.');
    }
}

// ------------------------------------------------------------
// AUTHENTIFICATION
// ------------------------------------------------------------
function isLoggedIn(): bool
{
    startSecureSession();
    return !empty($_SESSION['user_id']);
}

function currentUser(): ?array
{
    if (!isLoggedIn()) return null;
    static $user = null;
    if ($user !== null) return $user;

    $pdo  = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;
    return $user;
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: /auth/login');
        exit;
    }
}

function requireRole(string ...$roles): void
{
    requireLogin();
    $user = currentUser();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        die('Accès interdit.');
    }
}

// Vérifie si l'utilisateur doit compléter le "First Step"
function checkFirstStep(): void
{
    requireLogin();
    $user = currentUser();
    if (!$user['first_step_done'] && !str_starts_with($_SERVER['REQUEST_URI'], '/first-step')) {
        header('Location: /first-step');
        exit;
    }
    if ($user['must_change_password'] && !str_starts_with($_SERVER['REQUEST_URI'], '/auth/change-password')) {
        header('Location: /auth/change-password');
        exit;
    }
}

// ------------------------------------------------------------
// AUDIT LOG
// ------------------------------------------------------------
function auditLog(string $action, ?array $context = null): void
{
    try {
        $pdo  = getPDO();
        $user = currentUser();
        $stmt = $pdo->prepare(
            'INSERT INTO audit_log (user_id, action, context, ip_address) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $user['id'] ?? null,
            $action,
            $context ? json_encode($context) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Exception $e) {
        error_log('Audit log failed: ' . $e->getMessage());
    }
}

// ------------------------------------------------------------
// SLUG : génère un identifiant URL-safe
// ------------------------------------------------------------
function makeSlug(string $text): string
{
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[àáâãäå]/u', 'a', $text);
    $text = preg_replace('/[èéêë]/u', 'e', $text);
    $text = preg_replace('/[ìíîï]/u', 'i', $text);
    $text = preg_replace('/[òóôõö]/u', 'o', $text);
    $text = preg_replace('/[ùúûü]/u', 'u', $text);
    $text = preg_replace('/[ç]/u', 'c', $text);
    $text = preg_replace('/[^a-z0-9\-]/u', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    return trim($text, '-');
}
