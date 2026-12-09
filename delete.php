<?php
require __DIR__ . '/inc/bootstrap.php';

if (!is_post()) {
    redirect('myarticles.php');
}
$user = require_login();
csrf_check();

$id = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT id, image FROM articles WHERE id = ? AND user_id = ?');
$stmt->execute([$id, (int) $user['id']]);
$article = $stmt->fetch();

if (!$article) {
    flash('Статья не найдена или принадлежит другому автору.', 'error');
    redirect('myarticles.php');
}

db()->prepare('DELETE FROM articles WHERE id = ? AND user_id = ?')->execute([$id, (int) $user['id']]);
delete_upload($article['image']);

flash('Статья удалена.');
redirect('myarticles.php');
