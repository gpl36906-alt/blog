<?php

declare(strict_types=1);

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/auth.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare(
    'SELECT posts.*, users.name AS author_name
     FROM posts
     JOIN users ON posts.user_id = users.id
     WHERE posts.id = ?'
);
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    echo 'Пост не найден.';
    exit;
}

$commentsStmt = $pdo->prepare(
    'SELECT comments.*, users.name AS author_name,
            COALESCE(l.cnt, 0) AS likes_count
     FROM comments
     JOIN users ON comments.user_id = users.id
     LEFT JOIN (
         SELECT comment_id, COUNT(*) AS cnt
         FROM likes
         WHERE comment_id IS NOT NULL
         GROUP BY comment_id
     ) AS l ON comments.id = l.comment_id
     WHERE comments.post_id = ?
     ORDER BY comments.created_at ASC'
);
$commentsStmt->execute([$id]);
$comments = $commentsStmt->fetchAll();

$likesStmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM likes WHERE post_id = ?');
$likesStmt->execute([$id]);
$postLikes = (int)$likesStmt->fetch()['cnt'];

$user = current_user();
$isAdmin = $user && (($user['role'] ?? 'user') === 'admin');

$pageTitle = $post['title'] . ' — Блог';
$pageClass = 'page-post';

require __DIR__ . '/includes/header.php';
?>

<article class="card">
    <h1 class="card-title"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></h1>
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
        <div class="card-text">
            <?= nl2br(htmlspecialchars($post['content'], ENT_QUOTES, 'UTF-8')) ?>
        </div>
    </div>
    <button class="like-btn" id="post-like-btn" data-post-id="<?= (int)$post['id'] ?>">
        ❤ <span id="post-like-count"><?= $postLikes ?></span>
    </button>
</article>

<section class="card">
    <h2>Комментарии</h2>

    <div id="comments-list">
        <?php foreach ($comments as $comment): ?>
            <div class="comment" data-comment-id="<?= (int)$comment['id'] ?>">
                <div class="comment-meta">
                    <?= htmlspecialchars($comment['author_name'], ENT_QUOTES, 'UTF-8') ?> ·
                    <?= htmlspecialchars($comment['created_at'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div class="comment-body">
                    <?= nl2br(htmlspecialchars($comment['body'], ENT_QUOTES, 'UTF-8')) ?>
                </div>
                <div class="comment-actions">
                    <button class="like-btn comment-like-btn" data-comment-id="<?= (int)$comment['id'] ?>">
                        ❤ <span class="comment-like-count"><?= (int)($comment['likes_count'] ?? 0) ?></span>
                    </button>
                    <?php if ($isAdmin): ?>
                        <button
                            type="button"
                            class="btn btn-outline comment-delete-btn"
                            data-comment-id="<?= (int)$comment['id'] ?>"
                        >
                            Удалить
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($user): ?>
        <form id="comment-form">
            <label>
                Ваш комментарий
                <textarea name="body" required></textarea>
            </label>
            <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
            <button class="btn" type="submit">Отправить</button>
            <div id="comment-error" class="error" style="display:none;"></div>
        </form>
    <?php else: ?>
        <p>Чтобы оставить комментарий, войдите.</p>
    <?php endif; ?>
</section>

<script>
const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('comment-form');
    const list = document.getElementById('comments-list');
    const errorEl = document.getElementById('comment-error');

    if (form) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            errorEl.style.display = 'none';
            const formData = new FormData(form);
            try {
                const res = await fetch('/api/add_comment.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Ошибка при добавлении комментария');
                }
                const div = document.createElement('div');
                div.className = 'comment';
                div.dataset.commentId = data.comment.id;
                div.innerHTML = `
                    <div class="comment-meta">
                        ${data.comment.author_name} · ${data.comment.created_at}
                    </div>
                    <div class="comment-body">${data.comment.body}</div>
                    <div class="comment-actions">
                        <button class="like-btn comment-like-btn" data-comment-id="${data.comment.id}">
                            ❤ <span class="comment-like-count">0</span>
                        </button>
                        ${IS_ADMIN ? `
                            <button
                                type="button"
                                class="btn btn-outline comment-delete-btn"
                                data-comment-id="${data.comment.id}"
                            >
                                Удалить
                            </button>
                        ` : ''}
                    </div>
                `;
                list.appendChild(div);
                form.reset();
            } catch (err) {
                errorEl.textContent = err.message;
                errorEl.style.display = 'block';
            }
        });
    }

    const postLikeBtn = document.getElementById('post-like-btn');
    if (postLikeBtn) {
        postLikeBtn.addEventListener('click', async () => {
            const postId = postLikeBtn.dataset.postId;
            try {
                const res = await fetch('/api/toggle_like.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'post_id=' + encodeURIComponent(postId)
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Ошибка при лайке');
                }
                document.getElementById('post-like-count').textContent = data.likes;
            } catch (err) {
                alert(err.message);
            }
        });
    }

    document.querySelectorAll('.comment-like-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const commentId = btn.dataset.commentId;
            try {
                const res = await fetch('/api/toggle_like.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'comment_id=' + encodeURIComponent(commentId)
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Ошибка при лайке');
                }
                const countEl = btn.querySelector('.comment-like-count');
                if (countEl) {
                    countEl.textContent = data.likes;
                }
            } catch (err) {
                alert(err.message);
            }
        });
    });

    const commentsList = document.getElementById('comments-list');
    if (commentsList && IS_ADMIN) {
        commentsList.addEventListener('click', async (e) => {
            const btn = e.target.closest('.comment-delete-btn');
            if (!btn) return;
            const commentId = btn.dataset.commentId;
            if (!commentId) return;
            if (!confirm('Удалить комментарий?')) {
                return;
            }
            try {
                const res = await fetch('/api/delete_comment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'comment_id=' + encodeURIComponent(commentId)
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Ошибка при удалении комментария');
                }
                const commentEl = btn.closest('.comment');
                if (commentEl) {
                    commentEl.remove();
                }
            } catch (err) {
                alert(err.message);
            }
        });
    }
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

