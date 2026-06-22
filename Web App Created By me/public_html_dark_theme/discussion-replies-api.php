<?php
// ==============================================================================
// discussion-replies-api.php — Live replies inside a Tester Discussion thread
// GET  ?thread_id=ID[&since=TIMESTAMP] → fetch replies (poll for new ones)
// POST {thread_id, message}            → post a reply (login required)
// ==============================================================================
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store');
require_once 'config.php';

$pdo = getDB();
if (!$pdo) { echo json_encode(['status'=>'error','message'=>'DB error']); exit; }

$method = $_SERVER['REQUEST_METHOD'];

// ── GET: fetch replies for a thread (latest 100, or since a timestamp) ────────
if ($method === 'GET') {
    $threadId = isset($_GET['thread_id']) ? (int)$_GET['thread_id'] : 0;
    $since    = isset($_GET['since']) ? $_GET['since'] : null;

    if (!$threadId) {
        echo json_encode(['status'=>'error','message'=>'thread_id is required.']); exit;
    }

    if ($since) {
        $stmt = $pdo->prepare(
            'SELECT r.id, u.name, u.role, r.message, r.created_at
             FROM ThreadReplies r
             JOIN Users u ON u.id = r.user_id
             WHERE r.thread_id = ? AND r.created_at > ?
             ORDER BY r.created_at ASC
             LIMIT 50'
        );
        $stmt->execute([$threadId, $since]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT r.id, u.name, u.role, r.message, r.created_at
             FROM ThreadReplies r
             JOIN Users u ON u.id = r.user_id
             WHERE r.thread_id = ?
             ORDER BY r.created_at DESC
             LIMIT 100'
        );
        $stmt->execute([$threadId]);
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$since) $rows = array_reverse($rows); // oldest first for display

    echo json_encode(['status'=>'success', 'replies'=>$rows]);
    exit;
}

// ── POST: send a reply (must be logged in) ─────────────────────────────────────
if ($method === 'POST') {
    $user = requireLogin(); // returns user array or sends 401 JSON

    $input    = json_decode(file_get_contents('php://input'), true);
    $threadId = (int)($input['thread_id'] ?? $_POST['thread_id'] ?? 0);
    $msg      = trim($input['message'] ?? $_POST['message'] ?? '');

    if (!$threadId) {
        echo json_encode(['status'=>'error','message'=>'thread_id is required.']); exit;
    }
    if (empty($msg)) {
        echo json_encode(['status'=>'error','message'=>'Reply cannot be empty.']); exit;
    }
    if (mb_strlen($msg) > 2000) {
        echo json_encode(['status'=>'error','message'=>'Reply too long (max 2000 chars).']); exit;
    }

    // Make sure the thread actually exists
    $chk = $pdo->prepare('SELECT id FROM Threads WHERE id = ?');
    $chk->execute([$threadId]);
    if (!$chk->fetch()) {
        echo json_encode(['status'=>'error','message'=>'Discussion not found.']); exit;
    }

    $pdo->prepare(
        'INSERT INTO ThreadReplies (thread_id, user_id, message) VALUES (?, ?, ?)'
    )->execute([$threadId, $user['id'], $msg]);

    $id = $pdo->lastInsertId();

    // Update last_seen
    $pdo->prepare('UPDATE Users SET last_seen = NOW() WHERE id = ?')->execute([$user['id']]);

    echo json_encode([
        'status'  => 'success',
        'reply' => [
            'id'         => $id,
            'name'       => $user['name'],
            'role'       => $user['role'],
            'message'    => $msg,
            'created_at' => date('Y-m-d H:i:s')
        ]
    ]);
    exit;
}

echo json_encode(['status'=>'error','message'=>'Method not allowed.']);
