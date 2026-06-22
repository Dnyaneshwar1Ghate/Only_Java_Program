<?php
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON('error', 'Invalid request method.');
}

// ── reCAPTCHA v2 verification ─────────────────────────────────────────────────
$recaptchaSecret   = '6Ld-aC0tAAAAANhA2xCCINBasLJRpoUK1Er24Nu5';
$recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';

if (empty($recaptchaResponse)) {
    sendJSON('error', 'CAPTCHA verification is required.');
}

$verifyUrl  = 'https://www.google.com/recaptcha/api/siteverify';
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

$name     = trim($_POST['name']     ?? '');
$email    = trim($_POST['email']    ?? '');
$role     = trim($_POST['role']     ?? '');
$password = $_POST['password']      ?? '';

if (empty($name) || empty($email) || empty($role) || empty($password)) {
    sendJSON('error', 'All fields are required.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJSON('error', 'Invalid email format.');
}
if (strlen($password) < 6) {
    sendJSON('error', 'Password must be at least 6 characters.');
}

$pdo = getDB();
if (!$pdo) sendJSON('error', 'Database connection failed. Check config.php.');

// ── Confirm OTP was verified ──────────────────────────────────────────────────
$otpCheck = $pdo->prepare(
    'SELECT id FROM EmailOTP WHERE email = ? AND verified = 1 AND expires_at > NOW()'
);
$otpCheck->execute([$email]);
if (!$otpCheck->fetch()) {
    sendJSON('error', 'Email not verified. Please complete OTP verification first.');
}
// ─────────────────────────────────────────────────────────────────────────────

$check = $pdo->prepare('SELECT id FROM Users WHERE email = ?');
$check->execute([$email]);
if ($check->fetch()) {
    sendJSON('error', 'An account with this email already exists.');
}

$hash = password_hash($password, PASSWORD_BCRYPT);
$ins  = $pdo->prepare('INSERT INTO Users (name, email, role, password) VALUES (?, ?, ?, ?)');
$ins->execute([$name, $email, $role, $hash]);

// Clean up OTP record
$pdo->prepare('DELETE FROM EmailOTP WHERE email = ?')->execute([$email]);

sendJSON('success', 'Registration successful! Redirecting to login...');
