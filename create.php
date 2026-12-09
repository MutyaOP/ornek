<?php
require __DIR__ . '/inc/bootstrap.php';

$user = require_login();
$categories = all_categories();

// режим редактирования: create.php?id=N (только своя статья)
$editId = int_param('id');
$article = null;
if (isset($_GET['id'])) {
    $stmt = db()->prepare('SELECT id, title, content, image, category_id FROM articles WHERE id = ? AND user_id = ?');
    $stmt->execute([$editId, (int) $user['id']]);
    $article = $stmt->fetch() ?: null;
    if ($article === null) {
        not_found('Статья не найдена или принадлежит другому автору.');
    }
}
$isEdit = $article !== null;

$values = [
    'title'    => $isEdit ? $article['title'] : '',
    'category' => $isEdit ? (string) $article['category_id'] : '',
    'content'  => $isEdit ? $article['content'] : '',
];
$errors = [];
$alert = '';

if (is_post()) {
    // превышен post_max_size: PHP отбрасывает все поля формы
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors['cover'] = 'Файл слишком большой. Максимальный размер — 5 МБ.';
        $alert = 'Статья не сохранена: заполните все обязательные поля корректно.';
    } else {
        csrf_check();
        $values['title'] = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['title'] ?? '')));
        $values['category'] = (string) ($_POST['category'] ?? '');
        $values['content'] = trim(str_replace("\r\n", "\n", (string) ($_POST['content'] ?? '')));

        $errors['title'] = validate_field($values['title'], 'required|min:5|max:120', 'Тақырып');
        $errors['category'] = validate_field($values['category'], 'select', 'Санат');
        if ($errors['category'] === '') {
            $validIds = array_map('strval', array_column($categories, 'id'));
            if (!in_array($values['category'], $validIds, true)) {
                $errors['category'] = 'Выбрана несуществующая категория.';
            }
        }
        $errors['content'] = validate_field($values['content'], 'required|min:50|max:20000', 'Мазмұн');

        // обложка: обязательна при создании, при редактировании — по желанию
        $upload = $_FILES['cover'] ?? null;
        $hasFile = $upload && $upload['error'] !== UPLOAD_ERR_NO_FILE;
        $newImage = null;
        $errors['cover'] = '';
        if (!$hasFile) {
            if (!$isEdit) {
                $errors['cover'] = 'Загрузите обложку статьи (JPG или PNG).';
            }
        } elseif ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE
            || $upload['size'] > $CONFIG['max_image_size']) {
            $errors['cover'] = 'Файл слишком большой. Максимальный размер — 5 МБ.';
        } elseif ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
            $errors['cover'] = 'Не удалось загрузить файл. Попробуйте ещё раз.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
            if ($ext === null || @getimagesize($upload['tmp_name']) === false) {
                $errors['cover'] = 'Недопустимый формат файла «' . basename((string) $upload['name']) . '». Разрешены только JPG и PNG.';
            } else {
                $newImage = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
            }
        }

        $errors = array_filter($errors);

        if (!$errors) {
            if ($newImage !== null && !move_uploaded_file($upload['tmp_name'], UPLOAD_DIR . '/' . $newImage)) {
                $errors['cover'] = 'Не удалось сохранить файл на сервере.';
            }
        }

        if (!$errors) {
            if ($isEdit) {
                $image = $newImage ?? $article['image'];
                db()->prepare('UPDATE articles SET title = ?, category_id = ?, content = ?, image = ?, updated_at = NOW()
                               WHERE id = ? AND user_id = ?')
                    ->execute([$values['title'], (int) $values['category'], $values['content'], $image,
                               (int) $article['id'], (int) $user['id']]);
                if ($newImage !== null) {
                    delete_upload($article['image']);
                }
                flash('Изменения сохранены.');
                redirect('article.php?id=' . (int) $article['id']);
            }

            db()->prepare('INSERT INTO articles (user_id, category_id, title, content, image) VALUES (?, ?, ?, ?, ?)')
                ->execute([(int) $user['id'], (int) $values['category'], $values['title'], $values['content'], $newImage]);
            $newId = (int) db()->lastInsertId();
            flash('Статья опубликована и появилась в ленте последних статей.');
            redirect('article.php?id=' . $newId);
        }

        $alert = $isEdit
            ? 'Изменения не сохранены: заполните все обязательные поля корректно.'
            : 'Статья не опубликована: заполните все обязательные поля корректно.';
    }
}

$fTitle = field_state($errors, 'title');
$fCat = field_state($errors, 'category');
$fContent = field_state($errors, 'content');
$fCover = field_state($errors, 'cover');

$pageTitle = $isEdit ? 'Мақаланы өңдеу' : 'Мақала жазу';
$activeNav = 'my';
require __DIR__ . '/inc/header.php';
?>

<main class="page">
  <div class="wrap editor">
    <div class="heading">
      <p class="eyebrow"><?= $isEdit ? 'Автор кабинеті / Мақаланы өңдеу' : 'Автор кабинеті / Жаңа мақала' ?></p>
      <h1 class="page-title md"><?= $isEdit ? 'Мақаланы өңдеу' : 'Ойыңызды мақалаға айналдырыңыз.' ?></h1>
    </div>

    <div class="editor-row">
      <form class="card-o writing-form" id="create-form" action="create.php<?= $isEdit ? '?id=' . (int) $article['id'] : '' ?>" method="post"
            enctype="multipart/form-data" novalidate<?= $isEdit ? ' data-edit="1"' : '' ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) $CONFIG['max_image_size'] ?>">
        <div class="form-alert<?= $alert ? ' is-shown' : '' ?>" role="alert"><?= e($alert) ?></div>

        <div class="two-fields">
          <div class="field title-field<?= $fTitle['field'] ?>">
            <label for="title">Тақырып</label>
            <input class="input-o<?= $fTitle['input'] ?>" type="text" id="title" name="title" maxlength="120"
                   value="<?= e($values['title']) ?>" placeholder="Мақала тақырыбын енгізіңіз"
                   data-rules="required|min:5|max:120" data-label="Тақырып">
            <p class="error-text"><?= $fTitle['error'] ?></p>
          </div>
          <div class="field category-field<?= $fCat['field'] ?>">
            <label for="category">Санат</label>
            <select class="input-o<?= $fCat['input'] ?>" id="category" name="category" data-rules="select" data-label="Санат">
              <option value="">Санатты таңдаңыз</option>
<?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['id'] ?>"<?= (string) $cat['id'] === $values['category'] ? ' selected' : '' ?>><?= e($cat['name']) ?></option>
<?php endforeach; ?>
            </select>
            <p class="error-text"><?= $fCat['error'] ?></p>
          </div>
        </div>

        <div class="field<?= $fContent['field'] ?>">
          <p class="char-counter" id="content-counter"></p>
          <label for="content">Мазмұн</label>
          <textarea class="input-o<?= $fContent['input'] ?>" id="content" name="content" maxlength="20000"
                    placeholder="Идеяңыз неден басталды? Оқиғаңызды осында жазыңыз…"
                    data-rules="required|min:50|max:20000" data-label="Мазмұн"><?= e($values['content']) ?></textarea>
          <p class="error-text"><?= $fContent['error'] ?></p>
        </div>

        <div class="field<?= $fCover['field'] ?>" style="margin-bottom:0">
          <div class="upload<?= $fCover['input'] ?>">
            <img class="icon" src="img/image-plus.svg" width="24" height="24" alt="">
            <span class="upload-preview" aria-hidden="true"<?= $isEdit ? ' style="display:block;background-image:url(\'' . e(image_url($article['image'])) . '\')"' : '' ?>></span>
            <div class="upload-info">
              <p class="label">Мақала мұқабасы</p>
              <p class="hint file-name" id="file-name"><?= $isEdit ? 'Ағымдағы мұқаба сақталады · JPG, PNG · 5 МБ дейін' : 'JPG, PNG · 5 МБ дейін' ?></p>
            </div>
            <button type="button" class="btn-o" id="upload-btn"><?= $isEdit ? 'Суретті ауыстыру' : 'Суретті жүктеу' ?></button>
            <input class="file-input" type="file" id="cover" name="cover" accept=".jpg,.jpeg,.png,image/jpeg,image/png" tabindex="-1" aria-label="Суретті жүктеу">
          </div>
          <p class="error-text"><?= $fCover['error'] ?></p>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn-o primary"><img class="icon" src="img/arrow-up-right-dark.svg" width="16" height="16" alt=""><span id="submit-label"><?= $isEdit ? 'Сақтау' : 'Мақала жазу' ?></span></button>
          <a class="btn-o" id="cancel-btn" href="<?= $isEdit ? 'article.php?id=' . (int) $article['id'] : 'myarticles.php' ?>">Болдырмау</a>
        </div>
      </form>

      <aside class="writing-guide">
        <img class="icon" src="img/asterisk.svg" width="28" height="28" alt="">
        <h2>Айтуға тұрарлық ойыңыз бар.</h2>
        <p class="guide-intro">Тәжірибеңізбен бөлісіңіз. Нақты мысал мен жеке көзқарас мәтінді құнды етеді.</p>
        <ul class="tips">
          <li>Тақырып қысқа әрі түсінікті болсын.</li>
          <li>Мәтінді шағын абзацтарға бөліңіз.</li>
          <li>Ішкі тақырыпты «## » белгісімен бастаңыз.</li>
        </ul>
        <p class="hint">Жарияланған мақала соңғы мақалалар таспасында көрінеді.</p>
      </aside>
    </div>
  </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
