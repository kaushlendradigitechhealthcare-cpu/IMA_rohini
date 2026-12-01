<?php
require __DIR__ . '/../includes/init.php';
$q = mb_strtolower(trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 120)));
if ($q === '') json_out(['answer' => 'Please type your question.']);

$best = null;
$bestScore = 0;
foreach (fetch_all('SELECT keywords, answer FROM bot_faqs WHERE is_active = 1 LIMIT 200') as $f) {
    $score = 0;
    foreach (explode(',', mb_strtolower($f['keywords'])) as $kw) {
        $kw = trim($kw);
        if ($kw !== '' && mb_strpos($q, $kw) !== false) $score += mb_strlen($kw);
    }
    if ($score > $bestScore) {
        $bestScore = $score;
        $best = $f['answer'];
    }
}
if (preg_match('/\b(hi|hello|hey|namaste)\b/', $q) && !$best) $best = 'Hello! 👋 How can I help you today? You can ask about appointments, timings or doctors.';
if (!$best) {
    $best = 'I could not find an exact answer. Try searching our <a href="' . e(url('doctors.php?q=' . rawurlencode($q))) . '">doctor directory</a>'
        . (setting('whatsapp') ? ' or <a href="' . e(whatsapp_link(setting('whatsapp'), $q)) . '" target="_blank" rel="noopener">chat with us on WhatsApp</a>.' : '.');
}
json_out(['answer' => $best]);
