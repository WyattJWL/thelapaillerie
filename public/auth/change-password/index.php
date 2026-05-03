<?php
// ============================================================
// public/auth/change-password/index.php
// Obligatoire pour l'admin à la première connexion
// ============================================================

define('ROOT_PATH', dirname(__DIR__, 3));
require_once ROOT_PATH . '/config/app.php';
require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/core/functions.php';

startSecureSession();
requireLogin();

$user   = currentUser();
$errors = [];
$done   = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $current  = $_POST['current_password'] ?? '';
    $newPass  = $_POST['new_password']     ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, $user['password_hash'])) {
        $errors[] = 'Mot de passe actuel incorrect.';
    }
    if (strlen($newPass) < 10) {
        $errors[] = 'Le nouveau mot de passe doit contenir au moins 10 caractères.';
    }
    if ($newPass !== $confirm) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }
    if ($newPass === 'admin123') {
        $errors[] = 'Vous ne pouvez pas réutiliser le mot de passe par défaut.';
    }

    if (empty($errors)) {
        $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $pdo  = getPDO();
        $pdo->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?')
            ->execute([$hash, $user['id']]);

        auditLog('password_changed');
        $done = true;

        // Rediriger vers first-step si non complété
        if (!$user['first_step_done']) {
            header('Location: /first-step');
            exit;
        }
        header('Location: /');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Changement de mot de passe obligatoire</title>
  <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body class="auth-page">
<main class="auth-container">
  <div class="auth-card">
    <div class="auth-header" style="border-top: 3px solid #e67e22;">
      <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#e67e22" stroke-width="1.5">
        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
      </svg>
      <h1>Sécurité du compte</h1>
      <p>Vous devez définir un nouveau mot de passe avant de continuer.</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $err): echo '<p>' . e($err) . '</p>'; endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/auth/change-password">
      <?= csrfField() ?>
      <div class="form-group">
        <label for="current_password">Mot de passe actuel</label>
        <input type="password" id="current_password" name="current_password" required>
      </div>
      <div class="form-group">
        <label for="new_password">Nouveau mot de passe <small>(10 caractères min.)</small></label>
        <input type="password" id="new_password" name="new_password" required>
      </div>
      <div class="form-group">
        <label for="confirm_password">Confirmer le nouveau mot de passe</label>
        <input type="password" id="confirm_password" name="confirm_password" required>
      </div>
      <button type="submit" class="btn btn-primary btn-full">Mettre à jour</button>
    </form>
  </div>
</main>
</body>
</html>
