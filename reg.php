<?php
require __DIR__ . '/inc/bootstrap.php';

require_guest();

$errors = [];
$alert = '';
$name = '';
$login = '';

if (is_post()) {
    csrf_check();
    $name = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['name'] ?? '')));
    $login = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $errors['name'] = validate_field($name, 'required|min:2|max:50|name', 'Аты');
    $errors['login'] = validate_field($login, 'required|min:3|max:20|login', 'Логин');
    $errors['password'] = validate_field($password, 'required|min:8|max:72|nospaces|password', 'Құпиясөз');

    if ($errors['login'] === '') {
        $check = db()->prepare('SELECT 1 FROM users WHERE login = ?');
        $check->execute([$login]);
        if ($check->fetchColumn()) {
            $errors['login'] = 'Пользователь с таким логином уже существует.';
        }
    }
    $errors = array_filter($errors);

    if (!$errors) {
        try {
            $ins = db()->prepare('INSERT INTO users (name, login, password_hash) VALUES (?, ?, ?)');
            $ins->execute([$name, $login, password_hash($password, PASSWORD_DEFAULT)]);
            login_user((int) db()->lastInsertId());
            flash('Аккаунт создан. Добро пожаловать в ӨРНЕК!');
            redirect('myarticles.php');
        } catch (PDOException $ex) {
            // одновременная регистрация с тем же логином
            $errors['login'] = 'Пользователь с таким логином уже существует.';
        }
    }
    $alert = 'Регистрация не выполнена: исправьте ошибки в отмеченных полях.';
}

$fName = field_state($errors, 'name');
$fLogin = field_state($errors, 'login');
$fPass = field_state($errors, 'password');

$pageTitle = 'Тіркеу';
$activeNav = '';
require __DIR__ . '/inc/header.php';
?>

<main class="page">
  <div class="wrap split">
<?php require __DIR__ . '/inc/auth-intro.php'; ?>

    <form class="auth-form" id="reg-form" action="reg.php" method="post" novalidate>
      <?= csrf_field() ?>
      <div class="heading" style="margin-bottom:22px">
        <p class="eyebrow">Өрнек авторларына қосылыңыз</p>
        <h1 class="page-title md">Тіркеу</h1>
        <p class="lead-text">Аккаунт ашып, өз мақалаларыңызды жариялаңыз.</p>
      </div>

      <div class="form-alert<?= $alert ? ' is-shown' : '' ?>" role="alert"><?= e($alert) ?></div>

      <div class="field<?= $fName['field'] ?>" style="margin-bottom:16px">
        <label for="reg-name">Аты</label>
        <input class="input-o<?= $fName['input'] ?>" type="text" id="reg-name" name="name" autocomplete="name" maxlength="50"
               value="<?= e($name) ?>" placeholder="Муталипов Алихан" data-rules="required|min:2|max:50|name" data-label="Аты">
        <p class="error-text"><?= $fName['error'] ?></p>
      </div>

      <div class="field<?= $fLogin['field'] ?>" style="margin-bottom:16px">
        <label for="reg-login">Логин</label>
        <input class="input-o<?= $fLogin['input'] ?>" type="text" id="reg-login" name="login" autocomplete="username" maxlength="20"
               value="<?= e($login) ?>" placeholder="Mutya" data-rules="required|min:3|max:20|login" data-label="Логин">
        <p class="error-text"><?= $fLogin['error'] ?></p>
      </div>

      <div class="field<?= $fPass['field'] ?>" style="margin-bottom:16px">
        <label for="reg-password">Құпиясөз</label>
        <div class="password-wrap">
          <input class="input-o<?= $fPass['input'] ?>" type="password" id="reg-password" name="password" autocomplete="new-password"
                 placeholder="••••••••" data-rules="required|min:8|max:72|nospaces|password" data-label="Құпиясөз">
          <button type="button" class="toggle-pass" aria-label="Показать пароль" aria-pressed="false"><img src="img/eye-off.svg" width="16" height="16" alt=""></button>
        </div>
        <p class="error-text"><?= $fPass['error'] ?></p>
      </div>
      <p class="hint" id="pass-hint">Кемінде 8 таңба: әріп пен сан</p>

      <div class="actions" style="margin-top:22px">
        <button type="submit" class="btn-o primary"><img class="icon" src="img/arrow-up-right-dark.svg" width="16" height="16" alt="">Тіркеу</button>
      </div>

      <p class="signin-prompt"><span class="muted">Аккаунтыңыз бар ма?</span><a href="auth.php">Кіру</a></p>
    </form>
  </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
