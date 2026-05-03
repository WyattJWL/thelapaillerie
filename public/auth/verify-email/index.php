<?php
// ============================================================
// public/auth/verify-email/index.php
// Vérifie le token envoyé par email et active le compte
// ============================================================

define('ROOT_PATH', dirname(__DIR__, 3));
require_once ROOT_PATH . '/config/app.php';
require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/core/functions.php';

startSecureSession();

$token = $_GET['token'] ?? '';
$error = '';
$done  = false;

if (empty($token)) {
    $error = 'Token manquant ou invalide.';
} else {
    $pdo  = getPDO();
    $stmt = $pdo->prepare('SELECT id, email_verified FROM users WHERE email_token = ? LIMIT 1');
    $stmt->execute([hash('sha256', $token)]); // Le token stocké est haché
    // Note : à l'inscription, stocker hash('sha256', $emailToken) en BDD
    $user = $stmt->fetch();

    // Fallback : token brut (pour simplicité, si non haché à l'inscription)
    if (!$user) {
        $stmt->execute([$token]);
        $user = $stmt->fetch();
    }

    if (!$user) {
        $error = 'Ce lien de confirmation est invalide ou a déjà été utilisé.';
    } elseif ($user['email_verified']) {
        $done = true; // Déjà vérifié
    } else {
        $pdo->prepare('UPDATE users SET email_verified = 1, email_token = NULL WHERE id = ?')
            ->execute([$user['id']]);
        auditLog('email_verified');
        $done = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Confirmation email — The Lapaillerie</title>
  <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body class="auth-page">
<main class="auth-container">
  <div class="auth-card" style="text-align:center;">
    <?php if ($done): ?>
      <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="1.5" style="margin:0 auto 16px;">
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
        <polyline points="22 4 12 14.01 9 11.01"/>
      </svg>
      <h1>Email confirmé !</h1>
      <p>Votre adresse email a été vérifiée avec succès.<br>Vous pouvez maintenant vous connecter.</p>
      <a href="/auth/login" class="btn btn-primary" style="margin-top:24px;">Se connecter</a>
    <?php else: ?>
      <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#e74c3c" stroke-width="1.5" style="margin:0 auto 16px;">
        <circle cx="12" cy="12" r="10"/>
        <line x1="15" y1="9" x2="9" y2="15"/>
        <line x1="9" y1="9" x2="15" y2="15"/>
      </svg>
      <h1>Lien invalide</h1>
      <p><?= e($error) ?></p>
      <a href="/auth/login" class="btn btn-ghost" style="margin-top:24px;">Retour à la connexion</a>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
