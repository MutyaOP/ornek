<?php
require __DIR__ . '/inc/bootstrap.php';

$categories = all_categories();

// фильтр по категории (?category=slug)
$activeCategory = null;
$slug = isset($_GET['category']) ? (string) $_GET['category'] : '';
if ($slug !== '') {
    foreach ($categories as $cat) {
        if ($cat['slug'] === $slug) {
            $activeCategory = $cat;
        }
    }
    if ($activeCategory === null) {
        not_found('Категория не найдена.');
    }
}

$where = $activeCategory ? ' WHERE a.category_id = ?' : '';
$params = $activeCategory ? [(int) $activeCategory['id']] : [];

$count = db()->prepare('SELECT COUNT(*) FROM articles a' . $where);
$count->execute($params);
$pager = paginate((int) $count->fetchColumn(), (int) $CONFIG['per_page_feed']);

$stmt = db()->prepare(ARTICLE_SELECT . $where . ' ORDER BY a.created_at DESC, a.id DESC LIMIT ? OFFSET ?');
$i = 1;
foreach ($params as $p) {
    $stmt->bindValue($i++, $p, PDO::PARAM_INT);
}
$stmt->bindValue($i++, $pager['limit'], PDO::PARAM_INT);
$stmt->bindValue($i, $pager['offset'], PDO::PARAM_INT);
$stmt->execute();
$articles = $stmt->fetchAll();

$featured = $articles ? array_shift($articles) : null;
$query = $activeCategory ? ['category' => $activeCategory['slug']] : [];

$pageTitle = 'Соңғы мақалалар';
$activeNav = 'feed';
require __DIR__ . '/inc/header.php';
?>

<main class="page">
  <div class="wrap feed">
    <div class="page-heading">
      <div>
        <p class="eyebrow"><?= $activeCategory ? 'Санат: ' . e($activeCategory['name']) : 'Тәуелсіз цифрлық журнал' ?></p>
        <h1 class="page-title">Жаңа ой. Жаңа өрнек.</h1>
      </div>
      <p class="edition">ҚАЗАН, 2026 / № 01</p>
    </div>

    <div class="feed-row">
      <section class="articles" aria-label="Посттар таспасы">
<?php if ($featured): ?>
        <article class="card-o article-card featured">
          <a class="cover" href="article.php?id=<?= (int) $featured['id'] ?>" style="background-image:url('<?= e(image_url($featured['image'])) ?>')" aria-hidden="true" tabindex="-1"></a>
          <div class="info">
            <p class="eyebrow"><?= e($featured['category']) ?><?= $pager['page'] === 1 && !$activeCategory ? ' · Редакция таңдауы' : '' ?></p>
            <a class="article-link" href="article.php?id=<?= (int) $featured['id'] ?>">
              <span><?= e($featured['title']) ?></span>
              <img class="icon" src="img/arrow-up-right-accent-18.svg" width="18" height="18" alt="">
            </a>
            <p class="excerpt"><?= e(excerpt($featured['content'], 110)) ?></p>
            <p class="author"><?= e($featured['author']) ?></p>
            <p class="date"><time datetime="<?= e(substr($featured['created_at'], 0, 10)) ?>"><?= e(kz_date($featured['created_at'])) ?></time> · <?= reading_time($featured['content']) ?> минут</p>
          </div>
        </article>
<?php endif; ?>

<?php foreach (array_chunk($articles, 2) as $pair): ?>
        <div class="recent">
<?php foreach ($pair as $a): ?>
          <article class="card-o article-card small">
            <a class="cover" href="article.php?id=<?= (int) $a['id'] ?>" style="background-image:url('<?= e(image_url($a['image'])) ?>')" aria-hidden="true" tabindex="-1"></a>
            <div class="info">
              <p class="eyebrow"><?= e($a['category']) ?></p>
              <a class="article-link" href="article.php?id=<?= (int) $a['id'] ?>">
                <span><?= e($a['title']) ?></span>
                <img class="icon" src="img/arrow-up-right-accent-15.svg" width="15" height="15" alt="">
              </a>
              <p class="excerpt"><?= e(excerpt($a['content'], 80)) ?></p>
              <p class="date"><?= e($a['author']) ?> · <time datetime="<?= e(substr($a['created_at'], 0, 10)) ?>"><?= e(kz_date($a['created_at'])) ?></time></p>
            </div>
          </article>
<?php endforeach; ?>
        </div>
<?php endforeach; ?>

<?php if (!$featured): ?>
        <div class="card-o empty-feed is-shown"><?= $activeCategory ? 'В этой категории пока нет статей.' : 'Статей пока нет. Станьте первым автором!' ?></div>
<?php endif; ?>

        <?= pagination_html($pager, $query) ?>
      </section>

      <aside class="sidebar">
        <nav class="card-o categories" aria-label="Санаттар">
          <h2>Санаттар</h2>
          <ul>
            <li><a<?= $activeCategory ? '' : ' class="active" aria-current="true"' ?> href="index.php">Барлық мақалалар</a></li>
<?php foreach ($categories as $cat): ?>
            <li><a<?= $activeCategory && $activeCategory['id'] === $cat['id'] ? ' class="active" aria-current="true"' : '' ?> href="index.php?category=<?= e(rawurlencode($cat['slug'])) ?>"><?= e($cat['name']) ?></a></li>
<?php endforeach; ?>
          </ul>
        </nav>
        <div class="journal-note">
          <img class="icon" src="img/asterisk.svg" width="28" height="28" alt="">
          <h3>Идеялар тоғысатын жер.</h3>
          <p>Біз шығармашылықтың ертеңін қазақ тілінде талқылаймыз.</p>
        </div>
      </aside>
    </div>
  </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
