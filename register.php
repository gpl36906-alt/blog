<?php

declare(strict_types=1);

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/auth.php';

$pageTitle = 'Регистрация — Блог';
$pageClass = 'page-auth page-register';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($name === '') {
        $errors[] = 'Имя обязательно.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Некорректный email.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Пароль должен быть не менее 6 символов.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Пароли должны совпадать.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Пользователь с таким email уже существует.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, $hash]);
            header('Location: /login.php?registered=1');
            exit;
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<h1>Регистрация</h1>

<?php if ($errors): ?>
    <div class="card">
        <?php foreach ($errors as $e): ?>
            <div class="error"><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <form method="post" action="/register.php">
        <label>
            Имя
            <input type="text" name="name" value="<?= isset($name) ? htmlspecialchars($name, ENT_QUOTES, 'UTF-8') : '' ?>" required>
        </label>
        <label>
            Email
            <input type="email" name="email" value="<?= isset($email) ? htmlspecialchars($email, ENT_QUOTES, 'UTF-8') : '' ?>" required>
        </label>
        <label>
            Пароль
            <input type="password" name="password" required>
        </label>
        <label>
            Подтверждение пароля
            <input type="password" name="password_confirm" required>
        </label>
        <button class="btn" type="submit">Зарегистрироваться</button>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

