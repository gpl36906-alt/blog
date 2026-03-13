<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($pageTitle ?? 'Блог', ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/assets/styles.css">
</head>
<body class="<?= htmlspecialchars($pageClass ?? '', ENT_QUOTES, 'UTF-8') ?>">
<header class="site-header">
    <div class="container header-inner">
        <a href="/index.php" class="logo">Блог</a>
        <nav class="nav">
            <a href="/index.php">Главная</a>
            <?php if ($user): ?>
                <?php if (($user['role'] ?? 'user') === 'admin'): ?>
                    <a href="/admin/posts.php">Админ-панель</a>
                <?php endif; ?>
                <span class="nav-user">Привет, <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></span>
                <a href="/logout.php">Выйти</a>
            <?php else: ?>
                <a href="/login.php">Войти</a>
                <a href="/register.php">Регистрация</a>
            <?php endif; ?>
        </nav>
        <button class="burger" id="burger">&#9776;</button>
    </div>
</header>
<main class="container">
