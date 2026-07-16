<?php
// ═══════════════════════════════════════
// chat-start.php
// User pehli baar naam/phone deta hai
// Same phone = hamesha same session
// ═══════════════════════════════════════
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/config.php';
setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'POST only'], 405);
}

$body    = getJsonBody();
$name    = trim($body['name']     ?? '');
$phone   = trim($body['phone']    ?? '');
$pageUrl = trim($body['page_url'] ?? '');

if (!$name || !$phone) {
    jsonResponse(['success' => false, 'message' => 'Name and phone required'], 400);
}

try {
    $db = getDB();

    // ── Same phone ka sabse purana session dhundo (chahe closed bhi ho) ──
    $check = $db->prepare("
        SELECT session_id FROM chat_sessions
        WHERE phone = :phone
        ORDER BY created_at ASC
        LIMIT 1
    ");
    $check->execute([':phone' => $phone]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $masterSid = $existing['session_id'];

        // Master session reopen karo (waiting status mein)
        $reopen = $db->prepare("
            UPDATE chat_sessions
            SET status     = 'waiting',
                updated_at = NOW()
            WHERE session_id = :sid
        ");
        $reopen->execute([':sid' => $masterSid]);

        // Baaki saare sessions dhundo (master ke alawa)
        $others = $db->prepare("
            SELECT session_id FROM chat_sessions
            WHERE phone      = :phone
              AND session_id != :master
        ");
        $others->execute([':phone' => $phone, ':master' => $masterSid]);
        $otherSids = $others->fetchAll(PDO::FETCH_COLUMN);

        foreach ($otherSids as $sid) {
            // Saare messages master session mein move karo
            $db->prepare("
                UPDATE chat_messages
                SET session_id = :master
                WHERE session_id = :old
            ")->execute([':master' => $masterSid, ':old' => $sid]);

            // Duplicate session permanently close karo
            $db->prepare("
                UPDATE chat_sessions
                SET status = 'closed'
                WHERE session_id = :old
            ")->execute([':old' => $sid]);
        }

        jsonResponse([
            'success'     => true,
            'session_id'  => $masterSid,
            'message'     => 'Existing session found',
            'is_existing' => true,
        ]);
        exit;
    }

    // ── Bilkul naya user — naya session banao ──
    $sessionId = bin2hex(random_bytes(16));

    $stmt = $db->prepare("
        INSERT INTO chat_sessions (session_id, name, phone, page_url, status)
        VALUES (:sid, :name, :phone, :page_url, 'waiting')
    ");
    $stmt->execute([
        ':sid'      => $sessionId,
        ':name'     => $name,
        ':phone'    => $phone,
        ':page_url' => $pageUrl,
    ]);

    // Welcome message auto add karo
    $welcome = $db->prepare("
        INSERT INTO chat_messages (session_id, sender, message)
        VALUES (:sid, 'agent', :msg)
    ");
    $welcome->execute([
        ':sid' => $sessionId,
        ':msg' => 'Hi ' . $name . '! 👋 Thanks for reaching out. An agent will be with you shortly.',
    ]);

    jsonResponse([
        'success'    => true,
        'session_id' => $sessionId,
        'message'    => 'Session created',
    ]);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}