<?php
// ==============================================================================
// activity-api.php — Log & fetch user activity feed
// ==============================================================================
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = getDB();
if (!$pdo) sendJSON('error', 'Database connection failed. Check config.php password.');

// GET — fetch current user's recent activity
if ($method === 'GET') {
    $user = requireLogin();
    $stmt = $pdo->prepare(
        'SELECT type, label, created_at FROM ActivityFeed
         WHERE user_id = ?
         ORDER BY created_at DESC LIMIT 20'
    );
    $stmt->execute([$user['id']]);
    sendJSON('success', 'OK', ['activity' => $stmt->fetchAll()]);
}

// POST — log a job view / apply / practice action
if ($method === 'POST') {
    $user  = requireLogin();
    $type  = trim($_POST['type']  ?? '');
    $label = trim($_POST['label'] ?? '');

    $allowed = ['job_view','job_apply','practice','blog','interview'];
    if (!in_array($type, $allowed) || empty($label)) sendJSON('error', 'Invalid activity type.');

    // For job events also save to JobApplications
    if (in_array($type, ['job_view','job_apply'])) {
        $title    = trim($_POST['job_title'] ?? $label);
        $company  = trim($_POST['company']   ?? '');
        $location = trim($_POST['location']  ?? '');
        $status   = $type === 'job_apply' ? 'applied' : 'viewed';

        $pdo->prepare(
            'INSERT INTO JobApplications (user_id, job_title, company, location, status)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$user['id'], $title, $company, $location, $status]);
    }

    $ref_id = intval($_POST['ref_id'] ?? 0) ?: null;
    $pdo->prepare(
        'INSERT INTO ActivityFeed (user_id, type, label, ref_id) VALUES (?, ?, ?, ?)'
    )->execute([$user['id'], $type, $label, $ref_id]);

    sendJSON('success', 'Activity logged.');
}

sendJSON('error', 'Method not allowed.');
