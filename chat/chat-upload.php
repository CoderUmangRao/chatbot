<?php
require_once 'cors.php';
require_once 'config.php';

// ── Auth check ──
$agentKeyHeader = $_SERVER['HTTP_X_AGENT_KEY'] ?? '';
$sender = ($agentKeyHeader === 'mdw_agent_2026_secret') ? 'agent' : 'user';

// ── Input ──
$session_id = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['session_id'] ?? '');
if (!$session_id) {
    echo json_encode(['success' => false, 'message' => 'Missing session_id']);
    exit;
}

// ── File check ──
if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$file     = $_FILES['file'];
$origName = basename($file['name']);
$tmpPath  = $file['tmp_name'];
$size     = $file['size'];
$mimeType = mime_content_type($tmpPath); // real MIME, not user-supplied

// ── Allowed types ──
$allowed = [
    // Images
    'image/jpeg'  => 'jpg',
    'image/png'   => 'png',
    'image/gif'   => 'gif',
    'image/webp'  => 'webp',
    // PDF
    'application/pdf' => 'pdf',
    // Word
    'application/msword'                                                 => 'doc',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    // Excel
    'application/vnd.ms-excel'                                           => 'xls',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'  => 'xlsx',
];

if (!isset($allowed[$mimeType])) {
    echo json_encode(['success' => false, 'message' => 'File type not allowed: ' . $mimeType]);
    exit;
}

// ── Size limit: 10MB ──
if ($size > 10 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'File too large. Max 10MB allowed.']);
    exit;
}

// ── Upload directory ──
$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// ── Generate safe filename ──
$ext      = $allowed[$mimeType];
$safeName = preg_replace('/[^a-zA-Z0-9_.-]/', '_', pathinfo($origName, PATHINFO_FILENAME));
$safeName = substr($safeName, 0, 40); // truncate
$newName  = date('Ymd_His') . '_' . uniqid() . '_' . $safeName . '.' . $ext;
$destPath = $uploadDir . $newName;

// ── Move file ──
if (!move_uploaded_file($tmpPath, $destPath)) {
    echo json_encode(['success' => false, 'message' => 'Failed to save file on server']);
    exit;
}

// ── Public URL ──
// Adjust this base URL to match your server
$baseUrl = 'https://landing.mdigitalwork.com/chat/uploads/';
$fileUrl    = $baseUrl . $newName;
$isImage    = str_starts_with($mimeType, 'image/');
$msgType    = $isImage ? 'image' : 'file';

// ── Save message to DB ──
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Verify session exists
    $stmt = $pdo->prepare('SELECT id FROM chat_sessions WHERE session_id = ?');
    $stmt->execute([$session_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Session not found']);
        exit;
    }

    // Insert message — store URL as message, type as image/file
    $ins = $pdo->prepare('
        INSERT INTO chat_messages (session_id, sender, message, message_type, created_at)
        VALUES (?, "agent", ?, ?, NOW())
    ');
    // Agent key check karke sender decide karo
$agentKeyHeader = $_SERVER['HTTP_X_AGENT_KEY'] ?? '';
$sender = ($agentKeyHeader === 'mdw_agent_2026_secret') ? 'agent' : 'user';

$ins = $pdo->prepare('
    INSERT INTO chat_messages (session_id, sender, message, message_type, created_at)
    VALUES (?, ?, ?, ?, NOW())
');
$ins->execute([$session_id, $sender, $fileUrl, $msgType]);

    // Update session last message
    $preview = $isImage ? '[Image]' : '[File: ' . $origName . ']';
    $upd = $pdo->prepare('
        UPDATE chat_sessions SET last_message = ?, updated_at = NOW() WHERE session_id = ?
    ');
    $upd->execute([$preview, $session_id]);

    echo json_encode([
        'success'   => true,
        'file_url'  => $fileUrl,
        'file_name' => $origName,
        'file_type' => $msgType,
        'mime'      => $mimeType
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
}