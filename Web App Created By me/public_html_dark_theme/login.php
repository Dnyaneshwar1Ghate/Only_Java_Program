<?php
session_start();
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJSON('error', 'Invalid request method.');

// ── reCAPTCHA v2 verification ─────────────────────────────────────────────────
$recaptchaSecret   = '6Ld-aC0tAAAAANhA2xCCINBasLJRpoUK1Er24Nu5';   // ← replace with your secret key
$recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';

if (empty($recaptchaResponse)) {
    sendJSON('error', 'CAPTCHA verification is required.');
}

$verifyUrl = 'https://www.google.com/recaptcha/api/siteverify';
$verifyData = http_build_query([
    'secret'   => $recaptchaSecret,
    'response' => $recaptchaResponse,
    'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
]);
$verifyOptions = [
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => $verifyData,
        'timeout' => 5
    ]
];
$verifyResult = file_get_contents($verifyUrl, false, stream_context_create($verifyOptions));
$verifyJson   = $verifyResult ? json_decode($verifyResult, true) : null;

if (!$verifyJson || !$verifyJson['success']) {
    sendJSON('error', 'CAPTCHA verification failed. Please try again.');
}
// ─────────────────────────────────────────────────────────────────────────────

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) sendJSON('error', 'Email and password are required.');

$pdo = getDB();
if (!$pdo) sendJSON('error', 'Database connection failed. Check config.php.');

$stmt = $pdo->prepare('SELECT * FROM Users WHERE email = ?');
$stmt->execute([$email]);
$row = $stmt->fetch();

if ($row && password_verify($password, $row['password'])) {
    $_SESSION['logged_in']  = true;
    $_SESSION['user_id']    = $row['id'];
    $_SESSION['user_name']  = $row['name'];
    $_SESSION['user_email'] = $row['email'];
    $_SESSION['user_role']  = $row['role'];

    // Update last_seen
    $pdo->prepare('UPDATE Users SET last_seen = NOW() WHERE id = ?')->execute([$row['id']]);

    // Log login activity
    $pdo->prepare('INSERT INTO ActivityFeed (user_id, type, label) VALUES (?, "login", ?)')
        ->execute([$row['id'], 'Logged in to DGTechQA']);

    sendJSON('success', 'Login successful!');
} else {
    sendJSON('error', 'Invalid email or password.');
}
