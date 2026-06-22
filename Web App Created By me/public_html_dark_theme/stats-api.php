<?php
// ==============================================================================
// stats-api.php — Real-time site-wide counts for status bar & dashboard
// Active tester = last_seen within 15 minutes
// ==============================================================================
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store');
require_once 'config.php';

$pdo = getDB();
if (!$pdo) {
    echo json_encode(['status' => 'error', 'message' => 'DB error']);
    exit;
}

// ------------------------------------------------------------------
// PERFORMANCE FIX (was: 8 separate queries = 8 DB round-trips per load)
// All counts are now fetched in a SINGLE query using subqueries.
// Also: "today" filters now use `created_at >= CURDATE()` instead of
// `DATE(created_at) = CURDATE()` — wrapping a column in a function
// makes the column non-sargable, so MySQL could not use the index on
// created_at and had to scan the whole table. A range comparison can
// use the index (see indexes added in database.sql).
// ------------------------------------------------------------------
$row = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM Users)                                              AS total_testers,
        (SELECT COUNT(*) FROM Users WHERE last_seen >= NOW() - INTERVAL 15 MINUTE) AS active_testers,
        (SELECT COUNT(*) FROM Blogs WHERE status = "public")                      AS total_blogs,
        (SELECT COUNT(*) FROM InterviewQuestions WHERE status = "public")         AS total_questions,
        (SELECT COUNT(*) FROM Jobs WHERE status = "active")                       AS total_jobs,
        (SELECT COUNT(*) FROM Threads)                                            AS total_threads,
        (SELECT COUNT(*) FROM ThreadReplies)                                      AS total_replies,
        (SELECT COUNT(*) FROM Blogs WHERE created_at >= CURDATE())                AS blogs_today,
        (SELECT COUNT(*) FROM InterviewQuestions WHERE created_at >= CURDATE())   AS questions_today,
        (SELECT COUNT(*) FROM Jobs WHERE created_at >= CURDATE())                 AS jobs_today,
        (SELECT COUNT(*) FROM Threads WHERE created_at >= CURDATE())              AS threads_today,
        (SELECT COUNT(*) FROM Users WHERE created_at >= CURDATE())                AS testers_today
    '
)->fetch();

$data = array_map('intval', $row);

echo json_encode(['status' => 'success'] + $data);
