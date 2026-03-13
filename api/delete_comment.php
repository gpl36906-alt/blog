<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/auth.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Метод не поддерживается']);
    exit;
}

$commentId = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;

if ($commentId <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Комментарий не найден']);
    exit;
}

$stmt = $pdo->prepare('SELECT id FROM comments WHERE id = ?');
$stmt->execute([$commentId]);
if (!$stmt->fetch()) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Комментарий не найден']);
    exit;
}

$likesStmt = $pdo->prepare('DELETE FROM likes WHERE comment_id = ?');
$likesStmt->execute([$commentId]);

$delStmt = $pdo->prepare('DELETE FROM comments WHERE id = ?');
$delStmt->execute([$commentId]);

echo json_encode([
    'success' => true,
]);

