<?php
// ============================================================
// public/first-step/index.php — Onboarding obligatoire
// Rempli UNE SEULE FOIS à la première connexion
// ============================================================

define('ROOT_PATH', dirname(__DIR__, 2));
require_once ROOT_PATH . '/config/app.php';
require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/core/functions.php';

startSecureSession();
requireLogin();

$user = currentUser();

// Si déjà complété, on redirige
if ($user['first_step_done']) {
    header('Location: /');
    exit;
}

// Bloquer l'accès si le mot de passe doit être changé en premier
if ($user['must_change_password']) {
    header('Location: /auth/change-password');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $firstName  = trim($_POST['first_name']        ?? '');
    $lastName   = trim($_POST['last_name']         ?? '');
    $age        = (int)($_POST['age']              ?? 0);
    $newsletter = isset($_POST['newsletter']) && $_POST['newsletter'] === '1' ? 1 : 0;
    $cguAccept  = isset($_POST['cgu_accepted'])    && $_POST['cgu_accepted'] === '1';

    if (empty($firstName))      $errors[] = 'Le prénom est obligatoire.';
    if (empty($lastName))       $errors[] = 'Le nom est obligatoire.';
    if ($age < 1 || $age > 120) $errors[] = 'Veuillez entrer un âge valide.';
    if (!$cguAccept)            $errors[] = 'Vous devez accepter les CGU/RGPD pour continuer.';

    if (empty($errors)) {
        $pdo = getPDO();
        $stmt = $pdo->prepare(
            'UPDATE users SET
                first_name        = ?,
                last_name         = ?,
                age               = ?,
                newsletter_consent = ?,
                cgu_accepted      = 1,
                cgu_accepted_at   = NOW(),
                rgpd_consent      = 1,
                rgpd_consent_at   = NOW(),
                first_step_done   = 1
             WHERE id = ?'
        );
        $stmt->execute([$firstName, $lastName, $age, $newsletter, $user['id']]);

        auditLog('first_step_completed', [
            'newsletter' => $newsletter,
            'cgu'        => true,
        ]);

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
  <title>Première connexion — The Lapaillerie Family</title>
  <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body class="auth-page">
<main class="auth-container auth-container--wide">
  <div class="auth-card">
    <div class="auth-header">
      <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
        <circle cx="9" cy="7" r="4"/>
        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
      </svg>
      <h1>Bienvenue !</h1>
      <p>Quelques informations pour finaliser votre profil</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $err): echo '<p>' . e($err) . '</p>'; endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/first-step" novalidate>
      <?= csrfField() ?>

      <div class="form-row">
        <div class="form-group">
          <label for="first_name">Prénom <span class="required">*</span></label>
          <input type="text" id="first_name" name="first_name"
                 value="<?= e($_POST['first_name'] ?? '') ?>"
                 autocomplete="given-name" required>
        </div>
        <div class="form-group">
          <label for="last_name">Nom <span class="required">*</span></label>
          <input type="text" id="last_name" name="last_name"
                 value="<?= e($_POST['last_name'] ?? '') ?>"
                 autocomplete="family-name" required>
        </div>
      </div>

      <div class="form-group form-group--half">
        <label for="age">Âge <span class="required">*</span></label>
        <input type="number" id="age" name="age" min="1" max="120"
               value="<?= e($_POST['age'] ?? '') ?>" required>
      </div>

      <!-- Newsletter -->
      <fieldset class="form-fieldset">
        <legend>Recevoir la newsletter familiale ?</legend>
        <div class="radio-group">
          <label class="radio-label">
            <input type="radio" name="newsletter" value="1"
                   <?= (($_POST['newsletter'] ?? '') === '1') ? 'checked' : '' ?>>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07"/>
              <path d="M2 8.72V5.5a2 2 0 0 1 2-2h3.5"/>
            </svg>
            Oui, je souhaite recevoir la newsletter
          </label>
          <label class="radio-label">
            <input type="radio" name="newsletter" value="0"
                   <?= (($_POST['newsletter'] ?? '0') === '0') ? 'checked' : '' ?>>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
            Non, merci
          </label>
        </div>
      </fieldset>

      <!-- CGU / RGPD -->
      <div class="form-group form-group--checkbox">
        <label class="checkbox-label">
          <input type="checkbox" name="cgu_accepted" value="1"
                 <?= isset($_POST['cgu_accepted']) ? 'checked' : '' ?> required>
          <span>
            J'accepte les
            <a href="/cgu" target="_blank" rel="noopener">Conditions Générales d'Utilisation</a>
            et la
            <a href="/rgpd" target="_blank" rel="noopener">Politique de confidentialité (RGPD)</a>.
            <span class="required">*</span>
          </span>
        </label>
      </div>

      <div class="rgpd-notice">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/>
          <line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <p>Vos données sont utilisées uniquement dans le cadre familial de ce site. Vous pouvez demander leur suppression à tout moment en contactant l'administrateur.</p>
      </div>

      <button type="submit" class="btn btn-primary btn-full">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polyline points="20 6 9 17 4 12"/>
        </svg>
        Finaliser mon profil
      </button>
    </form>
  </div>
</main>
</body>
</html>
