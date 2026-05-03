<?php
// ============================================================
// templates/page.php — Template d'affichage des pages dynamiques
// $pageContent doit être défini avant l'include
// ============================================================

if (!isset($pageContent)) {
    die('Template mal appelé.');
}

$title   = e($pageContent['title']);
$meta    = e($pageContent['meta_desc'] ?? APP_NAME);
$type    = $pageContent['content_type'];
$rawHtml = $pageContent['content_raw']  ?? '';
$jsonStr = $pageContent['content_json'] ?? '';

// Pour le contenu raw, on autorise le HTML mais on filtre les scripts
// (l'admin est de confiance, mais on assainit par prudence)
$allowedTags = '<p><h1><h2><h3><h4><h5><h6><ul><ol><li><a><strong><em><img><div><span><section><article><blockquote><br><hr><table><thead><tbody><tr><th><td><figure><figcaption><time>';
$safeHtml = strip_tags($rawHtml, $allowedTags);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= $meta ?>">
  <title><?= $title ?> — The Lapaillerie Family</title>
  <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>
<?php include ROOT_PATH . '/templates/nav.php'; ?>

<main class="page-main">
  <header class="page-hero">
    <h1><?= $title ?></h1>
    <?php if ($meta): ?>
      <p class="page-subtitle"><?= $meta ?></p>
    <?php endif; ?>
  </header>

  <div class="page-content container">
    <?php if ($type === 'raw_html'): ?>
      <?= $safeHtml ?>
    <?php elseif ($type === 'structured' && $jsonStr): ?>
      <?php
        $sections = json_decode($jsonStr, true)['sections'] ?? [];
        foreach ($sections as $section):
      ?>
        <section class="content-section content-section--<?= e($section['type'] ?? 'default') ?>">
          <?php if (!empty($section['title'])): ?>
            <h2><?= e($section['title']) ?></h2>
          <?php endif; ?>
          <?php if (!empty($section['body'])): ?>
            <div class="section-body"><?= nl2br(e($section['body'])) ?></div>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
    <?php else: ?>
      <p>Aucun contenu pour cette page.</p>
    <?php endif; ?>
  </div>
</main>

<?php include ROOT_PATH . '/templates/footer.php'; ?>
</body>
</html>
