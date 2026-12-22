<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Helpers.php';
require_once __DIR__ . '/../app/Csrf.php';
require_once __DIR__ . '/../app/Validator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

Csrf::requireValid();
$input = get_json_input();
$message = Validator::cleanString($input['message'] ?? '', 1200);
$history = is_array($input['history'] ?? null) ? array_slice($input['history'], -8) : [];

if ($message === '') {
    json_response(['ok' => false, 'error' => 'Please enter a message.'], 422);
}

$pdo = Database::pdo();
$propCount = (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE verification_status = 'verified' AND listing_status = 'active'")->fetchColumn();
$areas = $pdo->query("SELECT DISTINCT neighborhood FROM properties WHERE verification_status = 'verified' AND listing_status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
$taxes = $pdo->query("SELECT name, authority_name, charge_type, amount_or_rate FROM tax_rules WHERE is_active = 1")->fetchAll();

$taxLines = array_map(
    fn($t) => $t['name'] . ' (' . $t['authority_name'] . ': ' . ($t['charge_type'] === 'percentage' ? $t['amount_or_rate'] . '%' : format_naira($t['amount_or_rate'])) . ')',
    $taxes
);

$systemPrompt = "You are the official GidaOnline AI Assistant for the Kano State Housing & Tenancy Regulatory Authority (KSHRA). "
    . "Be professional, concise, and helpful. Help users find verified properties, understand mandatory registration (GDO-2026-XXXXXX User ID), "
    . "explain the 5% Administrative Fee and configured government taxes, and guide them through property search and tenancy registration. "
    . "Live registry context: {$propCount} active verified properties in " . (implode(', ', $areas) ?: 'Kano') . ". "
    . "Active configured taxes/charges: " . (implode('; ', $taxLines) ?: 'None') . " plus 5% Administrative Fee.";

// 1. Gemini API Integration
if (GEMINI_API_KEY !== '') {
    $contents = [];
    foreach ($history as $h) {
        $role = (($h['role'] ?? 'user') === 'assistant') ? 'model' : 'user';
        $text = Validator::cleanString($h['content'] ?? '', 1000);
        if ($text !== '') {
            $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
        }
    }
    $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . urlencode(GEMINI_API_KEY));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode([
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents'          => $contents,
        ]),
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        json_response(['ok' => false, 'error' => 'AI service connection error: ' . $err], 502);
    }
    $res = json_decode($raw, true);
    $reply = $res['candidates'][0]['content']['parts'][0]['text'] ?? '';
    if ($reply !== '') {
        json_response(['ok' => true, 'configured' => true, 'provider' => 'gemini', 'reply' => $reply]);
    }
    json_response(['ok' => false, 'error' => $res['error']['message'] ?? 'Unable to generate AI response.'], 502);
}

// 2. OpenAI API Integration
if (OPENAI_API_KEY !== '') {
    $messages = [['role' => 'system', 'content' => $systemPrompt]];
    foreach ($history as $h) {
        $role = (($h['role'] ?? 'user') === 'assistant') ? 'assistant' : 'user';
        $text = Validator::cleanString($h['content'] ?? '', 1000);
        if ($text !== '') {
            $messages[] = ['role' => $role, 'content' => $text];
        }
    }
    $messages[] = ['role' => 'user', 'content' => $message];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . OPENAI_API_KEY,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS     => json_encode([
            'model'    => 'gpt-4o-mini',
            'messages' => $messages,
        ]),
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        json_response(['ok' => false, 'error' => 'AI service connection error: ' . $err], 502);
    }
    $res = json_decode($raw, true);
    $reply = $res['choices'][0]['message']['content'] ?? '';
    if ($reply !== '') {
        json_response(['ok' => true, 'configured' => true, 'provider' => 'openai', 'reply' => $reply]);
    }
    json_response(['ok' => false, 'error' => $res['error']['message'] ?? 'Unable to generate AI response.'], 502);
}

// 3. No API Key configured yet
json_response([
    'ok'         => true,
    'configured' => false,
    'reply'      => 'The GidaOnline AI Assistant is ready for activation. Once your administrator configures GEMINI_API_KEY or OPENAI_API_KEY in app/config.php (or environment variables), live AI assistance will be active here.',
]);
