<?php
/* =============================================
   MDW Analytics — track.php
   Root folder mein rakho: /track.php
   ============================================= */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error' => 'Only POST allowed']); exit; }

/* ── DB Config ── */
require_once __DIR__ . '/chat/config.php';

/* ── Get JSON body ── */
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

// ── FIXED: dono formats accept karo (session_id aur sessionId) ──
if (!$data || (empty($data['session_id']) && empty($data['sessionId']))) {
    echo json_encode(['error' => 'Invalid data']); exit;
}

/* ── PDO Connection ── */
try {
    $pdo = getDB();
} catch (Exception $e) {
    echo json_encode(['error' => 'DB connection failed']); exit;
}

/* ── Get real IP ── */
function getRealIp() {
    foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            return trim(explode(',', $_SERVER[$key])[0]);
        }
    }
    return '0.0.0.0';
}

/* ── Get location from IP ── */
function getLocation($ip) {
    if (in_array($ip, ['127.0.0.1','::1','localhost'])) {
        return ['country'=>'Local','city'=>'Local','region'=>'Local','lat'=>'','lon'=>''];
    }
    $url  = "http://ip-api.com/json/{$ip}?fields=country,regionName,city,lat,lon,status";
    $json = @file_get_contents($url);
    $loc  = $json ? json_decode($json, true) : [];
    return [
        'country' => $loc['country']    ?? 'Unknown',
        'city'    => $loc['city']       ?? 'Unknown',
        'region'  => $loc['regionName'] ?? 'Unknown',
        'lat'     => $loc['lat']        ?? '',
        'lon'     => $loc['lon']        ?? ''
    ];
}

function detectDevice(string $ua): string {
    if (preg_match('/tablet|ipad/i', $ua)) return 'tablet';
    if (preg_match('/mobile|android|iphone/i', $ua)) return 'mobile';
    return 'desktop';
}
function detectBrowser(string $ua): string {
    if (str_contains($ua, 'Edg'))     return 'Edge';
    if (str_contains($ua, 'OPR') || str_contains($ua, 'Opera')) return 'Opera';
    if (str_contains($ua, 'Chrome'))  return 'Chrome';
    if (str_contains($ua, 'Firefox')) return 'Firefox';
    if (str_contains($ua, 'Safari'))  return 'Safari';
    return 'Other';
}
function detectOS(string $ua): string {
    if (preg_match('/Windows NT 10/i', $ua)) return 'Windows 10/11';
    if (preg_match('/Windows/i', $ua))       return 'Windows';
    if (preg_match('/iPhone|iPad/i', $ua))   return 'iOS';
    if (preg_match('/Mac OS/i', $ua))        return 'macOS';
    if (preg_match('/Android/i', $ua))       return 'Android';
    if (preg_match('/Linux/i', $ua))         return 'Linux';
    return 'Other';
}

/* ════════════════════════════════════════════
   NEW FORMAT: useTracker.ts (sessionId + event)
   Website + Landing page dono ke liye
════════════════════════════════════════════ */
if (!empty($data['sessionId'])) {
    $sid    = preg_replace('/[^a-zA-Z0-9_\-]/', '', $data['sessionId']);
    $event  = $data['event'] ?? 'pageview';
    $ip     = getRealIp();
    $loc    = getLocation($ip);
    $ua     = $data['userAgent'] ?? '';
    $device = detectDevice($ua);
    $browser= detectBrowser($ua);
    $os     = detectOS($ua);
    $ref    = substr($data['referrer'] ?? 'direct', 0, 500);
    $page   = substr($data['page']     ?? '/', 0, 500);
    $domain = substr($data['domain']   ?? '', 0, 200);

    if ($event === 'pageview') {
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO mdw_visitors
              (session_id, ip, country, city, region, latitude, longitude,
               device, browser, os, referrer, domain, landing_url, created_at)
            VALUES
              (:sid, :ip, :country, :city, :region, :lat, :lon,
               :device, :browser, :os, :ref, :domain, :url, NOW())
        ");
        $stmt->execute([
            ':sid'     => $sid,
            ':ip'      => $ip,
            ':country' => $loc['country'],
            ':city'    => $loc['city'],
            ':region'  => $loc['region'],
            ':lat'     => $loc['lat'],
            ':lon'     => $loc['lon'],
            ':device'  => $device,
            ':browser' => $browser,
            ':os'      => $os,
            ':ref'     => $ref,
            ':domain'  => $domain,
            ':url'     => $page,
        ]);
        echo json_encode(['success' => true, 'event' => 'pageview']); exit;
    }

    if ($event === 'pageleave') {
        $totalTime = max(0, (int)($data['totalTime'] ?? 0));
        if ($totalTime > 0) {
            $pdo->prepare("UPDATE mdw_visitors SET total_time = ?, updated_at = NOW() WHERE session_id = ? AND (total_time = 0 OR total_time < ?)")
                ->execute([$totalTime, $sid, $totalTime]);
        }
        $sections = $data['sections'] ?? [];
        if (!empty($sections)) {
            $ins = $pdo->prepare("INSERT INTO mdw_section_time (session_id, section_id, time_spent) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE time_spent = GREATEST(time_spent, VALUES(time_spent))");
            foreach ($sections as $sec) {
                $secId = substr(trim($sec['id'] ?? ''), 0, 100);
                $t     = (int)($sec['time'] ?? 0);
                if ($secId && $t > 0) $ins->execute([$sid, $secId, $t]);
            }
        }
        echo json_encode(['success' => true, 'event' => 'pageleave']); exit;
    }

    echo json_encode(['error' => 'Unknown event']); exit;
}

/* ════════════════════════════════════════════
   OLD FORMAT: session_id + type
   Landing page ke purane tracker ke liye
════════════════════════════════════════════ */
$sid  = preg_replace('/[^a-zA-Z0-9_\-]/', '', $data['session_id']);
$type = $data['type'] ?? '';

/* ── INIT ── */
if ($type === 'init') {
    $ip  = getRealIp();
    $loc = getLocation($ip);

    $device  = $data['device']      ?? 'unknown';
    $browser = $data['browser']     ?? 'unknown';
    $os      = $data['os']          ?? 'unknown';
    $ref     = substr($data['referrer']    ?? 'direct', 0, 500);
    $url     = substr($data['landing_url'] ?? '', 0, 500);
    $domain  = substr($data['domain']      ?? '', 0, 200);

    $stmt = $pdo->prepare("
        INSERT IGNORE INTO mdw_visitors
          (session_id, ip, country, city, region, latitude, longitude,
           device, browser, os, referrer, domain, landing_url)
        VALUES
          (:sid, :ip, :country, :city, :region, :lat, :lon,
           :device, :browser, :os, :ref, :domain, :url)
    ");
    $stmt->execute([
        ':sid'     => $sid,
        ':ip'      => $ip,
        ':country' => $loc['country'],
        ':city'    => $loc['city'],
        ':region'  => $loc['region'],
        ':lat'     => $loc['lat'],
        ':lon'     => $loc['lon'],
        ':device'  => $device,
        ':browser' => $browser,
        ':os'      => $os,
        ':ref'     => $ref,
        ':domain'  => $domain,
        ':url'     => $url,
    ]);
    echo json_encode(['ok' => true]); exit;
}

/* ── PING ── */
if ($type === 'ping') {
    $totalTime = max(0, (int)($data['total_time'] ?? 0));
    $pdo->prepare("UPDATE mdw_visitors SET total_time = :t, updated_at = NOW() WHERE session_id = :sid")
        ->execute([':t' => $totalTime, ':sid' => $sid]);
    echo json_encode(['ok' => true]); exit;
}

/* ── SECTIONS ── */
if ($type === 'sections') {
    $sections = $data['sections'] ?? [];
    if (!is_array($sections)) { echo json_encode(['ok' => false]); exit; }
    $stmt = $pdo->prepare("
        INSERT INTO mdw_section_time (session_id, section_id, time_spent)
        VALUES (:sid, :sec, :t)
        ON DUPLICATE KEY UPDATE time_spent = GREATEST(time_spent, VALUES(time_spent)), updated_at = NOW()
    ");
    foreach ($sections as $s) {
        $secId = preg_replace('/[^a-zA-Z0-9_\-]/', '', $s['section_id'] ?? '');
        $t     = max(0, (int)($s['time_spent'] ?? 0));
        if ($secId && $t > 0) $stmt->execute([':sid' => $sid, ':sec' => $secId, ':t' => $t]);
    }
    echo json_encode(['ok' => true]); exit;
}

echo json_encode(['error' => 'Unknown type']);