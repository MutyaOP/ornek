<?php
require __DIR__ . '/inc/bootstrap.php';

$user = require_login();

$count = db()->prepare('SELECT COUNT(*) FROM articles WHERE user_id = ?');
$count->execute([(int) $user['id']]);
$pager = paginate((int) $count->fetchColumn(), (int) $CONFIG['per_page_my']);

$stmt = db()->prepare(ARTICLE_SELECT . ' WHERE a.user_id = ? ORDER BY a.created_at DESC, a.id DESC LIMIT ? OFFSET ?');
$stmt->bindValue(1, (int) $user['id'], PDO::PARAM_INT);
$stmt->bindValue(2, $pager['limit'], PDO::PARAM_INT);
$stmt->bindValue(3, $pager['offset'], PDO::PARAM_INT);
$stmt->execute();
$articles = $stmt->fetchAll();

$pageTitle = 'Менің мақалаларым';
$activeNav = 'my';
require __DIR__ . '/inc/header.php';
?>

<main class="page">
  <div class="wrap personal">
    <div class="page-heading">
      <div>
        <p class="eyebrow">Автор кабинеті</p>
        <h1 class="page-title md">Менің мақалаларым</h1>
      </div>
      <a class="btn-o primary soft-border" href="create.php"><img class="icon" src="img/plus.svg" width="16" height="16" alt="">Мақала жазу</a>
    </div>

    <section class="card-o profile" aria-label="Пайдаланушы">
      <div class="avatar" aria-hidden="true"><?= e(initials($user['name'])) ?></div>
      <div class="identity">
        <p class="name"><?= e($user['name']) ?></p>
        <p class="login">Логин: <?= e($user['login']) ?></p>
      </div>
      <p class="article-count"><?= (int) $pager['total'] ?> жарияланған мақала</p>
    </section>

<?php if ($articles): ?>
    <ul class="article-list" id="article-list">
<?php foreach ($articles as $a): ?>
      <li class="card-o article-row">
        <div class="info">
          <a class="title" href="article.php?id=<?= (int) $a['id'] ?>"><?= e($a['title']) ?></a>
          <p class="meta"><span class="accent"><?= e($a['category']) ?></span><span class="muted"><time datetime="<?= e(substr($a['created_at'], 0, 10)) ?>"><?= e(kz_date($a['created_at'])) ?></time><?= $a['updated_at'] ? ' · өңделді' : '' ?></span></p>
        </div>
        <div class="row-actions">
          <form class="delete-form" action="delete.php" method="post" data-title="<?= e($a['title']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
            <button type="submit" class="btn-s danger">Жою</button>
          </form>
          <a class="btn-s" href="create.php?id=<?= (int) $a['id'] ?>">Өңдеу</a>
          <a class="btn-s" href="article.php?id=<?= (int) $a['id'] ?>">Көру</a>
        </div>
      </li>
<?php endforeach; ?>
    </ul>
    <?= pagination_html($pager) ?>
<?php else: ?>
    <div class="card-o empty-feed is-shown">У вас пока нет статей. Нажмите «Мақала жазу», чтобы создать первую.</div>
<?php endif; ?>

    <p class="end-note">Әр жақсы идея бір мақаладан басталады. Келесі ойыңыз қандай?</p>
  </div>
</main>

<div class="modal fade" id="delete-modal" tabindex="-1" role="dialog" aria-labelledby="delete-modal-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="delete-modal-title">Удалить статью?</h2>
        <button type="button" class="close" data-dismiss="modal" aria-label="Закрыть"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        Статья <span id="delete-title" class="accent"></span> будет удалена без возможности восстановления.
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-o" data-dismiss="modal">Болдырмау</button>
        <button type="button" class="btn-o primary" id="confirm-delete" style="background:#f09084;border-color:#f09084">Жою</button>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
