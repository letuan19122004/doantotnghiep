<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/chat_availability.php';
require_once __DIR__ . '/../includes/chat_site_reply.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Phương thức không hợp lệ'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$userMessage = trim((string) ($input['message'] ?? ''));
$sessionId = clean($input['session_id'] ?? session_id());

if ($userMessage === '') {
    jsonResponse(['error' => 'Vui lòng nhập câu hỏi'], 400);
}
if (mb_strlen($userMessage) > 1000) {
    jsonResponse(['error' => 'Câu hỏi tối đa 1000 ký tự'], 400);
}

$customerId = currentCustomerId();
session_write_close();

$services = $pdo->query("SELECT id, name, description, duration_minutes, price FROM services WHERE status='active'")->fetchAll();
$stmt = $pdo->prepare("SELECT sender, message FROM chat_logs WHERE session_id = ? ORDER BY id DESC LIMIT 6");
$stmt->execute([$sessionId]);
$history = array_reverse($stmt->fetchAll());

$saveChat = static function (string $reply) use ($pdo, $sessionId, $customerId, $userMessage): void {
    $stmt = $pdo->prepare('INSERT INTO chat_logs (session_id, customer_id, sender, message) VALUES (?, ?, ?, ?), (?, ?, ?, ?)');
    $stmt->execute([$sessionId, $customerId, 'user', $userMessage, $sessionId, $customerId, 'ai', $reply]);
};

$reply = chatSiteReply($pdo, $userMessage, $history, $services);
$saveChat($reply);
jsonResponse(['reply' => $reply, 'session_id' => $sessionId]);
