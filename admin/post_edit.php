<?php
declare(strict_types=1);

require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/auth.php';
require_admin();
$pageTitle = 'Админка — Редактор поста — Блог';
$pageClass = 'page-admin';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editing = $id > 0;
$errors = [];
$post = null;

if ($editing) {
    $stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $post = $stmt->fetch();
    if (!$post) {
        http_response_code(404);
        echo 'Пост не найден';
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($title === '') {
        $errors[] = 'Заголовок обязателен.';
    }
    if ($content === '') {
        $errors[] = 'Текст обязателен.';
    }

    $imagePath = $post['image_path'] ?? null;

    if (!empty($_FILES['image']['name'])) {
        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $filename = time() . '_' . basename($_FILES['image']['name']);
        $target = $uploadDir . $filename;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $imagePath = '/uploads/' . $filename;
        } else {
            $errors[] = 'Не удалось загрузить файл.';
        }
    }

    if (empty($errors)) {
        if ($editing) {
            $stmt = $pdo->prepare('UPDATE posts SET title = ?, content = ?, image_path = ? WHERE id = ?');
            $stmt->execute([$title, $content, $imagePath, $id]);
        } else {
            $user = current_user();
            $stmt = $pdo->prepare('INSERT INTO posts (user_id, title, content, image_path) VALUES (?, ?, ?, ?)');
            $stmt->execute([$user['id'], $title, $content, $imagePath]);
        }
        header('Location: /admin/posts.php');
        exit;
    }
}
require __DIR__ . '/../includes/header.php';
?>
<h1><?= $editing ? 'Редактировать пост' : 'Добавить пост' ?></h1>

<?php if ($errors): ?>
    <div class="card">
        <?php foreach ($errors as $e): ?>
            <div class="error"><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <form method="post" enctype="multipart/form-data">
        <label>
            Заголовок
            <input type="text" name="title" value="<?= htmlspecialchars($post['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
        </label>
        <label>
            Текст
            <textarea name="content" required><?= htmlspecialchars($post['content'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </label>
        <label>
            Картинка
            <input type="file" name="image" accept="image/*">
        </label>
        <?php if (!empty($post['image_path'])): ?>
            <p>Текущая картинка: <img src="<?= htmlspecialchars($post['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="" style="max-width: 150px;"></p>
        <?php endif; ?>
        <button class="btn" type="submit">Сохранить</button>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

