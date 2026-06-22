<?php
// ==============================================================================
// jobs-api.php — Save, fetch, apply & track community-posted jobs
// ==============================================================================
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = getDB();
if (!$pdo) sendJSON('error', 'Database connection failed. Check config.php password.');

// ── GET — fetch all active jobs with their apply counts ──────────────────────
if ($method === 'GET') {
    $action = trim($_GET['action'] ?? '');

    // GET ?action=applicants&job_id=X  — who applied to a specific job
    if ($action === 'applicants') {
        $jobId = intval($_GET['job_id'] ?? 0);
        if (!$jobId) sendJSON('error', 'job_id required.');

        $stmt = $pdo->prepare(
            'SELECT u.name, u.role, ja.created_at AS applied_at
             FROM JobApplications ja
             JOIN Users u ON u.id = ja.user_id
             WHERE ja.ref_job_id = ?
             ORDER BY ja.created_at DESC'
        );
        $stmt->execute([$jobId]);
        sendJSON('success', 'OK', ['applicants' => $stmt->fetchAll()]);
    }

    // Default GET — list jobs with apply_count
    $stmt = $pdo->query(
        'SELECT j.id, j.title, j.company, j.location, j.job_type, j.experience,
                j.description, j.created_at,
                u.name AS posted_by, u.role AS poster_role,
                (SELECT COUNT(*) FROM JobApplications ja WHERE ja.ref_job_id = j.id) AS apply_count
         FROM Jobs j
         JOIN Users u ON u.id = j.user_id
         WHERE j.status = "active"
         ORDER BY j.created_at DESC
         LIMIT 50'
    );
    sendJSON('success', 'OK', ['jobs' => $stmt->fetchAll()]);
}

// ── POST — post a new job OR apply to an existing one ───────────────────────
if ($method === 'POST') {
    $user   = requireLogin();
    $action = trim($_POST['action'] ?? '');

    // POST action=apply — tester applies to a job
    if ($action === 'apply') {
        $jobId    = intval($_POST['job_id'] ?? 0);
        $jobTitle = trim($_POST['job_title'] ?? '');
        $company  = trim($_POST['company']   ?? '');
        $location = trim($_POST['location']  ?? '');

        if (!$jobId) sendJSON('error', 'job_id required.');

        // Prevent duplicate apply
        $check = $pdo->prepare('SELECT id FROM JobApplications WHERE user_id = ? AND ref_job_id = ?');
        $check->execute([$user['id'], $jobId]);
        if ($check->fetch()) sendJSON('error', 'already_applied');

        // Insert application (uses ref_job_id to link back to Jobs table)
        $pdo->prepare(
            'INSERT INTO JobApplications (user_id, job_title, company, location, ref_job_id, status)
             VALUES (?, ?, ?, ?, ?, "applied")'
        )->execute([$user['id'], $jobTitle, $company, $location, $jobId]);

        // Log to ActivityFeed
        $pdo->prepare(
            'INSERT INTO ActivityFeed (user_id, type, label, ref_id) VALUES (?, "job_apply", ?, ?)'
        )->execute([$user['id'], 'Applied to: ' . $jobTitle . ($company ? ' at ' . $company : ''), $jobId]);

        // Return updated apply_count
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM JobApplications WHERE ref_job_id = ?');
        $cnt->execute([$jobId]);
        sendJSON('success', 'Applied!', ['apply_count' => (int)$cnt->fetchColumn()]);
    }

    // Default POST — post a new job
    $title       = trim($_POST['title']       ?? '');
    $company     = trim($_POST['company']     ?? '');
    $location    = trim($_POST['location']    ?? '');
    $job_type    = trim($_POST['job_type']    ?? 'Remote');
    $experience  = trim($_POST['experience']  ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($title)) sendJSON('error', 'Job title is required.');

    $ins = $pdo->prepare(
        'INSERT INTO Jobs (user_id, title, company, location, job_type, experience, description, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, "active")'
    );
    $ins->execute([$user['id'], $title, $company, $location, $job_type, $experience, $description]);
    $jobId = $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO ActivityFeed (user_id, type, label, ref_id) VALUES (?, "job_view", ?, ?)'
    )->execute([$user['id'], 'Shared job: ' . $title . ($company ? ' at ' . $company : ''), $jobId]);

    sendJSON('success', 'Job posted!', ['job_id' => $jobId]);
}

sendJSON('error', 'Method not allowed.');
