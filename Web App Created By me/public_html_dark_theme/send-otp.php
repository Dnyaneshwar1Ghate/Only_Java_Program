<?php
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJSON('error', 'Invalid request method.');

$email = trim($_POST['email'] ?? '');
$name  = trim($_POST['name']  ?? '');

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJSON('error', 'A valid email address is required.');
}

$pdo = getDB();
if (!$pdo) sendJSON('error', 'Database connection failed.');

// Block if email already registered
$check = $pdo->prepare('SELECT id FROM Users WHERE email = ?');
$check->execute([$email]);
if ($check->fetch()) {
    sendJSON('error', 'An account with this email already exists.');
}

// Generate 5-digit OTP
$otp     = str_pad(random_int(10000, 99999), 5, '0', STR_PAD_LEFT);
$expires = date('Y-m-d H:i:s', time() + 600); // valid 10 minutes

// Store OTP (create table if not exists)
$pdo->exec("
    CREATE TABLE IF NOT EXISTS EmailOTP (
        id         INT PRIMARY KEY AUTO_INCREMENT,
        email      VARCHAR(150) NOT NULL,
        otp        VARCHAR(10)  NOT NULL,
        expires_at DATETIME     NOT NULL,
        verified   TINYINT(1)   DEFAULT 0,
        created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_email (email)
    )
");

// Delete any old OTPs for this email
$pdo->prepare('DELETE FROM EmailOTP WHERE email = ?')->execute([$email]);

// Insert new OTP
$pdo->prepare('INSERT INTO EmailOTP (email, otp, expires_at) VALUES (?, ?, ?)')
    ->execute([$email, $otp, $expires]);

// ── Send email via PHP mail() ─────────────────────────────────────────────────
$to      = $email;
$subject = 'Your DGTechQA Verification Code';
$firstName = explode(' ', $name)[0] ?: 'there';

$body = "
<!DOCTYPE html>
<html>
<head>
  <meta charset='UTF-8'>
  <style>
    body { font-family: Arial, sans-serif; background: #0d1117; color: #e6edf3; margin: 0; padding: 0; }
    .wrap { max-width: 480px; margin: 40px auto; background: #161b22; border: 1px solid #30363d; border-radius: 12px; overflow: hidden; }
    .header { background: linear-gradient(135deg, #1a2332 0%, #0d1117 100%); padding: 28px 32px 20px; border-bottom: 1px solid #30363d; }
    .logo { font-size: 20px; font-weight: 700; color: #34d399; font-family: monospace; }
    .logo span { color: #64748b; }
    .body { padding: 32px; }
    .otp-box { background: #0d1117; border: 2px solid #34d399; border-radius: 10px; text-align: center; padding: 24px 16px; margin: 24px 0; }
    .otp-label { font-size: 12px; color: #8b949e; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 10px; }
    .otp-code { font-size: 42px; font-weight: 900; letter-spacing: 12px; color: #34d399; font-family: monospace; }
    .note { font-size: 13px; color: #8b949e; line-height: 1.6; }
    .footer { background: #0d1117; padding: 18px 32px; border-top: 1px solid #21262d; font-size: 12px; color: #484f58; text-align: center; }
  </style>
</head>
<body>
  <div class='wrap'>
    <div class='header'>
      <div class='logo'><span>&lt;</span>DGTechQA<span>/&gt;</span></div>
    </div>
    <div class='body'>
      <p>Hi $firstName,</p>
      <p>Use the code below to verify your email address and complete your registration.</p>
      <div class='otp-box'>
        <div class='otp-label'>Verification Code</div>
        <div class='otp-code'>$otp</div>
      </div>
      <p class='note'>⏱ This code expires in <strong>10 minutes</strong>.<br>If you didn't request this, you can safely ignore this email.</p>
    </div>
    <div class='footer'>DGTechQA · This is an automated message, please do not reply.</div>
  </div>
</body>
</html>
";

$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/html; charset=UTF-8\r\n";
$headers .= "From: DGTechQA <noreply@dgtechqa.com>\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

$sent = mail($to, $subject, $body, $headers);

if ($sent) {
    sendJSON('success', 'Verification code sent to ' . $email);
} else {
    sendJSON('error', 'Failed to send email. Please try again.');
}
