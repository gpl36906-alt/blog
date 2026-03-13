<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/auth.php';

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Метод не поддерживается']);
    exit;
}

$postId = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
$commentId = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;

if (($postId <= 0 && $commentId <= 0) || ($postId > 0 && $commentId > 0)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Неверные данные для лайка']);
    exit;
}

if ($postId > 0) {
    $stmt = $pdo->prepare('SELECT id FROM posts WHERE id = ?');
    $stmt->execute([$postId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Пост не найден']);
        exit;
    }

    $checkStmt = $pdo->prepare('SELECT id FROM likes WHERE user_id = ? AND post_id = ? AND comment_id IS NULL');
    $checkStmt->execute([$user['id'], $postId]);
    $existing = $checkStmt->fetch();

    if ($existing) {
        $delStmt = $pdo->prepare('DELETE FROM likes WHERE id = ?');
        $delStmt->execute([$existing['id']]);
    } else {
        $insStmt = $pdo->prepare('INSERT INTO likes (user_id, post_id) VALUES (?, ?)');
        $insStmt->execute([$user['id'], $postId]);
    }

    $likesStmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM likes WHERE post_id = ?');
    $likesStmt->execute([$postId]);
    $likes = (int)$likesStmt->fetch()['cnt'];
} else {
    $stmt = $pdo->prepare('SELECT id FROM comments WHERE id = ?');
    $stmt->execute([$commentId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Комментарий не найден']);
        exit;
    }

    $checkStmt = $pdo->prepare('SELECT id FROM likes WHERE user_id = ? AND comment_id = ? AND post_id IS NULL');
    $checkStmt->execute([$user['id'], $commentId]);
    $existing = $checkStmt->fetch();

    if ($existing) {
        $delStmt = $pdo->prepare('DELETE FROM likes WHERE id = ?');
        $delStmt->execute([$existing['id']]);
    } else {
        $insStmt = $pdo->prepare('INSERT INTO likes (user_id, comment_id) VALUES (?, ?)');
        $insStmt->execute([$user['id'], $commentId]);
    }

    $likesStmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM likes WHERE comment_id = ?');
    $likesStmt->execute([$commentId]);
    $likes = (int)$likesStmt->fetch()['cnt'];
}

echo json_encode([
    'success' => true,
    'likes' => $likes,
]);

