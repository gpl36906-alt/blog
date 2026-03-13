<?php

declare(strict_types=1);

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/auth.php';

$pageTitle = 'Лента постов — Блог';
$pageClass = 'page-home';

$perPage = 5;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$totalStmt = $pdo->query('SELECT COUNT(*) AS cnt FROM posts');
$total = (int)$totalStmt->fetch()['cnt'];
$pages = $total > 0 ? (int)ceil($total / $perPage) : 1;

$stmt = $pdo->prepare(
    'SELECT posts.*, users.name AS author_name
     FROM posts
     JOIN users ON posts.user_id = users.id
     ORDER BY posts.created_at DESC
     LIMIT :limit OFFSET :offset'
);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<h1>Лента постов</h1>

<?php if (!$posts): ?>
    <p>Постов пока нет.</p>
<?php endif; ?>

<?php foreach ($posts as $post): ?>
    <article class="card">
        <h2 class="card-title">
            <a href="/post.php?id=<?= (int)$post['id'] ?>">
                <?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>
            </a>
        </h2>
        <div class="card-meta">
            Автор: <?= htmlspecialchars($post['author_name'], ENT_QUOTES, 'UTF-8') ?> ·
            <?= htmlspecialchars($post['created_at'], ENT_QUOTES, 'UTF-8') ?>
        </div>

        <div class="post-layout">
            <?php if (!empty($post['image_path'])): ?>
                <div class="post-image">
                    <img src="<?= htmlspecialchars($post['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                </div>
            <?php endif; ?>
            <p class="card-text">
                <?php
                $preview = mb_substr($post['content'], 0, 200);
                echo nl2br(htmlspecialchars($preview, ENT_QUOTES, 'UTF-8'));
                if (mb_strlen($post['content']) > 200) {
                    echo '...';
                }
                ?>
            </p>
        </div>
        <a class="btn btn-outline" href="/post.php?id=<?= (int)$post['id'] ?>">Читать далее</a>
    </article>
<?php endforeach; ?>

<?php if ($pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?>">« Назад</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <?php if ($i === $page): ?>
                <span class="active"><?= $i ?></span>
            <?php else: ?>
                <a href="?page=<?= $i ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $pages): ?>
            <a href="?page=<?= $page + 1 ?>">Вперёд »</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

