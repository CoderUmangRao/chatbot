<?php
// ═══════════════════════════════════════
// chat-close.php — FIXED
// Agent session close karta hai
// ═══════════════════════════════════════

require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/config.php';

setCorsHeaders();

// ✅ FIXED: getAgentKey() use kar raha hai
$authKey      = getAgentKey();
$AGENT_SECRET = 'mdw_agent_2026_secret';

if ($authKey !== $AGENT_SECRET) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$body      = getJsonBody();
$sessionId = trim($body['session_id'] ?? '');

if (!$sessionId) {
    jsonResponse(['success' => false, 'message' => 'session_id required'], 400);
}

try {
    $db = getDB();

    $db->prepare("UPDATE chat_sessions SET status = 'closed' WHERE session_id = :sid")
       ->execute([':sid' => $sessionId]);

    $db->prepare("
        INSERT INTO chat_messages (session_id, sender, message)
        VALUES (:sid, 'agent', 'This chat has been closed. Thank you for contacting us! 🙏')
    ")->execute([':sid' => $sessionId]);

    jsonResponse(['success' => true, 'message' => 'Session closed']);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
