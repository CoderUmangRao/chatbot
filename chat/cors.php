<?php
// ═══════════════════════════════════════
// CORS + JSON HEADERS — FIXED
// ═══════════════════════════════════════

function setCorsHeaders(): void {
    $allowed = [
        'https://vculp.com',
        'https://www.vculp.com',
        'https://slategrey-dunlin-783801.hostingersite.com',
        'http://localhost:3000',
        'http://localhost',
        'http://127.0.0.1',
        'https://landing.mdigitalwork.com',
        'https://www.landing.mdigitalwork.com',
    ];

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, $allowed, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
    } else {
        header('Access-Control-Allow-Origin: *');
    }

    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    // ✅ X-Agent-Key explicitly allowed
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Agent-Key');
    header('Access-Control-Max-Age: 86400');
    header('Content-Type: application/json; charset=utf-8');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function getJsonBody(): array {
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

// ✅ FIXED: getallheaders() Hostinger pe reliable nahi hota
// Yeh function dono methods se key dhundta hai
function getAgentKey(): string {
    // Method 1: getallheaders() — Apache pe kaam karta hai
    if (function_exists('getallheaders')) {
        $hdrs = getallheaders();
        // Case-insensitive check
        foreach ($hdrs as $name => $val) {
            if (strtolower($name) === 'x-agent-key') {
                return trim($val);
            }
        }
    }

    // Method 2: $_SERVER — hamesha available, key format: HTTP_X_AGENT_KEY
    if (!empty($_SERVER['HTTP_X_AGENT_KEY'])) {
        return trim($_SERVER['HTTP_X_AGENT_KEY']);
    }

    // Method 3: POST body fallback
    $body = getJsonBody();
    if (!empty($body['agent_key'])) {
        return trim($body['agent_key']);
    }

    return '';
}
