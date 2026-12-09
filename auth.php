<?php
require __DIR__ . '/inc/bootstrap.php';

require_guest();

$errors = [];
$alert = '';
$login = '';

if (is_post()) {
    csrf_check();
    $login = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $errors['login'] = validate_field($login, 'required|max:20', 'Логин');
    $errors['password'] = validate_field($password, 'required', 'Құпиясөз');
    $errors = array_filter($errors);

    if (!$errors) {
        $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE login = ?');
        $stmt->execute([$login]);
        $row = $stmt->fetch();
        if ($row && password_verify($password, $row['password_hash'])) {
            login_user((int) $row['id']);
            flash('Вход выполнен. Добро пожаловать!');
            redirect('myarticles.php');
        }
        $alert = 'Неверный логин или пароль.';
    } else {
        $alert = 'Проверьте правильность заполнения полей формы.';
    }
}

$fLogin = field_state($errors, 'login');
$fPass = field_state($errors, 'password');

$pageTitle = 'Авторизация';
$activeNav = '';
require __DIR__ . '/inc/header.php';
?>

<main class="page">
  <div class="wrap split">
<?php require __DIR__ . '/inc/auth-intro.php'; ?>

    <form class="auth-form" id="auth-form" action="auth.php" method="post" novalidate>
      <?= csrf_field() ?>
      <div class="heading">
        <p class="eyebrow">Өрнекке қайта қош келдіңіз</p>
        <h1 class="page-title md">Авторизация</h1>
        <p class="lead-text">Жаңа идеялар мен өз мақалаларыңызға бір қадам жақынсыз.</p>
      </div>

      <div class="form-alert<?= $alert ? ' is-shown' : '' ?>" role="alert"><?= e($alert) ?></div>

      <div class="field<?= $fLogin['field'] ?>">
        <label for="login">Логин</label>
        <input class="input-o<?= $fLogin['input'] ?>" type="text" id="login" name="login" autocomplete="username" maxlength="20"
               value="<?= e($login) ?>" placeholder="Mutya" data-rules="required|max:20" data-label="Логин">
        <p class="error-text"><?= $fLogin['error'] ?></p>
      </div>

      <div class="field<?= $fPass['field'] ?>">
        <label for="password">Құпиясөз</label>
        <div class="password-wrap">
          <input class="input-o<?= $fPass['input'] ?>" type="password" id="password" name="password" autocomplete="current-password"
                 placeholder="••••••••" data-rules="required" data-label="Құпиясөз">
          <button type="button" class="toggle-pass" aria-label="Показать пароль" aria-pressed="false"><img src="img/eye-off.svg" width="16" height="16" alt=""></button>
        </div>
        <p class="error-text"><?= $fPass['error'] ?></p>
      </div>

      <div class="actions">
        <button type="submit" class="btn-o primary"><img class="icon" src="img/arrow-up-right-dark.svg" width="16" height="16" alt="">Кіру</button>
        <a class="btn-o" href="reg.php">Тіркеу</a>
      </div>

      <div class="reg-prompt">
        <p class="muted">Әлі аккаунтыңыз жоқ па?</p>
        <p><a href="reg.php">Тіркеліп</a>, шығармашылық ортаға қосылыңыз.</p>
      </div>
    </form>
  </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
