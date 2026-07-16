<?php
require_once 'cors.php';
require_once 'config.php';

$data = json_decode(file_get_contents('php://input'), true);
$session_id = preg_replace('/[^a-zA-Z0-9_-]/', '', $data['session_id'] ?? '');
$who        = ($data['who'] ?? 'user') === 'agent' ? 'agent' : 'user';

if (!$session_id) {
    echo json_encode(['success' => false, 'message' => 'Missing session_id']);
    exit;
}

// Store typing status in a temp file (expires in 5 seconds)
$dir  = sys_get_temp_dir();
$file = $dir . '/mdw_typing_' . md5($session_id) . '_' . $who . '.tmp';

// Write current timestamp
file_put_contents($file, time());

echo json_encode(['success' => true]);