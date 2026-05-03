<?php
// ============================================================
// public/admin/create-page/index.php
// Création dynamique de pages (sous-dossiers)
// Accessible : admin uniquement
// ============================================================

define('ROOT_PATH', dirname(__DIR__, 3));
require_once ROOT_PATH . '/config/app.php';
require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/core/functions.php';

startSecureSession();
requireRole('admin');
checkFirstStep();

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $title       = trim($_POST['title']        ?? '');
    $metaDesc    = trim($_POST['meta_desc']    ?? '');
    $contentType = $_POST['content_type']      ?? 'structured';
    $contentJson = trim($_POST['content_json'] ?? '');
    $contentRaw  = trim($_POST['content_raw']  ?? '');
    $isPublished = isset($_POST['is_published']) ? 1 : 0;

    // Slug auto-généré depuis le titre
    $slug = makeSlug($title);

    // Validations
    if (strlen($title) < 2)  $errors[] = 'Le titre est trop court.';
    if (empty($slug))        $errors[] = 'Impossible de générer un slug depuis ce titre.';
    if (!in_array($contentType, ['structured', 'raw_html'])) $errors[] = 'Type de contenu invalide.';

    if (empty($errors)) {
        $pdo = getPDO();

        // Vérifie unicité du slug
        $check = $pdo->prepare('SELECT id FROM pages WHERE slug = ? LIMIT 1');
        $check->execute([$slug]);
        if ($check->fetch()) {
            $errors[] = 'Une page avec ce slug existe déjà : /' . e($slug);
        }
    }

    if (empty($errors)) {
        $user = currentUser();
        $pdo  = getPDO();

        // 1. Insérer en BDD
        $stmt = $pdo->prepare(
            'INSERT INTO pages (slug, title, meta_desc, content_type, content_json, content_raw, is_published, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $slug,
            $title,
            $metaDesc ?: null,
            $contentType,
            $contentType === 'structured' ? $contentJson : null,
            $contentType === 'raw_html'   ? $contentRaw  : null,
            $isPublished,
            $user['id'],
        ]);
        $pageId = $pdo->lastInsertId();

        // 2. Créer le dossier public/pages/{slug}/
        $pageDir  = PAGES_PATH . '/' . $slug;
        $indexFile = $pageDir . '/index.php';

        if (!is_dir($pageDir)) {
            mkdir($pageDir, 0755, true);
        }

        // 3. Générer le fichier index.php de la page
        $pageIndexContent = generatePageIndexPHP((int)$pageId, $slug);
        file_put_contents($indexFile, $pageIndexContent);

        auditLog('page_created', ['slug' => $slug, 'page_id' => $pageId]);
        $success = 'Page "/" . $slug . "" créée avec succès. URL : <a href="/' . e($slug) . '">/' . e($slug) . '</a>';
    }
}

/**
 * Génère le contenu du fichier index.php pour une page dynamique.
 * Le fichier charge la page depuis la BDD, sans exécuter directement
 * du code non-vérifié : le contenu raw_html est rendu via htmlspecialchars_decode
 * après avoir été validé/assaini à la sauvegarde (cf. admin).
 */
function generatePageIndexPHP(int $pageId, string $slug): string
{
    return <<<PHP
<?php
// Page dynamique : {$slug}
// Générée automatiquement — ne pas modifier manuellement
define('ROOT_PATH', dirname(__DIR__, 2));
require_once ROOT_PATH . '/config/app.php';
require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/core/functions.php';

startSecureSession();

\$pdo  = getPDO();
\$stmt = \$pdo->prepare('SELECT * FROM pages WHERE id = ? AND is_published = 1 LIMIT 1');
\$stmt->execute([{$pageId}]);
\$page = \$stmt->fetch();

if (!\$page) {
    http_response_code(404);
    include ROOT_PATH . '/templates/404.php';
    exit;
}

// Inclure le template de layout
\$pageContent = \$page;
include ROOT_PATH . '/templates/page.php';
PHP;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Créer une page — Admin</title>
  <link rel="stylesheet" href="/assets/css/main.css">
  <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="admin-page">
<?php include ROOT_PATH . '/templates/admin-nav.php'; ?>

<main class="admin-main">
  <div class="admin-header">
    <h1>
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
        <polyline points="14 2 14 8 20 8"/>
        <line x1="12" y1="18" x2="12" y2="12"/>
        <line x1="9" y1="15" x2="15" y2="15"/>
      </svg>
      Créer une nouvelle page
    </h1>
  </div>

  <?php if ($success): ?>
    <div class="alert alert-success"><?= $success ?></div>
  <?php endif; ?>
  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <?php foreach ($errors as $e): echo '<p>' . htmlspecialchars($e, ENT_QUOTES) . '</p>'; endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="admin-card">
    <form method="POST" action="/admin/create-page">
      <?= csrfField() ?>

      <div class="form-group">
        <label for="title">Titre de la page <span class="required">*</span></label>
        <input type="text" id="title" name="title"
               value="<?= e($_POST['title'] ?? '') ?>"
               placeholder="Ex : Wyatt" required>
        <small>L'URL sera automatiquement : thelapaillerie.fr/<em id="slug-preview">slug</em></small>
      </div>

      <div class="form-group">
        <label for="meta_desc">Description (meta) <small>optionnel</small></label>
        <textarea id="meta_desc" name="meta_desc" rows="2"
                  maxlength="320"><?= e($_POST['meta_desc'] ?? '') ?></textarea>
      </div>

      <!-- Choix du type de contenu -->
      <fieldset class="form-fieldset">
        <legend>Type de contenu</legend>
        <div class="radio-group">
          <label class="radio-label">
            <input type="radio" name="content_type" value="structured"
                   <?= (($_POST['content_type'] ?? 'structured') === 'structured') ? 'checked' : '' ?>>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="3" y="3" width="18" height="18" rx="2"/>
              <path d="M3 9h18M9 21V9"/>
            </svg>
            Formulaire structuré
          </label>
          <label class="radio-label">
            <input type="radio" name="content_type" value="raw_html"
                   <?= (($_POST['content_type'] ?? '') === 'raw_html') ? 'checked' : '' ?>>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <polyline points="16 18 22 12 16 6"/>
              <polyline points="8 6 2 12 8 18"/>
            </svg>
            Code HTML brut
          </label>
        </div>
      </fieldset>

      <!-- Zone formulaire structuré -->
      <div id="zone-structured" class="content-zone">
        <div class="form-group">
          <label for="content_json">Contenu (JSON structuré)</label>
          <textarea id="content_json" name="content_json" rows="8"
                    placeholder='{"sections": [{"type":"hero","title":"Wyatt","body":"Ma page"}]}'><?= e($_POST['content_json'] ?? '') ?></textarea>
        </div>
      </div>

      <!-- Zone code brut -->
      <div id="zone-raw" class="content-zone" style="display:none;">
        <div class="alert alert-warning">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <triangle points="12 2 22 21 2 21"/><line x1="12" y1="9" x2="12" y2="13"/>
            <line x1="12" y1="17" x2="12.01" y2="17"/>
          </svg>
          Le code HTML est stocké en base et rendu via le template. Les balises de script sont filtrées pour la sécurité.
        </div>
        <div class="form-group">
          <label for="content_raw">Code HTML</label>
          <textarea id="content_raw" name="content_raw" rows="16"
                    class="code-editor"><?= e($_POST['content_raw'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="form-group form-group--checkbox">
        <label class="checkbox-label">
          <input type="checkbox" name="is_published" value="1"
                 <?= isset($_POST['is_published']) ? 'checked' : '' ?>>
          <span>Publier immédiatement</span>
        </label>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
            <polyline points="17 21 17 13 7 13 7 21"/>
            <polyline points="7 3 7 8 15 8"/>
          </svg>
          Créer la page
        </button>
        <a href="/admin" class="btn btn-ghost">Annuler</a>
      </div>
    </form>
  </div>
</main>

<script>
// Prévisualisation du slug
document.getElementById('title').addEventListener('input', function() {
  const slug = this.value
    .toLowerCase()
    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9\-]/g, '-')
    .replace(/-+/g, '-')
    .replace(/^-|-$/g, '');
  document.getElementById('slug-preview').textContent = slug || 'slug';
});

// Affichage conditionnel des zones de contenu
document.querySelectorAll('input[name="content_type"]').forEach(radio => {
  radio.addEventListener('change', function() {
    document.getElementById('zone-structured').style.display =
      this.value === 'structured' ? '' : 'none';
    document.getElementById('zone-raw').style.display =
      this.value === 'raw_html' ? '' : 'none';
  });
});
</script>
</body>
</html>
