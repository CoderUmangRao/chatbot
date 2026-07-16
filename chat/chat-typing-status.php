<?php
require_once 'cors.php';
require_once 'config.php';

$session_id = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['session_id'] ?? '');
$who        = ($_GET['who'] ?? 'user') === 'agent' ? 'agent' : 'user';

if (!$session_id) {
    echo json_encode(['success' => false, 'is_typing' => false]);
    exit;
}

$dir  = sys_get_temp_dir();
$file = $dir . '/mdw_typing_' . md5($session_id) . '_' . $who . '.tmp';

$is_typing = false;

if (file_exists($file)) {
    $timestamp = (int) file_get_contents($file);
    // Typing is active if updated within last 4 seconds
    if ((time() - $timestamp) <= 4) {
        $is_typing = true;
    } else {
        // Expired — clean up
        @unlink($file);
    }
}

echo json_encode([
    'success'   => true,
    'is_typing' => $is_typing,
    'who'       => $who
]);