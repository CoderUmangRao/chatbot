<?php
// ═══════════════════════════════════════
// chat-send.php
// User ka message DB mein save karo
// ═══════════════════════════════════════

require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/config.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'POST only'], 405);
}

$body = getJsonBody();

$sessionId = trim($body['session_id'] ?? '');
$message   = trim($body['message'] ?? '');

if (!$sessionId || !$message) {
    jsonResponse(['success' => false, 'message' => 'session_id and message required'], 400);
}

try {
    $db = getDB();

    // Session exist karti hai?
    $check = $db->prepare("SELECT id FROM chat_sessions WHERE session_id = :sid");
    $check->execute([':sid' => $sessionId]);
    if (!$check->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Invalid session'], 404);
    }

    // Message save karo
    $stmt = $db->prepare("
        INSERT INTO chat_messages (session_id, sender, message)
        VALUES (:sid, 'user', :msg)
    ");
    $stmt->execute([
        ':sid' => $sessionId,
        ':msg' => $message,
    ]);

    // Session status active karo
    $db->prepare("UPDATE chat_sessions SET status = 'active' WHERE session_id = :sid")
       ->execute([':sid' => $sessionId]);

    jsonResponse(['success' => true, 'message' => 'Message saved']);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
