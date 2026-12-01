<?php
require __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Invalid request.'], 405);
if (!csrf_ok()) json_out(['ok' => false, 'error' => 'Session expired. Please refresh the page and try again.'], 419);
if (!empty($_POST['website'])) json_out(['ok' => true]);

$now = time();
$_SESSION['contact_hits'] = array_filter($_SESSION['contact_hits'] ?? [], fn($t) => $t > $now - 600);
if (count($_SESSION['contact_hits']) >= 5) json_out(['ok' => false, 'error' => 'Too many messages. Please try again later.'], 429);

$name = trim(mb_substr((string) ($_POST['name'] ?? ''), 0, 120));
$phone = trim(mb_substr((string) ($_POST['phone'] ?? ''), 0, 20));
$email = trim(mb_substr((string) ($_POST['email'] ?? ''), 0, 150));
$subject = trim(mb_substr((string) ($_POST['subject'] ?? ''), 0, 150));
$msg = trim(mb_substr((string) ($_POST['message'] ?? ''), 0, 1500));

if (mb_strlen($name) < 2) json_out(['ok' => false, 'error' => 'Please enter your name.'], 422);
if (mb_strlen($msg) < 5) json_out(['ok' => false, 'error' => 'Please write your message.'], 422);
if ($email === '' && strlen(digits($phone)) < 7) json_out(['ok' => false, 'error' => 'Please give an email or mobile number so we can reply.'], 422);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Please enter a valid email address.'], 422);

q(
  'INSERT INTO inquiries (name, phone, email, subject, message, ip) VALUES (?,?,?,?,?,?)',
  [$name, $phone ?: null, $email ?: null, $subject ?: null, $msg, substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45)]
);
$_SESSION['contact_hits'][] = $now;
json_out(['ok' => true]);
