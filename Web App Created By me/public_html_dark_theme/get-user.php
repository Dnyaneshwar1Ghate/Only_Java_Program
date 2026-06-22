<?php
session_start();
header('Content-Type: application/json');
require_once 'config.php';

if (empty($_SESSION['logged_in'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

// Refresh last_seen on every page load (active tester tracking)
$pdo = getDB();
if ($pdo) {
    $pdo->prepare('UPDATE Users SET last_seen = NOW() WHERE id = ?')
        ->execute([$_SESSION['user_id']]);
}

echo json_encode([
    'status' => 'success',
    'user'   => [
        'id'    => $_SESSION['user_id'],
        'name'  => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'role'  => $_SESSION['user_role'],
    ]
]);
