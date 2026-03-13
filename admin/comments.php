<?php

declare(strict_types=1);

require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/auth.php';

require_admin();

$pageTitle = 'Админка — Комментарии — Блог';
$pageClass = 'page-admin';

if (isset($_GET['delete'])) {
    $commentId = (int)$_GET['delete'];
    if ($commentId > 0) {
        $pdo->prepare('DELETE FROM likes WHERE comment_id = ?')->execute([$commentId]);
        $pdo->prepare('DELETE FROM comments WHERE id = ?')->execute([$commentId]);
        header('Location: /admin/comments.php');
        exit;
    }
}

$stmt = $pdo->query(
    'SELECT comments.id, comments.body, comments.created_at, comments.post_id,
            users.name AS author_name,
            posts.title AS post_title
     FROM comments
     JOIN users ON comments.user_id = users.id
     JOIN posts ON comments.post_id = posts.id
     ORDER BY comments.created_at DESC
     LIMIT 100'
);
$comments = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<h1>Комментарии</h1>

<div class="card">
    <div class="admin-table-wrapper">
    <table class="admin-table">
        <thead>
        <tr>
            <th style="text-align:left; padding: 4px;">ID</th>
            <th style="text-align:left; padding: 4px;">Пост</th>
            <th style="text-align:left; padding: 4px;">Автор</th>
            <th style="text-align:left; padding: 4px;">Дата</th>
            <th style="text-align:left; padding: 4px;">Текст</th>
            <th style="text-align:left; padding: 4px;">Действия</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($comments as $comment): ?>
            <tr>
                <td style="padding: 4px;"><?= (int)$comment['id'] ?></td>
                <td style="padding: 4px;"><a href="/admin/post_comments.php?post_id=<?= (int)$comment['post_id'] ?>"><?= htmlspecialchars($comment['post_title'], ENT_QUOTES, 'UTF-8') ?></a></td>
                <td style="padding: 4px;"><?= htmlspecialchars($comment['author_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td style="padding: 4px;"><?= htmlspecialchars($comment['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                <td style="padding: 4px; max-width: 320px;"><?= nl2br(htmlspecialchars($comment['body'], ENT_QUOTES, 'UTF-8')) ?></td>
                <td style="padding: 4px;">
                    <a class="btn btn-outline" href="/admin/comments.php?delete=<?= (int)$comment['id'] ?>" onclick="return confirm('Удалить комментарий?');">Удалить</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

