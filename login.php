<?php

declare(strict_types=1);

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/auth.php';

$pageTitle = 'Вход — Блог';
$pageClass = 'page-auth page-login';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Некорректный email.';
    }
    if ($password === '') {
        $errors[] = 'Пароль обязателен.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Неверный email или пароль.';
        } else {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];
            header('Location: /index.php');
            exit;
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<h1>Вход</h1>

<?php if (isset($_GET['registered'])): ?>
    <div class="card">
        <div class="success">Регистрация прошла успешно. Теперь вы можете войти.</div>
    </div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="card">
        <?php foreach ($errors as $e): ?>
            <div class="error"><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <form method="post" action="/login.php">
        <label>
            Email
            <input type="email" name="email" value="<?= isset($email) ? htmlspecialchars($email, ENT_QUOTES, 'UTF-8') : '' ?>" required>
        </label>
        <label>
            Пароль
            <input type="password" name="password" required>
        </label>
        <button class="btn" type="submit">Войти</button>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

