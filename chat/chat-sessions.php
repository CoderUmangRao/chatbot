<?php
// ═══════════════════════════════════════
// chat-sessions.php — FIXED
// CRM inbox — saari active sessions
// Sort by last message time (not session updated_at)
// ═══════════════════════════════════════
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/config.php';
setCorsHeaders();

$authKey      = getAgentKey();
$AGENT_SECRET = 'mdw_agent_2026_secret';
if ($authKey !== $AGENT_SECRET) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized', 'debug_key' => substr($authKey,0,5).'...'], 401);
}

try {
    $db     = getDB();
    $status = $_GET['status'] ?? 'all';

    // KEY FIX: last_msg_time = max(chat_messages.created_at)
    // Agar koi message nahi hai toh session.created_at fallback
    // ORDER BY last_msg_time DESC — har naya message session ko top pe laata hai

    $baseQuery = "
        SELECT
            s.session_id,
            s.name,
            s.phone,
            s.page_url,
            s.status,
            s.created_at,
            s.updated_at,
            COALESCE(
                (SELECT MAX(m.created_at) FROM chat_messages m
                 WHERE m.session_id = s.session_id),
                s.created_at
            ) AS last_msg_time,
            (SELECT COUNT(*) FROM chat_messages m
             WHERE m.session_id = s.session_id
               AND m.sender = 'user'
               AND m.is_read = 0) AS unread_count,
            (SELECT message FROM chat_messages m2
             WHERE m2.session_id = s.session_id
             ORDER BY m2.id DESC LIMIT 1) AS last_message
        FROM chat_sessions s
    ";

    if ($status === 'all') {
        $stmt = $db->prepare($baseQuery . " ORDER BY last_msg_time DESC LIMIT 100");
        $stmt->execute();
    } else {
        $stmt = $db->prepare($baseQuery . " WHERE s.status = :status ORDER BY last_msg_time DESC LIMIT 100");
        $stmt->execute([':status' => $status]);
    }

    $sessions = $stmt->fetchAll();

    // Return last_msg_time as updated_at so frontend sort logic works correctly
    foreach ($sessions as &$s) {
        $s['updated_at'] = $s['last_msg_time'];
    }
    unset($s);

    jsonResponse([
        'success'  => true,
        'sessions' => $sessions,
        'total'    => count($sessions),
    ]);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}