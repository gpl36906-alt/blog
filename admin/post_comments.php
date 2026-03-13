<?php

declare(strict_types=1);

require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/auth.php';

require_admin();

$postId = isset($_GET['post_id']) ? (int)$_GET['post_id'] : 0;
if ($postId <= 0) {
    header('Location: /admin/posts.php');
    exit;
}

$postStmt = $pdo->prepare('SELECT id, title FROM posts WHERE id = ?');
$postStmt->execute([$postId]);
$post = $postStmt->fetch();
if (!$post) {
    header('Location: /admin/posts.php');
    exit;
}

$pageTitle = 'Комментарии к посту — Админка — Блог';
$pageClass = 'page-admin';

if (isset($_GET['delete'])) {
    $commentId = (int)$_GET['delete'];
    if ($commentId > 0) {
        $checkStmt = $pdo->prepare('SELECT id FROM comments WHERE id = ? AND post_id = ?');
        $checkStmt->execute([$commentId, $postId]);
        if ($checkStmt->fetch()) {
            $pdo->prepare('DELETE FROM likes WHERE comment_id = ?')->execute([$commentId]);
            $pdo->prepare('DELETE FROM comments WHERE id = ?')->execute([$commentId]);
        }
        header('Location: /admin/post_comments.php?post_id=' . $postId);
        exit;
    }
}

$commentsStmt = $pdo->prepare(
    'SELECT comments.id, comments.body, comments.created_at, users.name AS author_name
     FROM comments
     JOIN users ON comments.user_id = users.id
     WHERE comments.post_id = ?
     ORDER BY comments.created_at DESC'
);
$commentsStmt->execute([$postId]);
$comments = $commentsStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<h1>Комментарии к посту: <?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></h1>

<p><a href="/admin/posts.php">← К списку постов</a></p>

<div class="card">
    <div class="admin-table-wrapper">
    <table class="admin-table">
        <thead>
        <tr>
            <th style="text-align:left; padding: 4px;">ID</th>
            <th style="text-align:left; padding: 4px;">Автор</th>
            <th style="text-align:left; padding: 4px;">Дата</th>
            <th style="text-align:left; padding: 4px;">Текст</th>
            <th style="text-align:left; padding: 4px;">Действия</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($comments)): ?>
            <tr>
                <td colspan="5" style="padding: 12px;">Нет комментариев к этому посту.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($comments as $comment): ?>
            <tr>
                <td style="padding: 4px;"><?= (int)$comment['id'] ?></td>
                <td style="padding: 4px;"><?= htmlspecialchars($comment['author_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td style="padding: 4px;"><?= htmlspecialchars($comment['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                <td style="padding: 4px; max-width: 320px;"><?= nl2br(htmlspecialchars($comment['body'], ENT_QUOTES, 'UTF-8')) ?></td>
                <td style="padding: 4px;">
                    <a class="btn btn-outline" href="/admin/post_comments.php?post_id=<?= $postId ?>&delete=<?= (int)$comment['id'] ?>" onclick="return confirm('Удалить комментарий?');">Удалить</a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
