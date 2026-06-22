<?php
// ==============================================================================
// debug-api.php — Connection & session tester
// ⚠️  DELETE THIS FILE after you confirm everything works!
// Visit: https://yourdomain.com/debug-api.php
// ==============================================================================
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

$out = [];

// 1. Session check
$out['session_logged_in'] = !empty($_SESSION['logged_in']);
$out['session_user_id']   = $_SESSION['user_id'] ?? null;
$out['session_user_name'] = $_SESSION['user_name'] ?? null;

// 2. DB connection
$pdo = getDB();
$out['db_connected'] = ($pdo !== null);

if ($pdo) {
    // 3. Table row counts
    foreach (['Users','Blogs','InterviewQuestions','ActivityFeed'] as $tbl) {
        try {
            $out['count_' . $tbl] = (int) $pdo->query("SELECT COUNT(*) FROM `$tbl`")->fetchColumn();
        } catch (Exception $e) {
            $out['count_' . $tbl] = 'ERROR: ' . $e->getMessage();
        }
    }
} else {
    $out['db_error'] = 'PDO returned null — check $pass in config.php';
}

echo json_encode($out, JSON_PRETTY_PRINT);
