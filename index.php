<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ============================================================
// public/auth/register/index.php — Inscription
// ============================================================

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/functions.php';
require_once __DIR__ . '/core/mailer.php';
startSecureSession();

// Déjà connecté → redirection
if (isLoggedIn()) {
    header('Location: /');
    exit;
}

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $confirm  = $_POST['confirm']       ?? '';

    // --- Validation ---
    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Le nom d\'utilisateur doit contenir entre 3 et 50 caractères.';
    }
    if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $username)) {
        $errors[] = 'Le nom d\'utilisateur ne peut contenir que des lettres, chiffres, _ et -.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse email invalide.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }

    if (empty($errors)) {
        $pdo = getPDO();

        // Vérifie unicité username/email
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Ce nom d\'utilisateur ou cet email est déjà utilisé.';
        }
    }

    if (empty($errors)) {
        $pdo          = getPDO();
        $hash         = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $emailToken   = bin2hex(random_bytes(32));

        $stmt = $pdo->prepare(
            'INSERT INTO users (username, email, password_hash, role, email_token)
             VALUES (?, ?, ?, \'user\', ?)'
        );
        $stmt->execute([$username, $email, $hash, $emailToken]);

        auditLog('register', ['username' => $username]);

        // Envoi email de bienvenue
        Mailer::sendWelcome($email, $username, $emailToken);

        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inscription — The Lapaillerie Family</title>
  <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body class="auth-page">
<main class="auth-container">
  <div class="auth-card">
    <div class="auth-header">
      <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
        <polyline points="9,22 9,12 15,12 15,22"/>
      </svg>
      <h1>The Lapaillerie</h1>
      <p>Créer un compte</p>
    </div>

    <?php if ($success): ?>
      <div class="alert alert-success">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polyline points="20 6 9 17 4 12"/>
        </svg>
        Inscription réussie ! Vérifiez vos emails pour activer votre compte.
      </div>
    <?php else: ?>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <?php foreach ($errors as $err): ?>
            <p><?= e($err) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="/auth/register" novalidate>
        <?= csrfField() ?>
        <div class="form-group">
          <label for="username">Nom d'utilisateur</label>
          <input type="text" id="username" name="username"
                 value="<?= e($_POST['username'] ?? '') ?>"
                 autocomplete="username" required>
        </div>
        <div class="form-group">
          <label for="email">Adresse email</label>
          <input type="email" id="email" name="email"
                 value="<?= e($_POST['email'] ?? '') ?>"
                 autocomplete="email" required>
        </div>
        <div class="form-group">
          <label for="password">Mot de passe <small>(8 caractères minimum)</small></label>
          <input type="password" id="password" name="password"
                 autocomplete="new-password" required>
        </div>
        <div class="form-group">
          <label for="confirm">Confirmer le mot de passe</label>
          <input type="password" id="confirm" name="confirm"
                 autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-full">Créer mon compte</button>
      </form>

      <p class="auth-footer">
        Déjà inscrit ? <a href="/auth/login">Se connecter</a>
      </p>

    <?php endif; ?>
  </div>
</main>
</body>
</html>
