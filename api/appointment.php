<?php
require __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Invalid request.'], 405);
if (!csrf_ok()) json_out(['ok' => false, 'error' => 'Session expired. Please refresh the page and try again.'], 419);
if (!empty($_POST['website'])) json_out(['ok' => true, 'message' => 'Thank you.']);          // honeypot

// simple rate limit: 5 requests / 10 minutes per session
$now = time();
$_SESSION['appt_hits'] = array_filter($_SESSION['appt_hits'] ?? [], fn($t) => $t > $now - 600);
if (count($_SESSION['appt_hits']) >= 5) json_out(['ok' => false, 'error' => 'Too many requests. Please try again in a few minutes.'], 429);

$name  = trim(mb_substr((string) ($_POST['name'] ?? ''), 0, 120));
$phone = trim(mb_substr((string) ($_POST['phone'] ?? ''), 0, 20));
$email = trim(mb_substr((string) ($_POST['email'] ?? ''), 0, 150));
$msg   = trim(mb_substr((string) ($_POST['message'] ?? ''), 0, 800));
$date  = (string) ($_POST['preferred_date'] ?? '');
$did   = (int) ($_POST['doctor_id'] ?? 0);

if (mb_strlen($name) < 2) json_out(['ok' => false, 'error' => 'Please enter your name.'], 422);
$pd = strlen(digits($phone));
if ($pd < 7 || $pd > 15) json_out(['ok' => false, 'error' => 'Please enter a valid mobile number.'], 422);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Please enter a valid email address.'], 422);
$dateOk = null;
if ($date !== '') {
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) json_out(['ok' => false, 'error' => 'Invalid date.'], 422);
    if ($date < date('Y-m-d')) json_out(['ok' => false, 'error' => 'Preferred date cannot be in the past.'], 422);
    $dateOk = $date;
}

$doc = $did ? fetch_one('SELECT id, name, whatsapp FROM doctors WHERE id = ? AND is_active = 1', [$did]) : null;

q('INSERT INTO appointments (doctor_id, doctor_name, name, phone, email, preferred_date, message, ip) VALUES (?,?,?,?,?,?,?,?)',
  [$doc['id'] ?? null, $doc['name'] ?? null, $name, $phone, $email ?: null, $dateOk, $msg ?: null, substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45)]);
$_SESSION['appt_hits'][] = $now;

// Only the doctor's own WhatsApp is used (never the hospital number)
$wa = '';
if ($doc && $doc['whatsapp']) {
    $text = "Appointment request for {$doc['name']}\nName: $name\nMobile: $phone"
          . ($email ? "\nEmail: $email" : '') . ($dateOk ? "\nPreferred date: " . fmt_date($dateOk) : '')
          . ($msg ? "\nMessage: $msg" : '');
    $wa = whatsapp_link($doc['whatsapp'], $text);
}
json_out(['ok' => true, 'message' => 'Thank you, ' . $name . '! Your request has been received and our team will contact you shortly.', 'wa' => $wa]);
