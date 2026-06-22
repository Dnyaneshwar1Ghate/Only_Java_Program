<?php
// ==============================================================================
// discussions-api.php — Tester Discussions: list & create threads from MySQL
// GET  [?category=Selenium]  → list threads (with author name + live reply count)
// POST {title, category, body} → create a new thread (login required)
// ==============================================================================
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store');
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = getDB();
if (!$pdo) sendJSON('error', 'Database connection failed. Check config.php password.');

// ── GET: list threads, newest activity first ──────────────────────────────────
if ($method === 'GET') {
    $category = trim($_GET['category'] ?? '');

    $sql = 'SELECT t.id, t.title, t.body, t.category, t.created_at,
                   u.name AS author, u.role AS author_role,
                   (SELECT COUNT(*) FROM ThreadReplies r WHERE r.thread_id = t.id) AS reply_count,
                   COALESCE(
                       (SELECT MAX(r2.created_at) FROM ThreadReplies r2 WHERE r2.thread_id = t.id),
                       t.created_at
                   ) AS last_activity
            FROM Threads t
            JOIN Users u ON u.id = t.user_id';

    $params = [];
    if ($category !== '' && strtolower($category) !== 'all') {
        $sql .= ' WHERE t.category = ?';
        $params[] = $category;
    }
    $sql .= ' ORDER BY last_activity DESC LIMIT 100';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    sendJSON('success', 'OK', ['threads' => $stmt->fetchAll()]);
}

// ── POST: create a new thread (must be logged in) ──────────────────────────────
if ($method === 'POST') {
    $user = requireLogin();

    $title    = trim($_POST['title']    ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $body     = trim($_POST['body']     ?? '');

    if (empty($title)) sendJSON('error', 'Title is required.');
    if (empty($body))  sendJSON('error', 'Message is required.');
    if (mb_strlen($title) > 255) sendJSON('error', 'Title is too long (max 255 chars).');
    if (empty($category)) $category = 'General';

    $ins = $pdo->prepare(
        'INSERT INTO Threads (user_id, title, category, body) VALUES (?, ?, ?, ?)'
    );
    $ins->execute([$user['id'], $title, $category, $body]);
    $threadId = $pdo->lastInsertId();

    // Keep last_seen fresh (active tester tracking)
    $pdo->prepare('UPDATE Users SET last_seen = NOW() WHERE id = ?')->execute([$user['id']]);

    sendJSON('success', 'Discussion posted!', [
        'thread' => [
            'id'           => $threadId,
            'title'        => $title,
            'body'         => $body,
            'category'     => $category,
            'author'       => $user['name'],
            'author_role'  => $user['role'],
            'reply_count'  => 0,
            'created_at'   => date('Y-m-d H:i:s'),
            'last_activity'=> date('Y-m-d H:i:s'),
        ]
    ]);
}

sendJSON('error', 'Method not allowed.');
