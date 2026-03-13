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
$body = trim($_POST['body'] ?? '');

if ($postId <= 0 || $body === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Заполните все поля']);
    exit;
}

$stmt = $pdo->prepare('SELECT id FROM posts WHERE id = ?');
$stmt->execute([$postId]);
if (!$stmt->fetch()) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Пост не найден']);
    exit;
}

$stmt = $pdo->prepare('INSERT INTO comments (post_id, user_id, body) VALUES (?, ?, ?)');
$stmt->execute([$postId, $user['id'], $body]);

$commentId = (int)$pdo->lastInsertId();
$commentStmt = $pdo->prepare(
    'SELECT comments.*, users.name AS author_name
     FROM comments
     JOIN users ON comments.user_id = users.id
     WHERE comments.id = ?'
);
$commentStmt->execute([$commentId]);
$comment = $commentStmt->fetch();

echo json_encode([
    'success' => true,
    'comment' => [
        'id' => $comment['id'],
        'author_name' => htmlspecialchars($comment['author_name'], ENT_QUOTES, 'UTF-8'),
        'created_at' => $comment['created_at'],
        'body' => nl2br(htmlspecialchars($comment['body'], ENT_QUOTES, 'UTF-8')),
    ]
]);

