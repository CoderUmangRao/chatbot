<?php
// ═══════════════════════════════════════
// chat-reply.php — FIXED
// CRM se agent reply karta hai
// ═══════════════════════════════════════

require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/config.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'POST only'], 405);
}

// ✅ FIXED: getAgentKey() use kar raha hai
$authKey      = getAgentKey();
$AGENT_SECRET = 'mdw_agent_2026_secret';

if ($authKey !== $AGENT_SECRET) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$body      = getJsonBody();
$sessionId = trim($body['session_id'] ?? '');
$message   = trim($body['message'] ?? '');

if (!$sessionId || !$message) {
    jsonResponse(['success' => false, 'message' => 'session_id and message required'], 400);
}

try {
    $db = getDB();

    $check = $db->prepare("SELECT id, status FROM chat_sessions WHERE session_id = :sid");
    $check->execute([':sid' => $sessionId]);
    $session = $check->fetch();

    if (!$session) {
        jsonResponse(['success' => false, 'message' => 'Invalid session'], 404);
    }

    if ($session['status'] === 'closed') {
        jsonResponse(['success' => false, 'message' => 'Session is closed'], 400);
    }

    $stmt = $db->prepare("
        INSERT INTO chat_messages (session_id, sender, message)
        VALUES (:sid, 'agent', :msg)
    ");
    $stmt->execute([':sid' => $sessionId, ':msg' => $message]);

    jsonResponse(['success' => true, 'message' => 'Reply sent']);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
