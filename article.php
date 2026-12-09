<?php
require __DIR__ . '/inc/bootstrap.php';

$id = int_param('id');
$article = false;
if ($id > 0) {
    $stmt = db()->prepare(ARTICLE_SELECT . ' WHERE a.id = ?');
    $stmt->execute([$id]);
    $article = $stmt->fetch();
}
if (!$article) {
    not_found('Статья не найдена.');
}

// Текст делится на две колонки, как в макете: по разделам (## ) или по абзацам.
$blocks = preg_split('/\R(?=##\s)/u', trim($article['content']));
if (count($blocks) < 2) {
    $blocks = preg_split('/\R\s*\R/u', trim($article['content']));
}
$total = 0;
foreach ($blocks as $b) {
    $total += mb_strlen($b);
}
$left = [];
$right = [];
$acc = 0;
foreach ($blocks as $i => $b) {
    if ($i === 0 || ($right === [] && $acc < $total / 2 && $i < count($blocks) - 1)) {
        $left[] = $b;
        $acc += mb_strlen($b);
    } else {
        $right[] = $b;
    }
}

$me = current_user();
$isOwner = $me && (int) $me['id'] === (int) $article['user_id'];

$pageTitle = $article['title'];
$activeNav = 'feed';
require __DIR__ . '/inc/header.php';
?>

<main class="page">
  <article class="wrap full-article">
    <a class="back-link" href="index.php"><img class="icon" src="img/arrow-left.svg" width="14" height="14" alt="">Соңғы мақалаларға оралу</a>

    <h1 class="article-title"><?= e($article['title']) ?></h1>
    <div class="article-meta">
      <p class="byline">
        <span class="white" style="font-weight:600"><?= e($article['author']) ?></span>
        <a class="accent" href="index.php?category=<?= e(rawurlencode($article['category_slug'])) ?>"><?= e($article['category']) ?></a>
        <span class="muted"><time datetime="<?= e(substr($article['created_at'], 0, 10)) ?>"><?= e(kz_date($article['created_at'])) ?></time></span>
      </p>
      <p class="muted"><?= reading_time($article['content']) ?> минут оқу<?php if ($isOwner): ?> · <a class="accent" href="create.php?id=<?= (int) $article['id'] ?>">Өңдеу</a><?php endif; ?></p>
    </div>

    <div class="article-hero" role="img" aria-label="<?= e($article['title']) ?>" style="background-image:url('<?= e(image_url($article['image'])) ?>');background-size:cover;background-position:center 30%"></div>
    <div class="image-caption">
      <p>Мұқаба: <?= e($article['author']) ?></p>
      <p>ӨРНЕК / <?= e(mb_strtolower($article['category'])) ?></p>
    </div>

    <div class="article-body">
      <div class="article-col">
        <?= render_content(implode("\n\n", $left)) ?>
      </div>
<?php if ($right): ?>
      <div class="article-col">
        <?= render_content(implode("\n\n", $right)) ?>
      </div>
<?php endif; ?>
    </div>
  </article>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
