<?php
// ==============================================================================
// interviews-api.php — Save & fetch interview questions from MySQL
// ==============================================================================
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = getDB();
if (!$pdo) sendJSON('error', 'Database connection failed. Check config.php password.');

// GET — fetch all public questions (no login required)
if ($method === 'GET') {
    $category = trim($_GET['category'] ?? '');
    $sql = 'SELECT iq.id, iq.question, iq.answer, iq.category, iq.difficulty, iq.created_at,
                   u.name AS author, u.role AS author_role
            FROM InterviewQuestions iq
            JOIN Users u ON u.id = iq.user_id
            WHERE iq.status = "public"';
    $params = [];
    if ($category) { $sql .= ' AND iq.category = ?'; $params[] = $category; }
    $sql .= ' ORDER BY iq.created_at DESC LIMIT 200';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    sendJSON('success', 'OK', ['questions' => $stmt->fetchAll()]);
}

// POST — submit a question (must be logged in)
if ($method === 'POST') {
    $user = requireLogin();

    $question   = trim($_POST['question']   ?? '');
    $answer     = trim($_POST['answer']     ?? '');
    $category   = trim($_POST['category']   ?? 'General');
    $difficulty = trim($_POST['difficulty'] ?? 'Beginner');

    if (empty($question)) sendJSON('error', 'Question is required.');
    if (empty($answer))   sendJSON('error', 'Answer is required.');

    $ins = $pdo->prepare(
        'INSERT INTO InterviewQuestions (user_id, question, answer, category, difficulty, status)
         VALUES (?, ?, ?, ?, ?, "public")'
    );
    $ins->execute([$user['id'], $question, $answer, $category, $difficulty]);
    $iqId = $pdo->lastInsertId();

    // Log to ActivityFeed so it shows on dashboard
    $pdo->prepare(
        'INSERT INTO ActivityFeed (user_id, type, label, ref_id) VALUES (?, "interview", ?, ?)'
    )->execute([$user['id'], 'Added interview Q: ' . mb_substr($question, 0, 80), $iqId]);

    sendJSON('success', 'Question submitted!', ['question_id' => $iqId]);
}

sendJSON('error', 'Method not allowed.');
