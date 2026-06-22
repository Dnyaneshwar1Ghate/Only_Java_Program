<?php
// ==============================================================================
// blogs-api.php — Save & fetch blog posts from MySQL
// ==============================================================================
// session_start is handled inside requireLogin() in config.php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = getDB();
if (!$pdo) sendJSON('error', 'Database connection failed. Check config.php password.');

// GET — fetch all public blogs (no login required — shown on dashboard & blogs page)
if ($method === 'GET') {
    $stmt = $pdo->query(
        'SELECT b.id, b.title, b.category, b.content, b.tags, b.created_at,
                u.name AS author, u.role AS author_role
         FROM Blogs b
         JOIN Users u ON u.id = b.user_id
         WHERE b.status = "public"
         ORDER BY b.created_at DESC
         LIMIT 100'
    );
    sendJSON('success', 'OK', ['blogs' => $stmt->fetchAll()]);
}

// POST — submit a new blog (must be logged in)
if ($method === 'POST') {
    $user = requireLogin();

    $title    = trim($_POST['title']    ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $content  = trim($_POST['content']  ?? '');
    $tags     = trim($_POST['tags']     ?? '');

    if (empty($title))   sendJSON('error', 'Title is required.');
    if (empty($content)) sendJSON('error', 'Content is required.');

    $ins = $pdo->prepare(
        'INSERT INTO Blogs (user_id, title, category, content, tags, status)
         VALUES (?, ?, ?, ?, ?, "public")'
    );
    $ins->execute([$user['id'], $title, $category, $content, $tags]);
    $blogId = $pdo->lastInsertId();

    // Log to ActivityFeed so it shows on dashboard
    $pdo->prepare(
        'INSERT INTO ActivityFeed (user_id, type, label, ref_id) VALUES (?, "blog", ?, ?)'
    )->execute([$user['id'], 'Published blog: ' . $title, $blogId]);

    sendJSON('success', 'Blog published!', ['blog_id' => $blogId]);
}

sendJSON('error', 'Method not allowed.');
