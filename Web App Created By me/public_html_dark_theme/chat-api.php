<?php
// ==============================================================================
// chat-api.php — Live community chat for the home page
// GET  ?since=TIMESTAMP  → fetch messages newer than timestamp (poll)
// POST {message}         → post a new message (login required)
// ==============================================================================
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store');
require_once 'config.php';

$pdo = getDB();
if (!$pdo) { echo json_encode(['status'=>'error','message'=>'DB error']); exit; }

$method = $_SERVER['REQUEST_METHOD'];

// ── GET: fetch recent messages (latest 30, or since a timestamp) ──────────────
if ($method === 'GET') {
    $since = isset($_GET['since']) ? $_GET['since'] : null;

    if ($since) {
        $stmt = $pdo->prepare(
            'SELECT c.id, u.name, c.message, c.created_at
             FROM ChatMessages c
             JOIN Users u ON u.id = c.user_id
             WHERE c.created_at > ?
             ORDER BY c.created_at ASC
             LIMIT 50'
        );
        $stmt->execute([$since]);
    } else {
        $stmt = $pdo->query(
            'SELECT c.id, u.name, c.message, c.created_at
             FROM ChatMessages c
             JOIN Users u ON u.id = c.user_id
             ORDER BY c.created_at DESC
             LIMIT 30'
        );
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$since) $rows = array_reverse($rows); // oldest first for display

    echo json_encode(['status'=>'success', 'messages'=>$rows]);
    exit;
}

// ── POST: send a message (must be logged in) ──────────────────────────────────
if ($method === 'POST') {
    $user = requireLogin(); // returns user array or sends 401 JSON

    $input = json_decode(file_get_contents('php://input'), true);
    $msg   = trim($input['message'] ?? $_POST['message'] ?? '');

    if (empty($msg)) {
        echo json_encode(['status'=>'error','message'=>'Message cannot be empty.']); exit;
    }
    if (mb_strlen($msg) > 500) {
        echo json_encode(['status'=>'error','message'=>'Message too long (max 500 chars).']); exit;
    }

    $pdo->prepare(
        'INSERT INTO ChatMessages (user_id, message) VALUES (?, ?)'
    )->execute([$user['id'], $msg]);

    $id = $pdo->lastInsertId();

    // Update last_seen
    $pdo->prepare('UPDATE Users SET last_seen = NOW() WHERE id = ?')->execute([$user['id']]);

    echo json_encode([
        'status'  => 'success',
        'message' => [
            'id'         => $id,
            'name'       => $user['name'],
            'message'    => $msg,
            'created_at' => date('Y-m-d H:i:s')
        ]
    ]);
    exit;
}

echo json_encode(['status'=>'error','message'=>'Method not allowed.']);
