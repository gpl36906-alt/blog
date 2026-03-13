<?php

declare(strict_types=1);

require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/auth.php';

require_admin();

$pageTitle = 'Админка — Посты — Блог';
$pageClass = 'page-admin';

$stmt = $pdo->query(
    'SELECT posts.id, posts.title, posts.created_at, users.name AS author_name
     FROM posts
     JOIN users ON posts.user_id = users.id
     ORDER BY posts.created_at DESC'
);
$posts = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<h1>Управление постами</h1>

<div class="card">
    <a class="btn" href="/admin/post_edit.php">Добавить пост</a>
</div>

<div class="card">
    <div class="admin-table-wrapper">
    <table class="admin-table">
        <thead>
        <tr>
            <th style="text-align:left; padding: 4px;">ID</th>
            <th style="text-align:left; padding: 4px;">Заголовок</th>
            <th style="text-align:left; padding: 4px;">Автор</th>
            <th style="text-align:left; padding: 4px;">Дата</th>
            <th style="text-align:left; padding: 4px;">Комментарии</th>
            <th style="text-align:left; padding: 4px;">Действия</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($posts as $post): ?>
            <tr>
                <td style="padding: 4px;"><?= (int)$post['id'] ?></td>
                <td style="padding: 4px;"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></td>
                <td style="padding: 4px;"><?= htmlspecialchars($post['author_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td style="padding: 4px;"><?= htmlspecialchars($post['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                <td style="padding: 4px;">
                    <a class="btn btn-outline" href="/admin/post_comments.php?post_id=<?= (int)$post['id'] ?>">Комментарии</a>
                </td>
                <td style="padding: 4px;">
                    <a class="btn btn-outline" href="/admin/post_edit.php?id=<?= (int)$post['id'] ?>">Редактировать</a>
                    <a class="btn btn-outline" href="/admin/post_delete.php?id=<?= (int)$post['id'] ?>" onclick="return confirm('Удалить пост и его комментарии?');">Удалить</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

