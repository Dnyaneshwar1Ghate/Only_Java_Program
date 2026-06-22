<?php
// ==============================================================================
// DATABASE CONFIGURATION - HOSTINGER
// ==============================================================================
// ⚠️  Set your Hostinger DB password below (get it from hPanel → Databases)
// ==============================================================================
$host    = 'localhost';
$db      = 'u939956862_dgtechqa';
$user    = 'u939956862_register';
$pass    = 'Dghate@000#';   // <-- REPLACE with your actual Hostinger DB password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

function getDB() {
    global $dsn, $user, $pass, $options;
    try {
        return new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        // Uncomment next line temporarily to debug connection issues:
        // error_log('DB connect failed: ' . $e->getMessage());
        return null;
    }
}

function sendJSON($status, $message, $data = null) {
    // Discard any accidental output that would break JSON
    if (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    $r = ['status' => $status, 'message' => $message];
    if ($data !== null) $r = array_merge($r, (array)$data);
    echo json_encode($r);
    exit;
}

function requireLogin() {
    // Guard: only start session if one isn't already active
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['logged_in'])) {
        sendJSON('error', 'Not logged in');
    }
    return [
        'id'    => $_SESSION['user_id'],
        'name'  => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'role'  => $_SESSION['user_role'],
    ];
}
