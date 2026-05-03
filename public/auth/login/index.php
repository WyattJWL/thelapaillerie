<?php
// ============================================================
// public/auth/login/index.php — Connexion
// ============================================================

define('ROOT_PATH', dirname(__DIR__, 3));
require_once ROOT_PATH . '/config/app.php';
require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/core/functions.php';

startSecureSession();

if (isLoggedIn()) {
    header('Location: /');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $login    = trim($_POST['login']    ?? ''); // username ou email
    $password = $_POST['password']             ?? '';

    if (empty($login) || empty($password)) {
        $errors[] = 'Identifiant et mot de passe requis.';
    } else {
        $pdo  = getPDO();
        $stmt = $pdo->prepare(
            'SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1'
        );
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            // Message volontairement vague (sécurité)
            $errors[] = 'Identifiants incorrects.';
            auditLog('login_failed', ['login' => $login]);
        } elseif (!$user['email_verified']) {
            $errors[] = 'Veuillez confirmer votre adresse email avant de vous connecter.';
        } else {
            // Connexion réussie
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];

            // Mise à jour last_login
            $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')
                ->execute([$user['id']]);

            auditLog('login', ['username' => $user['username']]);

            // Redirections prioritaires
            if ($user['must_change_password']) {
                header('Location: /auth/change-password');
                exit;
            }
            if (!$user['first_step_done']) {
                header('Location: /first-step');
                exit;
            }
            header('Location: /');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion — The Lapaillerie Family</title>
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
      <p>Connexion</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
          <p><?= e($err) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/auth/login" novalidate>
      <?= csrfField() ?>
      <div class="form-group">
        <label for="login">Nom d'utilisateur ou email</label>
        <input type="text" id="login" name="login"
               value="<?= e($_POST['login'] ?? '') ?>"
               autocomplete="username" required autofocus>
      </div>
      <div class="form-group">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password"
               autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn btn-primary btn-full">Se connecter</button>
    </form>

    <p class="auth-footer">
      Pas encore de compte ? <a href="/auth/register">S'inscrire</a>
    </p>
  </div>
</main>
</body>
</html>
