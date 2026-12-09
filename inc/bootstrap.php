<?php
// Общая инициализация: сессия, подключение к БД, вспомогательные функции.

declare(strict_types=1);

mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Almaty');

define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . '/uploads');

$CONFIG = require APP_ROOT . '/config.php';

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_name('ornek_session');
session_start();

/* ---------------------------------------------------------------
   База данных
   --------------------------------------------------------------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    global $CONFIG;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $server = new PDO(
            sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $CONFIG['db_host'], $CONFIG['db_port']),
            $CONFIG['db_user'], $CONFIG['db_pass'], $options
        );
        $exists = $server->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?');
        $exists->execute([$CONFIG['db_name']]);
        $fresh = !$exists->fetchColumn();

        if ($fresh) {
            install_schema($server);
        }

        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $CONFIG['db_host'], $CONFIG['db_port'], $CONFIG['db_name']),
            $CONFIG['db_user'], $CONFIG['db_pass'], $options
        );

        if ($fresh) {
            seed_database($pdo);
        }
    } catch (PDOException $ex) {
        fatal_page(
            'Не удалось подключиться к базе данных',
            'Проверьте, что MySQL запущен, и настройки в файле config.php верны.'
        );
    }

    return $pdo;
}

function install_schema(PDO $server): void
{
    $sql = file_get_contents(APP_ROOT . '/install/schema.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        $server->exec($statement);
    }
}

function seed_database(PDO $pdo): void
{
    $seed = require APP_ROOT . '/install/seed.php';

    $pdo->beginTransaction();

    $catIds = [];
    $insCat = $pdo->prepare('INSERT INTO categories (name, slug, sort_order) VALUES (?, ?, ?)');
    foreach ($seed['categories'] as $i => [$name, $slug]) {
        $insCat->execute([$name, $slug, $i + 1]);
        $catIds[$slug] = (int) $pdo->lastInsertId();
    }

    $userIds = [];
    $hash = password_hash($seed['demo_password'], PASSWORD_DEFAULT);
    $insUser = $pdo->prepare('INSERT INTO users (name, login, password_hash) VALUES (?, ?, ?)');
    foreach ($seed['users'] as [$name, $login]) {
        $insUser->execute([$name, $login, $hash]);
        $userIds[$login] = (int) $pdo->lastInsertId();
    }

    $insArt = $pdo->prepare(
        'INSERT INTO articles (user_id, category_id, title, content, image, created_at) VALUES (?, ?, ?, ?, ?, ?)'
    );
    foreach ($seed['articles'] as [$login, $slug, $title, $image, $date, $content]) {
        $insArt->execute([$userIds[$login], $catIds[$slug], $title, $content, $image, $date]);
    }

    $pdo->commit();
}

function fatal_page(string $title, string $text, int $code = 500): void
{
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><title>' . e($title) . '</title>'
       . '<style>body{background:#131416;color:#f4f6fb;font-family:Montserrat,Arial,sans-serif;padding:80px 40px}'
       . 'h1{font-size:28px;margin:0 0 12px}p{color:#abb0b8;font-size:15px}</style></head><body>'
       . '<h1>' . e($title) . '</h1><p>' . e($text) . '</p></body></html>';
    exit;
}

/* ---------------------------------------------------------------
   Вывод и общие помощники
   --------------------------------------------------------------- */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function int_param(string $name, int $default = 0): int
{
    $value = $_GET[$name] ?? null;
    if ($value === null || !preg_match('/^\d{1,9}$/', (string) $value)) {
        return $default;
    }
    return (int) $value;
}

function not_found(string $text = 'Статья не найдена.'): void
{
    http_response_code(404);
    $pageTitle = 'Страница не найдена';
    $activeNav = '';
    require APP_ROOT . '/inc/header.php';
    echo '<main class="page"><div class="wrap feed"><div class="empty-state card-o">'
       . '<p class="eyebrow">Ошибка 404</p><h1 class="page-title md">' . e($text) . '</h1>'
       . '<p class="hint">Возможно, она была удалена или ссылка указана неверно.</p>'
       . '<a class="btn-o" href="index.php"><img class="icon" src="img/arrow-left.svg" width="16" height="16" alt="">Басты бетке оралу</a>'
       . '</div></div></main>';
    require APP_ROOT . '/inc/footer.php';
    exit;
}

/* ---------------------------------------------------------------
   Пользователь и доступ
   --------------------------------------------------------------- */

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['user_id'])) {
        $stmt = db()->prepare('SELECT id, name, login, created_at FROM users WHERE id = ?');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        if ($user === null) {
            unset($_SESSION['user_id']);
        }
    }
    return $user;
}

function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('Войдите в аккаунт, чтобы продолжить.', 'error');
        redirect('auth.php');
    }
    return $user;
}

function require_guest(): void
{
    if (current_user() !== null) {
        redirect('myarticles.php');
    }
}

/* ---------------------------------------------------------------
   CSRF и flash-сообщения
   --------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = (string) ($_POST['_token'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        fatal_page('Сессия устарела', 'Обновите страницу и повторите действие.', 403);
    }
}

function flash(string $text, string $type = 'success'): void
{
    $_SESSION['flash'] = ['text' => $text, 'type' => $type];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/* ---------------------------------------------------------------
   Форматирование
   --------------------------------------------------------------- */

function kz_date(string $datetime): string
{
    static $months = [1 => 'қаңтар', 'ақпан', 'наурыз', 'сәуір', 'мамыр', 'маусым',
        'шілде', 'тамыз', 'қыркүйек', 'қазан', 'қараша', 'желтоқсан'];
    $ts = strtotime($datetime);
    return date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function reading_time(string $content): int
{
    $words = preg_split('/\s+/u', trim(strip_heading_marks($content)), -1, PREG_SPLIT_NO_EMPTY);
    return max(1, (int) ceil(count($words) / 100));
}

function strip_heading_marks(string $content): string
{
    return preg_replace('/^##\s*/mu', '', $content);
}

function excerpt(string $content, int $length = 140): string
{
    // берём первый абзац без заголовков
    $text = '';
    foreach (preg_split('/\R/u', $content) as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '##') === 0) {
            continue;
        }
        $text = $line;
        break;
    }
    if ($text === '') {
        $text = trim(strip_heading_marks($content));
    }
    $text = preg_replace('/\s+/u', ' ', $text);
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    $cut = mb_substr($text, 0, $length);
    $space = mb_strrpos($cut, ' ');
    if ($space !== false && $space > $length * 0.6) {
        $cut = mb_substr($cut, 0, $space);
    }
    return rtrim($cut, " ,.;:—-") . '…';
}

// Простой формат текста: пустая строка — новый абзац, «## » — подзаголовок.
function render_content(string $content): string
{
    $html = '';
    $paragraph = [];
    $flush = function () use (&$paragraph, &$html) {
        if ($paragraph) {
            $html .= '<p>' . nl2br(e(implode("\n", $paragraph)), false) . "</p>\n";
            $paragraph = [];
        }
    };
    foreach (preg_split('/\R/u', $content) as $line) {
        $trim = trim($line);
        if ($trim === '') {
            $flush();
        } elseif (strpos($trim, '## ') === 0) {
            $flush();
            $html .= '<h2>' . e(trim(substr($trim, 3))) . "</h2>\n";
        } else {
            $paragraph[] = $trim;
        }
    }
    $flush();
    return $html;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    $out = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $out .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $out !== '' ? $out : '?';
}

function image_url(string $file): string
{
    return 'uploads/' . rawurlencode($file);
}

function is_seed_image(string $file): bool
{
    return strpos($file, 'seed-') === 0;
}

function delete_upload(string $file): void
{
    if ($file === '' || is_seed_image($file) || basename($file) !== $file) {
        return;
    }
    $path = UPLOAD_DIR . '/' . $file;
    if (is_file($path)) {
        @unlink($path);
    }
}

/* ---------------------------------------------------------------
   Пагинация
   --------------------------------------------------------------- */

function paginate(int $total, int $perPage): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, int_param('page', 1)), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'limit' => $perPage, 'total' => $total];
}

function pagination_html(array $p, array $query = []): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $link = function (int $page) use ($query) {
        $q = $query;
        if ($page > 1) {
            $q['page'] = $page;
        }
        return '?' . http_build_query($q);
    };
    $html = '<nav class="pager" aria-label="Беттер"><ul>';
    if ($p['page'] > 1) {
        $html .= '<li><a class="pager-link" href="' . e($link($p['page'] - 1)) . '" aria-label="Алдыңғы бет">&larr;</a></li>';
    } else {
        $html .= '<li><span class="pager-link disabled">&larr;</span></li>';
    }
    for ($i = 1; $i <= $p['pages']; $i++) {
        if ($i === $p['page']) {
            $html .= '<li><span class="pager-link active" aria-current="page">' . $i . '</span></li>';
        } else {
            $html .= '<li><a class="pager-link" href="' . e($link($i)) . '">' . $i . '</a></li>';
        }
    }
    if ($p['page'] < $p['pages']) {
        $html .= '<li><a class="pager-link" href="' . e($link($p['page'] + 1)) . '" aria-label="Келесі бет">&rarr;</a></li>';
    } else {
        $html .= '<li><span class="pager-link disabled">&rarr;</span></li>';
    }
    return $html . '</ul></nav>';
}

/* ---------------------------------------------------------------
   Данные
   --------------------------------------------------------------- */

function all_categories(): array
{
    return db()->query('SELECT id, name, slug FROM categories ORDER BY sort_order, id')->fetchAll();
}

const ARTICLE_SELECT = 'SELECT a.id, a.title, a.content, a.image, a.created_at, a.updated_at, a.user_id,
        c.name AS category, c.slug AS category_slug, u.name AS author, u.login AS author_login
    FROM articles a
    JOIN categories c ON c.id = a.category_id
    JOIN users u ON u.id = a.user_id';

/* ---------------------------------------------------------------
   Серверная валидация (те же правила и тексты, что в js/main.js)
   --------------------------------------------------------------- */

function validate_field(string $value, string $rules, string $label): string
{
    $value = trim($value);
    foreach (explode('|', $rules) as $rule) {
        [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
        $empty = $value === '';
        switch ($name) {
            case 'required':
                if ($empty) {
                    return 'Поле «' . $label . '» обязательно для заполнения.';
                }
                break;
            case 'select':
                if ($empty) {
                    return 'Выберите значение в поле «' . $label . '».';
                }
                break;
            case 'min':
                if (!$empty && mb_strlen($value) < (int) $arg) {
                    return 'Поле «' . $label . '» должно содержать не менее ' . (int) $arg . ' символов.';
                }
                break;
            case 'max':
                if (mb_strlen($value) > (int) $arg) {
                    return 'Поле «' . $label . '» должно содержать не более ' . (int) $arg . ' символов.';
                }
                break;
            case 'login':
                if (!$empty && !preg_match('/^[A-Za-z0-9_]+$/', $value)) {
                    return 'Логин может содержать только латинские буквы, цифры и знак «_».';
                }
                break;
            case 'name':
                if (!$empty && !preg_match('/^[\p{L}\s\-]+$/u', $value)) {
                    return 'Имя может содержать только буквы, пробел и дефис.';
                }
                break;
            case 'nospaces':
                if (preg_match('/\s/u', $value)) {
                    return 'Пароль не должен содержать пробелов.';
                }
                break;
            case 'password':
                if (!$empty && !(preg_match('/\p{L}/u', $value) && preg_match('/\d/', $value))) {
                    return 'Пароль должен содержать хотя бы одну букву и одну цифру.';
                }
                break;
        }
    }
    return '';
}

// Классы и текст ошибки для поля формы.
function field_state(array $errors, string $name): array
{
    $has = isset($errors[$name]) && $errors[$name] !== '';
    return [
        'field' => $has ? ' has-error' : '',
        'input' => $has ? ' is-error' : '',
        'error' => $has ? e($errors[$name]) : '',
    ];
}
