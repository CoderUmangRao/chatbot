<?php
// ═══════════════════════════════════════
// chat-fetch.php
// Widget polling — naye messages fetch karo
// ═══════════════════════════════════════

require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/config.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'GET only'], 405);
}

$sessionId  = trim($_GET['session_id'] ?? '');
$afterId    = (int) ($_GET['after_id'] ?? 0);

if (!$sessionId) {
    jsonResponse(['success' => false, 'message' => 'session_id required'], 400);
}

try {
    $db = getDB();

    // Naye messages fetch karo (after_id ke baad ke)
    $stmt = $db->prepare("
        SELECT id, sender, message, created_at
        FROM chat_messages
        WHERE session_id = :sid
          AND id > :after_id
        ORDER BY id ASC
        LIMIT 50
    ");
    $stmt->execute([
        ':sid'      => $sessionId,
        ':after_id' => $afterId,
    ]);

    $messages = $stmt->fetchAll();

    // Agent messages ko read mark karo
    $db->prepare("
        UPDATE chat_messages
        SET is_read = 1
        WHERE session_id = :sid AND sender = 'agent' AND is_read = 0
    ")->execute([':sid' => $sessionId]);

    $lastId = $afterId;
    if (!empty($messages)) {
        $lastId = (int) end($messages)['id'];
    }

    jsonResponse([
        'success'  => true,
        'messages' => $messages,
        'last_id'  => $lastId,
    ]);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
