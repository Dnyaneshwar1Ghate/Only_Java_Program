<?php
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJSON('error', 'Invalid request method.');

$email = trim($_POST['email'] ?? '');
$otp   = trim($_POST['otp']   ?? '');

if (empty($email) || empty($otp)) {
    sendJSON('error', 'Email and OTP are required.');
}

$pdo = getDB();
if (!$pdo) sendJSON('error', 'Database connection failed.');

$stmt = $pdo->prepare(
    'SELECT id FROM EmailOTP WHERE email = ? AND otp = ? AND expires_at > NOW() AND verified = 0'
);
$stmt->execute([$email, $otp]);
$row = $stmt->fetch();

if (!$row) {
    sendJSON('error', 'Invalid or expired code. Please try again.');
}

// Mark as verified
$pdo->prepare('UPDATE EmailOTP SET verified = 1 WHERE id = ?')->execute([$row['id']]);

sendJSON('success', 'Email verified successfully.');
