<?php
// Общая шапка. Ожидает $pageTitle и $activeNav ('feed' | 'my' | '').
$user = current_user();
$activeNav = $activeNav ?? '';
$flashMsg = take_flash();
?><!DOCTYPE html>
<html lang="kk">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=1024">
  <title>ӨРНЕК — <?= e($pageTitle ?? 'Журнал') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&amp;display=swap">
  <link rel="stylesheet" href="vendor/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body<?php if ($flashMsg): ?> data-flash="<?= e($flashMsg['text']) ?>" data-flash-type="<?= e($flashMsg['type']) ?>"<?php endif; ?>>

<header class="site-header">
  <nav class="wrap nav-bar" aria-label="Негізгі мәзір">
    <a class="brand" href="index.php"><img class="icon" src="img/asterisk.svg" width="28" height="28" alt="">ӨРНЕК</a>
    <ul class="nav-links">
      <li><a<?= $activeNav === 'feed' ? ' class="active" aria-current="page"' : '' ?> href="index.php">Соңғы мақалалар</a></li>
      <li><a<?= $activeNav === 'my' ? ' class="active" aria-current="page"' : '' ?> href="myarticles.php">Менің мақалаларым</a></li>
    </ul>
    <div class="session">
<?php if ($user): ?>
      <span class="session-login">@<?= e($user['login']) ?></span>
      <form class="logout-form" action="logout.php" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="btn-o"><img class="icon" src="img/log-out.svg" width="16" height="16" alt="">Шығу</button>
      </form>
<?php else: ?>
      <a class="btn-o" href="auth.php"><img class="icon" src="img/arrow-up-right.svg" width="16" height="16" alt="">Кіру</a>
<?php endif; ?>
    </div>
  </nav>
</header>
