<?php
session_start();
if (empty($_SESSION['agent_logged_in'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config.php';

try {
    $pdo = getDB();

    // Domain Filter
    $allowedDomains = [
        'mdigitalwork.com',
        'www.mdigitalwork.com',
        'landing.mdigitalwork.com',
    ];

    $activeDomain = $_GET['domain'] ?? '';
    $domainWhere  = '';
    $domainParams = [];

    if ($activeDomain && in_array($activeDomain, $allowedDomains, true)) {
    $domainWhere  = "AND domain = ?";
    $domainParams = [$activeDomain];
} else {
        $activeDomain = '';
    }

    $runScalar = function(string $sql, array $params = []) use ($pdo) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    };

    $today   = $runScalar("SELECT COUNT(*) FROM mdw_visitors WHERE DATE(created_at) = CURDATE() $domainWhere", $domainParams);
    $month   = $runScalar("SELECT COUNT(*) FROM mdw_visitors WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW()) $domainWhere", $domainParams);
    $total   = $runScalar("SELECT COUNT(*) FROM mdw_visitors WHERE 1=1 $domainWhere", $domainParams);
    $avgTime = $runScalar("SELECT ROUND(AVG(total_time)) FROM mdw_visitors WHERE total_time > 0 $domainWhere", $domainParams) ?: 0;

    $bounced    = $runScalar("SELECT COUNT(*) FROM mdw_visitors WHERE total_time < 10 AND total_time >= 0 $domainWhere", $domainParams);
    $bounceRate = $total > 0 ? round(($bounced / $total) * 100) : 0;
    $uniqueIPs  = $runScalar("SELECT COUNT(DISTINCT ip) FROM mdw_visitors WHERE 1=1 $domainWhere", $domainParams);

    $newVisitors = $runScalar("SELECT COUNT(DISTINCT ip) FROM mdw_visitors WHERE DATE(created_at) = CURDATE() $domainWhere", $domainParams);

    $stmt = $pdo->prepare("
    SELECT country, COUNT(*) as cnt,
           AVG(latitude) as lat, AVG(longitude) as lon
    FROM mdw_visitors
    WHERE country != '' AND country NOT IN ('Unknown','Local') $domainWhere
    GROUP BY country ORDER BY cnt DESC LIMIT 10
");
$stmt->execute($domainParams);
$countries = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT device, COUNT(*) as cnt FROM mdw_visitors WHERE 1=1 $domainWhere GROUP BY device ORDER BY cnt DESC");
    $stmt->execute($domainParams);
    $devices = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT browser, COUNT(*) as cnt FROM mdw_visitors WHERE 1=1 $domainWhere GROUP BY browser ORDER BY cnt DESC LIMIT 6");
    $stmt->execute($domainParams);
    $browsers = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT os, COUNT(*) as cnt FROM mdw_visitors WHERE 1=1 $domainWhere GROUP BY os ORDER BY cnt DESC LIMIT 6");
    $stmt->execute($domainParams);
    $osData = $stmt->fetchAll();
   $stmt = $pdo->prepare("
    SELECT st.section_id, ROUND(AVG(st.time_spent)) as avg_sec, COUNT(*) as views 
    FROM mdw_section_time st
    INNER JOIN mdw_visitors v ON v.session_id = st.session_id
    WHERE 1=1 $domainWhere
    GROUP BY st.section_id 
    ORDER BY avg_sec DESC
");
$stmt->execute($domainParams);
$sections = $stmt->fetchAll();

// ── TOP PAGES ──────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT landing_url as page, COUNT(*) as visits,
           ROUND(AVG(total_time)) as avg_time
    FROM mdw_visitors
    WHERE landing_url != '' AND landing_url IS NOT NULL $domainWhere
    GROUP BY landing_url
    ORDER BY visits DESC
    LIMIT 10
");
$stmt->execute($domainParams);
$topPages = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT session_id, ip, country, city, region, device, browser, os, referrer,
               total_time, created_at, latitude, longitude, domain
        FROM mdw_visitors
        WHERE 1=1 $domainWhere
        ORDER BY created_at DESC LIMIT 500
    ");
    $stmt->execute($domainParams);
    $recent = $stmt->fetchAll();

    // ════════════════════════════════════════════════
    // Per-visitor section breakdown
    // ════════════════════════════════════════════════
    $recentSessionIds = array_map(fn($v) => $v['session_id'], $recent);
    $visitorSectionsMap = []; // [session_id => [['section_id'=>..., 'time_spent'=>...], ...]]

    if (!empty($recentSessionIds)) {
        $placeholders = implode(',', array_fill(0, count($recentSessionIds), '?'));
        $stmt = $pdo->prepare("
            SELECT session_id, section_id, time_spent
            FROM mdw_section_time
            WHERE session_id IN ($placeholders)
            ORDER BY session_id, time_spent DESC
        ");
        $stmt->execute($recentSessionIds);
        $allSectionRows = $stmt->fetchAll();

        foreach ($allSectionRows as $row) {
            $sid = $row['session_id'];
            if (!isset($visitorSectionsMap[$sid])) $visitorSectionsMap[$sid] = [];
            $visitorSectionsMap[$sid][] = [
                'section_id'  => $row['section_id'],
                'time_spent'  => (int)$row['time_spent'],
            ];
        }
    }

    $daily = $pdo->query("
        SELECT DATE(created_at) as d, COUNT(*) as cnt
        FROM mdw_visitors
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
        GROUP BY DATE(created_at) ORDER BY d ASC
    ")->fetchAll();

    $hourly = $pdo->query("
        SELECT HOUR(created_at) as hr, COUNT(*) as cnt
        FROM mdw_visitors
        WHERE DATE(created_at) = CURDATE()
        GROUP BY HOUR(created_at) ORDER BY hr ASC
    ")->fetchAll();

    $mapPoints = $pdo->query("
        SELECT latitude, longitude, city, country, COUNT(*) as cnt
        FROM mdw_visitors
        WHERE latitude IS NOT NULL
          AND latitude != ''
          AND CAST(latitude AS DECIMAL(10,6)) != 0
          AND longitude IS NOT NULL
          AND longitude != ''
          AND CAST(longitude AS DECIMAL(10,6)) != 0
        GROUP BY ROUND(CAST(latitude AS DECIMAL(10,6)),1),
                 ROUND(CAST(longitude AS DECIMAL(10,6)),1),
                 city, country
        LIMIT 300
    ")->fetchAll();

    $thisWeek = $runScalar("SELECT COUNT(*) FROM mdw_visitors WHERE YEARWEEK(created_at) = YEARWEEK(NOW()) $domainWhere", $domainParams);
    $lastWeek = $runScalar("SELECT COUNT(*) FROM mdw_visitors WHERE YEARWEEK(created_at) = YEARWEEK(NOW()) - 1 $domainWhere", $domainParams);
    $weekChange = $lastWeek > 0 ? round((($thisWeek - $lastWeek) / $lastWeek) * 100) : 0;

    $stmt = $pdo->prepare("
        SELECT referrer, COUNT(*) as cnt
        FROM mdw_visitors
        WHERE referrer != 'direct' AND referrer != '' AND referrer IS NOT NULL $domainWhere
        GROUP BY referrer ORDER BY cnt DESC LIMIT 8
    ");
    $stmt->execute($domainParams);
    $referrers = $stmt->fetchAll();

    $domainStats = $pdo->query("
        SELECT domain, COUNT(*) as visits, COUNT(DISTINCT ip) as unique_visitors, ROUND(AVG(total_time)) as avg_time
        FROM mdw_visitors
        WHERE domain COLLATE utf8mb4_unicode_ci != '' AND domain IS NOT NULL
        GROUP BY domain
        ORDER BY visits DESC
        LIMIT 10
    ")->fetchAll();

} catch (Exception $e) {
    $dbError = $e->getMessage();
}

function fmtTime($sec) {
    if ($sec < 60) return $sec . 's';
    return floor($sec/60) . 'm ' . ($sec%60) . 's';
}
function devIcon($d) {
    return match($d) { 'mobile'=>'fa-mobile-screen-button', 'tablet'=>'fa-tablet-screen-button', default=>'fa-display' };
}
// Section color palette (cycles through 8 accent colors)
function sectionColor($index) {
    $colors = ['c','g','p','y','o','r','teal','pink'];
    return $colors[$index % count($colors)];
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>MDW — Analytics</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Zen+Maru+Gothic:wght@300;400;500;700;900&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
/* ═══════════════════════════════════
   CSS VARIABLES — DARK / LIGHT
═══════════════════════════════════ */
:root,
[data-theme="dark"] {
  --bg:       #05080f;
  --s1:       #090e1a;
  --s2:       #0d1424;
  --s3:       #111b2e;
  --s4:       #162038;

  --c:        #5eadf5;
  --c2:       #93c5fd;
  --cd:       rgba(94,173,245,0.11);
  --g:        #4ade80;
  --gd:       rgba(74,222,128,0.11);
  --y:        #fcd34d;
  --yd:       rgba(252,211,77,0.10);
  --p:        #c084fc;
  --pd:       rgba(192,132,252,0.11);
  --r:        #f87171;
  --o:        #fb923c;

  --tx:       #dde8ff;
  --txd:      #6b82a0;
  --txm:      #2d3f57;

  --bdr:      rgba(94,173,245,0.07);
  --bdr2:     rgba(255,255,255,0.05);
  --shadow:   0 4px 24px rgba(0,0,0,0.4);
  --shadow-s: 0 2px 8px rgba(0,0,0,0.3);
}

[data-theme="light"] {
  --bg:       #f0f4fc;
  --s1:       #ffffff;
  --s2:       #f5f8ff;
  --s3:       #eaeff8;
  --s4:       #e0e8f5;

  --c:        #2563eb;
  --c2:       #1d4ed8;
  --cd:       rgba(37,99,235,0.09);
  --g:        #16a34a;
  --gd:       rgba(22,163,74,0.1);
  --y:        #d97706;
  --yd:       rgba(217,119,6,0.1);
  --p:        #7c3aed;
  --pd:       rgba(124,58,237,0.09);
  --r:        #dc2626;
  --o:        #ea580c;

  --tx:       #0f172a;
  --txd:      #475569;
  --txm:      #94a3b8;

  --bdr:      rgba(37,99,235,0.1);
  --bdr2:     rgba(0,0,0,0.07);
  --shadow:   0 4px 24px rgba(37,99,235,0.08);
  --shadow-s: 0 2px 8px rgba(0,0,0,0.06);
}

/* ═══════════════════════════════════
   BASE
═══════════════════════════════════ */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { height: 100%; scroll-behavior: smooth; }

body {
  font-family: 'Zen Maru Gothic', sans-serif;
  background: var(--bg);
  color: var(--tx);
  min-height: 100vh;
  display: flex;
  overflow-x: hidden;
  transition: background .3s, color .3s;
}

body::after {
  content: '';
  position: fixed; inset: 0; pointer-events: none; z-index: 0;
  background-image: radial-gradient(circle, rgba(94,173,245,0.05) 1px, transparent 1px);
  background-size: 32px 32px;
  transition: opacity .3s;
}
[data-theme="light"] body::after { opacity: 0.5; }

/* ═══════════════════════════════════
   SIDEBAR
═══════════════════════════════════ */
:root { --sw: 230px; --th: 56px; --rad: 12px; --rads: 8px; }

.sidebar {
  width: var(--sw);
  height: 100vh;
  position: fixed; top: 0; left: 0;
  background: var(--s1);
  border-right: 1px solid var(--bdr);
  display: flex; flex-direction: column;
  z-index: 300;
  transition: transform .3s cubic-bezier(0.4,0,0.2,1), background .3s, border-color .3s;
  box-shadow: var(--shadow);
}

@media (max-width: 1024px) {
  .sidebar { transform: translateX(-100%); }
  .sidebar.open { transform: translateX(0); }
  .main { margin-left: 0 !important; }
}

.sb-logo {
  display: flex; align-items: center; gap: 11px;
  padding: 20px 18px 16px;
  border-bottom: 1px solid var(--bdr);
}
.sb-logo-icon {
  width: 36px; height: 36px; flex-shrink: 0;
  background: linear-gradient(135deg, var(--c), #2563eb);
  border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  font-size: 0.9rem; color: #fff;
  box-shadow: 0 0 18px rgba(94,173,245,0.28);
}
.sb-logo-txt strong { display: block; font-size: 0.85rem; font-weight: 700; color: var(--tx); }
.sb-logo-txt small  { font-size: 0.62rem; color: var(--txm); letter-spacing: 1px; text-transform: uppercase; }

.sb-nav { flex: 1; padding: 14px 10px; overflow-y: auto; }
.sb-nav::-webkit-scrollbar { width: 3px; }
.sb-nav::-webkit-scrollbar-thumb { background: var(--bdr); border-radius: 99px; }

.sb-group {
  font-size: 0.58rem; letter-spacing: 2px; text-transform: uppercase;
  color: var(--txm); padding: 0 9px; margin: 14px 0 6px;
}
.sb-group:first-child { margin-top: 0; }

.sb-item {
  display: flex; align-items: center; gap: 9px;
  padding: 8px 10px; border-radius: var(--rads);
  font-size: 0.78rem; color: var(--txd);
  text-decoration: none; cursor: pointer;
  transition: all .16s; margin-bottom: 1px;
  border: 1px solid transparent;
}
.sb-item i { width: 15px; text-align: center; font-size: 0.78rem; }
.sb-item:hover { background: var(--s3); color: var(--tx); }
.sb-item.on { background: var(--cd); color: var(--c2); border-color: rgba(94,173,245,0.14); }
.sb-pill {
  margin-left: auto; font-size: 0.58rem;
  padding: 2px 6px; border-radius: 20px;
  background: var(--gd); border: 1px solid rgba(74,222,128,0.22);
  color: var(--g); font-weight: 700;
}

.sb-footer { padding: 12px 10px; border-top: 1px solid var(--bdr); }
.sb-footer a {
  display: flex; align-items: center; gap: 9px;
  padding: 8px 10px; border-radius: var(--rads);
  font-size: 0.78rem; color: var(--txd);
  text-decoration: none; transition: all .16s;
}
.sb-footer a:hover { background: rgba(248,113,113,0.08); color: var(--r); }

.sb-overlay {
  display: none;
  position: fixed; inset: 0;
  background: rgba(0,0,0,0.5);
  z-index: 299;
  backdrop-filter: blur(2px);
}
.sb-overlay.show { display: block; }

/* ═══════════════════════════════════
   MAIN
═══════════════════════════════════ */
.main {
  margin-left: var(--sw);
  flex: 1; display: flex; flex-direction: column;
  min-height: 100vh; position: relative; z-index: 1;
  transition: margin .3s;
  min-width: 0;
  overflow-x: hidden;
}

/* ═══════════════════════════════════
   TOPBAR
═══════════════════════════════════ */
.topbar {
  height: var(--th);
  background: var(--s1);
  border-bottom: 1px solid var(--bdr);
  display: flex; align-items: center;
  padding: 0 14px; gap: 8px;
  position: sticky; top: 0; z-index: 200;
  backdrop-filter: blur(14px);
  box-shadow: var(--shadow-s);
  transition: background .3s, border-color .3s;
  min-width: 0;
}

.hamburger {
  display: none;
  background: none; border: none;
  color: var(--txd); font-size: 1.1rem;
  cursor: pointer; padding: 6px;
  border-radius: var(--rads);
  transition: color .16s, background .16s;
}
.hamburger:hover { background: var(--s3); color: var(--tx); }
@media (max-width: 1024px) { .hamburger { display: flex; align-items: center; justify-content: center; } }

.topbar-title { font-size: 0.88rem; font-weight: 700; color: var(--tx); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; flex-shrink: 1; }
.topbar-title span { color: var(--c); }
@media (max-width: 480px) { .topbar-title span { display: none; } }
.topbar-right { margin-left: auto; display: flex; align-items: center; gap: 6px; flex-shrink: 0; }

.live-chip {
  display: flex; align-items: center; gap: 6px;
  padding: 5px 10px; border-radius: 20px;
  background: var(--gd); border: 1px solid rgba(74,222,128,0.2);
  font-size: 0.62rem; font-weight: 700; color: var(--g);
  letter-spacing: 1px; text-transform: uppercase; white-space: nowrap;
}
@media (max-width: 400px) { .live-chip { padding: 5px 8px; } .live-chip .live-label { display: none; } }
.live-dot {
  width: 6px; height: 6px; border-radius: 50%;
  background: var(--g); animation: ping 2s ease-in-out infinite;
}
@keyframes ping {
  0%,100% { opacity:1; box-shadow: 0 0 0 0 rgba(74,222,128,0.5); }
  50%      { opacity:.5; box-shadow: 0 0 0 5px rgba(74,222,128,0); }
}

#tb-clock {
  font-size: 0.72rem; color: var(--txd);
  background: var(--s2); border: 1px solid var(--bdr2);
  padding: 5px 10px; border-radius: var(--rads);
  white-space: nowrap;
  transition: background .3s;
}
@media (max-width: 768px) { #tb-clock { display: none; } }

.tz-select {
  font-size: 0.68rem; color: var(--txd);
  background: var(--s2); border: 1px solid var(--bdr2);
  padding: 5px 8px; border-radius: var(--rads);
  cursor: pointer; font-family: 'Zen Maru Gothic', sans-serif;
  outline: none; transition: all .16s;
}
.tz-select:hover, .tz-select:focus { border-color: var(--c); color: var(--c); }
@media (max-width: 860px) { .tz-select { display: none; } }

.theme-toggle {
  width: 36px; height: 36px;
  display: flex; align-items: center; justify-content: center;
  background: var(--s2); border: 1px solid var(--bdr2);
  border-radius: var(--rads); cursor: pointer;
  color: var(--txd); font-size: 0.82rem;
  transition: all .2s;
}
.theme-toggle:hover { border-color: var(--c); color: var(--c); transform: rotate(15deg); }

.tb-btn {
  display: flex; align-items: center; gap: 5px;
  padding: 6px 11px; border-radius: var(--rads);
  background: var(--s2); border: 1px solid var(--bdr2);
  font-size: 0.71rem; color: var(--txd); cursor: pointer;
  transition: all .16s; font-family: 'Zen Maru Gothic', sans-serif;
  text-decoration: none; white-space: nowrap;
}
.tb-btn:hover { border-color: var(--c); color: var(--c); }
@media (max-width: 500px) { .tb-btn span { display: none; } }

/* ═══════════════════════════════════
   PAGE
═══════════════════════════════════ */
.page {
  padding: 20px 20px 56px;
  flex: 1;
  min-width: 0;
}
@media (max-width: 768px) { .page { padding: 14px 14px 48px; } }
@media (max-width: 480px) { .page { padding: 10px 10px 48px; } }

.slabel {
  display: flex; align-items: center; gap: 10px;
  margin-bottom: 14px; margin-top: 4px;
}
.slabel-txt {
  font-size: 0.6rem; letter-spacing: 2px; text-transform: uppercase;
  color: var(--c); font-weight: 700; white-space: nowrap;
}
.slabel::after {
  content: ''; flex: 1; height: 1px;
  background: linear-gradient(90deg, rgba(94,173,245,0.18), transparent);
}

/* ═══════════════════════════════════
   KPI CARDS
═══════════════════════════════════ */
.kpi-row {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 10px; margin-bottom: 20px;
}
@media (max-width: 1280px) { .kpi-row { grid-template-columns: repeat(3,1fr); } }
@media (max-width: 860px)  { .kpi-row { grid-template-columns: repeat(2,1fr); gap: 8px; } }
@media (max-width: 400px)  { .kpi-row { grid-template-columns: 1fr; gap: 8px; } }

.kpi {
  background: var(--s1);
  border: 1px solid var(--bdr2);
  border-radius: var(--rad);
  padding: 16px 14px 13px;
  position: relative; overflow: hidden;
  transition: transform .2s, border-color .2s, box-shadow .2s, background .3s;
  box-shadow: var(--shadow-s);
  min-width: 0;
}
@media (max-width: 480px) {
  .kpi { padding: 13px 12px 11px; }
  .kpi-val { font-size: 1.45rem; }
  .kpi-bg-ico { font-size: 2rem; }
}
.kpi:hover { transform: translateY(-3px); box-shadow: var(--shadow); }
.kpi::before {
  content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px;
}
.kpi.kc::before { background: linear-gradient(90deg, var(--c), transparent); }
.kpi.kg::before { background: linear-gradient(90deg, var(--g), transparent); }
.kpi.kp::before { background: linear-gradient(90deg, var(--p), transparent); }
.kpi.ky::before { background: linear-gradient(90deg, var(--y), transparent); }
.kpi.kr::before { background: linear-gradient(90deg, var(--r), transparent); }

.kpi-ico {
  width: 30px; height: 30px; border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  font-size: 0.74rem; margin-bottom: 11px;
}
.kc .kpi-ico { background: var(--cd); color: var(--c2); }
.kg .kpi-ico { background: var(--gd); color: var(--g); }
.kp .kpi-ico { background: var(--pd); color: var(--p); }
.ky .kpi-ico { background: var(--yd); color: var(--y); }
.kr .kpi-ico { background: rgba(248,113,113,0.1); color: var(--r); }

.kpi-lbl { font-size: 0.63rem; color: var(--txd); margin-bottom: 6px; }
.kpi-val { font-size: 1.7rem; font-weight: 900; line-height: 1; }
.kc .kpi-val { color: var(--c2); }
.kg .kpi-val { color: var(--g); }
.kp .kpi-val { color: var(--p); }
.ky .kpi-val { color: var(--y); }
.kr .kpi-val { color: var(--r); }
.kpi-sub { font-size: 0.62rem; color: var(--txm); margin-top: 4px; }

.kpi-trend {
  display: inline-flex; align-items: center; gap: 3px;
  font-size: 0.61rem; font-weight: 700;
  padding: 2px 6px; border-radius: 4px; margin-top: 5px;
}
.kpi-trend.up   { background: var(--gd); color: var(--g); }
.kpi-trend.down { background: rgba(248,113,113,0.1); color: var(--r); }
.kpi-trend.flat { background: var(--yd); color: var(--y); }

.kpi-bg-ico {
  position: absolute; right: 10px; bottom: 6px;
  font-size: 2.4rem; opacity: 0.04; pointer-events: none;
}

/* ═══════════════════════════════════
   CARD BASE
═══════════════════════════════════ */
.card {
  background: var(--s1);
  border: 1px solid var(--bdr2);
  border-radius: var(--rad);
  padding: 16px;
  box-shadow: var(--shadow-s);
  transition: background .3s, border-color .3s;
  min-width: 0;
}
@media (max-width: 480px) { .card { padding: 13px 12px; border-radius: 10px; } }
.card-head {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 16px; flex-wrap: wrap; gap: 8px;
}
.card-title {
  display: flex; align-items: center; gap: 7px;
  font-size: 0.76rem; font-weight: 700; color: var(--txd);
}
.card-title i { color: var(--c); font-size: 0.72rem; }
.card-badge {
  font-size: 0.61rem; padding: 2px 8px; border-radius: 20px;
  background: var(--s3); color: var(--txm);
  border: 1px solid var(--bdr2);
}

canvas { max-height: 230px; }

/* ═══════════════════════════════════
   CHARTS ROW
═══════════════════════════════════ */
.charts-row {
  display: grid;
  grid-template-columns: 1fr 260px;
  gap: 12px; margin-bottom: 20px;
}
@media (max-width: 1024px) { .charts-row { grid-template-columns: 1fr; } }

/* ═══════════════════════════════════
   HOURLY HEATMAP
═══════════════════════════════════ */
.hmap-scroll { overflow-x: auto; padding-bottom: 4px; }
.hmap {
  display: grid;
  grid-template-columns: repeat(24, minmax(28px, 1fr));
  gap: 3px; min-width: 600px;
}
.hmap-cell {
  height: 36px; border-radius: 5px;
  position: relative; cursor: default;
  transition: transform .12s, filter .12s;
}
.hmap-cell:hover { transform: scaleY(1.15); z-index: 2; filter: brightness(1.3); }
.hmap-tip {
  display: none;
  position: absolute; bottom: 110%; left: 50%; transform: translateX(-50%);
  background: var(--s4); border: 1px solid var(--bdr2);
  padding: 5px 9px; border-radius: 6px;
  font-size: 0.63rem; white-space: nowrap; color: var(--tx);
  pointer-events: none; z-index: 10;
  box-shadow: var(--shadow-s);
}
.hmap-cell:hover .hmap-tip { display: block; }
.hmap-labels {
  display: grid; grid-template-columns: repeat(24, minmax(28px, 1fr));
  gap: 3px; margin-top: 6px; min-width: 600px;
}
.hmap-lbl { text-align: center; font-size: 0.52rem; color: var(--txm); }

/* ═══════════════════════════════════
   WORLD MAP
═══════════════════════════════════ */
.map-wrap {
  position: relative;
  background: var(--s1);
  border: 1px solid var(--bdr2);
  border-radius: var(--rad);
  overflow: hidden;
  margin-bottom: 22px;
  box-shadow: var(--shadow-s);
}
#worldMap { width: 100%; height: 360px; display: block; }
@media (max-width: 768px) { #worldMap { height: 280px; } }
@media (max-width: 480px) { #worldMap { height: 220px; } }

.map-overlay { position: absolute; pointer-events: none; }
.map-count {
  top: 12px; right: 12px;
  background: var(--s1);
  border: 1px solid var(--bdr2);
  border-radius: var(--rads);
  padding: 7px 12px;
  font-size: 0.68rem; color: var(--txd);
  box-shadow: var(--shadow-s);
}
.map-count strong { display: block; font-size: 0.95rem; color: var(--c2); }
.map-legend {
  bottom: 12px; left: 12px;
  background: var(--s1);
  border: 1px solid var(--bdr2);
  border-radius: var(--rads);
  padding: 7px 12px;
  display: flex; gap: 12px;
  font-size: 0.63rem; color: var(--txd);
  box-shadow: var(--shadow-s);
}
.ml-item { display: flex; align-items: center; gap: 5px; }
.ml-dot { width: 7px; height: 7px; border-radius: 50%; }
.map-title {
  top: 12px; left: 12px;
  background: var(--s1);
  border: 1px solid var(--bdr2);
  border-radius: var(--rads);
  padding: 6px 12px;
  font-size: 0.68rem; color: var(--txd);
  display: flex; align-items: center; gap: 6px;
  box-shadow: var(--shadow-s);
}
.map-title i { color: var(--c); }

/* ═══════════════════════════════════
   3-COL + 2-COL GRIDS
═══════════════════════════════════ */
.three-col {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px; margin-bottom: 20px;
}
@media (max-width: 1100px) { .three-col { grid-template-columns: 1fr 1fr; } }
@media (max-width: 640px)  { .three-col { grid-template-columns: 1fr; } }

.two-col {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px; margin-bottom: 20px;
}
@media (max-width: 768px) { .two-col { grid-template-columns: 1fr; } }

.bar-list { display: flex; flex-direction: column; gap: 10px; }
.bi-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; }
.bi-name { font-size: 0.74rem; color: var(--tx); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 140px; }
.bi-num {
  font-size: 0.65rem; color: var(--txd);
  background: var(--s3); padding: 1px 7px;
  border-radius: 4px; border: 1px solid var(--bdr2);
  flex-shrink: 0;
}
.bar-track { height: 4px; background: var(--s3); border-radius: 99px; overflow: hidden; }
.bf {
  height: 100%; border-radius: 99px;
  transition: width 1.1s cubic-bezier(0.22,1,0.36,1);
}
.bf.c { background: linear-gradient(90deg, var(--c), #2563eb); }
.bf.g { background: linear-gradient(90deg, var(--g), #16a34a); }
.bf.p { background: linear-gradient(90deg, var(--p), #9333ea); }
.bf.o { background: linear-gradient(90deg, var(--o), #d97706); }

/* ═══════════════════════════════════
   DATA TABLE
═══════════════════════════════════ */
.tbl-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
.dtbl { width: 100%; border-collapse: collapse; }
.dtbl th {
  font-size: 0.58rem; letter-spacing: 1.5px; text-transform: uppercase;
  color: var(--txm); padding: 8px 10px; text-align: left;
  border-bottom: 1px solid var(--bdr); white-space: nowrap;
}
.dtbl td {
  padding: 8px 10px; font-size: 0.73rem;
  border-bottom: 1px solid var(--bdr2);
  color: var(--txd);
  transition: background .15s;
}
@media (max-width: 480px) {
  .dtbl th { padding: 7px 8px; font-size: 0.55rem; }
  .dtbl td { padding: 7px 8px; font-size: 0.7rem; }
}
.dtbl tr:last-child td { border-bottom: none; }
.dtbl tbody tr.visitor-main:hover td { background: var(--cd); }

.chip {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 3px 8px; border-radius: 5px;
  font-size: 0.65rem; font-weight: 500;
}
.chip.sec  { background: var(--cd); border: 1px solid rgba(94,173,245,0.18); color: var(--c2); }
.chip.time { background: var(--gd); border: 1px solid rgba(74,222,128,0.18); color: var(--g); }
.chip.mob  { background: var(--yd); border: 1px solid rgba(252,211,77,0.18); color: var(--y); }
.chip.desk { background: var(--cd); border: 1px solid rgba(94,173,245,0.14); color: var(--c); }
.chip.tab  { background: var(--pd); border: 1px solid rgba(192,132,252,0.18); color: var(--p); }

.tbl-prog { height: 3px; background: var(--s3); border-radius: 99px; min-width: 70px; }
.tbl-prog-fill { height: 100%; border-radius: 99px; background: linear-gradient(90deg, var(--c), #2563eb); }

.ip-txt { color: var(--c); font-size: 0.68rem; font-family: monospace; }
.loc-city { font-size: 0.73rem; color: var(--tx); }
.loc-sub  { font-size: 0.63rem; color: var(--txm); }
.time-val { color: var(--g); font-size: 0.72rem; }
.ref-txt  { font-size: 0.67rem; max-width: 100px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block; }
.ts-txt   { font-size: 0.66rem; color: var(--txm); }

/* ═══════════════════════════════════
   EXPAND BUTTON (per-visitor sections)
═══════════════════════════════════ */
.expand-btn {
  display: inline-flex; align-items: center; justify-content: center;
  width: 22px; height: 22px; border-radius: 5px;
  background: var(--s3); border: 1px solid var(--bdr2);
  color: var(--txd); font-size: 0.62rem; cursor: pointer;
  transition: all .18s; flex-shrink: 0;
}
.expand-btn:hover { border-color: var(--c); color: var(--c); background: var(--cd); }
.expand-btn.open  { background: var(--cd); border-color: rgba(94,173,245,0.22); color: var(--c2); transform: rotate(90deg); }
.expand-btn.no-data { opacity: 0.3; cursor: default; }
.expand-btn.no-data:hover { border-color: var(--bdr2); color: var(--txd); background: var(--s3); transform: none; }

/* ═══════════════════════════════════
   VISITOR DETAIL ROW (section breakdown)
═══════════════════════════════════ */
.visitor-detail-row { display: none; }
.visitor-detail-row.open { display: table-row; }
.visitor-detail-row td {
  background: var(--s2) !important;
  padding: 0 !important;
  border-bottom: 1px solid var(--bdr) !important;
}

.section-breakdown {
  padding: 14px 16px 16px;
  animation: fadeInDetail .22s ease;
}
@keyframes fadeInDetail {
  from { opacity:0; transform: translateY(-6px); }
  to   { opacity:1; transform: translateY(0); }
}

.section-breakdown-header {
  display: flex; align-items: center; gap: 8px;
  margin-bottom: 12px;
  font-size: 0.64rem; letter-spacing: 1.5px; text-transform: uppercase;
  color: var(--c); font-weight: 700;
}
.section-breakdown-header i { font-size: 0.68rem; }

.section-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
  gap: 8px;
}

.section-card {
  background: var(--s1);
  border: 1px solid var(--bdr2);
  border-radius: 9px;
  padding: 11px 13px;
  transition: border-color .15s, transform .15s;
  position: relative; overflow: hidden;
}
.section-card:hover { border-color: var(--bdr); transform: translateY(-1px); }
.section-card::before {
  content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px;
}
/* Color-coded top border per section accent */
.section-card.acc-c::before  { background: var(--c); }
.section-card.acc-g::before  { background: var(--g); }
.section-card.acc-p::before  { background: var(--p); }
.section-card.acc-y::before  { background: var(--y); }
.section-card.acc-o::before  { background: var(--o); }
.section-card.acc-r::before  { background: var(--r); }
.section-card.acc-teal::before { background: #2dd4bf; }
.section-card.acc-pink::before { background: #f472b6; }

.section-card-name {
  font-size: 0.7rem; font-weight: 700; color: var(--tx);
  margin-bottom: 8px;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}

.section-card-time {
  font-size: 1.05rem; font-weight: 900;
  margin-bottom: 6px;
}
.acc-c .section-card-time  { color: var(--c2); }
.acc-g .section-card-time  { color: var(--g); }
.acc-p .section-card-time  { color: var(--p); }
.acc-y .section-card-time  { color: var(--y); }
.acc-o .section-card-time  { color: var(--o); }
.acc-r .section-card-time  { color: var(--r); }
.acc-teal .section-card-time { color: #2dd4bf; }
.acc-pink .section-card-time { color: #f472b6; }

/* Mini progress bar within each section card */
.section-card-bar {
  height: 3px; background: var(--s3); border-radius: 99px; overflow: hidden;
}
.section-card-bar-fill {
  height: 100%; border-radius: 99px;
  transition: width 1s cubic-bezier(0.22,1,0.36,1);
}
.acc-c .section-card-bar-fill  { background: var(--c); }
.acc-g .section-card-bar-fill  { background: var(--g); }
.acc-p .section-card-bar-fill  { background: var(--p); }
.acc-y .section-card-bar-fill  { background: var(--y); }
.acc-o .section-card-bar-fill  { background: var(--o); }
.acc-r .section-card-bar-fill  { background: var(--r); }
.acc-teal .section-card-bar-fill { background: #2dd4bf; }
.acc-pink .section-card-bar-fill { background: #f472b6; }

.section-no-data {
  font-size: 0.72rem; color: var(--txm);
  display: flex; align-items: center; gap: 7px; padding: 8px 0;
}
.section-no-data i { font-size: 0.85rem; opacity: 0.4; }

/* ═══════════════════════════════════
   TIMEZONES PANEL
═══════════════════════════════════ */
.tz-panel {
  background: var(--s1);
  border: 1px solid var(--bdr2);
  border-radius: var(--rad);
  padding: 18px;
  margin-bottom: 22px;
  box-shadow: var(--shadow-s);
}
.tz-clocks {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: 9px;
}
@media (max-width: 480px) {
  .tz-clocks { grid-template-columns: repeat(2, 1fr); gap: 7px; }
  .tz-time { font-size: 1.1rem; }
}
.tz-clock {
  background: var(--s2);
  border: 1px solid var(--bdr2);
  border-radius: var(--rads);
  padding: 12px 14px;
  text-align: center;
  transition: border-color .2s, transform .2s;
}
.tz-clock:hover { border-color: var(--c); transform: translateY(-2px); }
.tz-city { font-size: 0.65rem; color: var(--txm); text-transform: uppercase; letter-spacing: 1.2px; margin-bottom: 5px; }
.tz-time { font-size: 1.35rem; font-weight: 900; color: var(--c2); font-variant-numeric: tabular-nums; }
.tz-date { font-size: 0.62rem; color: var(--txm); margin-top: 3px; }
.tz-flag { font-size: 1rem; margin-bottom: 4px; }

/* ═══════════════════════════════════
   EMPTY / ERROR
═══════════════════════════════════ */
.empty {
  text-align: center; padding: 30px 16px;
  color: var(--txm); font-size: 0.78rem;
}
.empty i { font-size: 1.6rem; display: block; margin-bottom: 9px; opacity: 0.35; }
.err-box {
  background: rgba(248,113,113,0.07);
  border: 1px solid rgba(248,113,113,0.22);
  border-radius: var(--rads); padding: 12px 16px;
  color: var(--r); margin-bottom: 20px; font-size: 0.78rem;
}

/* ═══════════════════════════════════
   SEARCH / FILTER BAR
═══════════════════════════════════ */
.filter-bar {
  display: flex; align-items: center; gap: 8px;
  margin-bottom: 12px; flex-wrap: wrap;
}
.filter-input {
  flex: 1; min-width: 140px;
  background: var(--s2); border: 1px solid var(--bdr2);
  padding: 7px 12px; border-radius: var(--rads);
  font-size: 0.73rem; color: var(--tx); font-family: 'Zen Maru Gothic', sans-serif;
  outline: none; transition: all .16s;
}
.filter-input:focus { border-color: var(--c); }
.filter-input::placeholder { color: var(--txm); }

/* ═══════════════════════════════════
   SCROLL TO TOP
═══════════════════════════════════ */
#scrollTop {
  position: fixed; bottom: 20px; right: 20px;
  width: 36px; height: 36px;
  background: var(--c); color: #fff;
  border: none; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; font-size: 0.78rem;
  box-shadow: 0 4px 16px rgba(94,173,245,0.35);
  opacity: 0; transform: translateY(10px);
  transition: all .25s;
  z-index: 999;
}
#scrollTop.visible { opacity: 1; transform: translateY(0); }
#scrollTop:hover { transform: translateY(-3px); }

[data-theme="light"] #worldMap { filter: invert(0.9) hue-rotate(185deg) brightness(1.05); }

/* ═══════════════════════════════════
   DATE FILTER INPUTS
═══════════════════════════════════ */
.date-filter-group {
  display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
}
.date-input {
  background: var(--s2); border: 1px solid var(--bdr2);
  padding: 6px 10px; border-radius: var(--rads);
  font-size: 0.7rem; color: var(--tx); font-family: 'Zen Maru Gothic', sans-serif;
  outline: none; transition: all .16s;
  color-scheme: dark;
}
[data-theme="light"] .date-input { color-scheme: light; }
.date-input:focus { border-color: var(--c); }
.date-sep { font-size: 0.65rem; color: var(--txm); }
.quick-date-btn {
  padding: 5px 9px; border-radius: var(--rads);
  background: var(--s3); border: 1px solid var(--bdr2);
  font-size: 0.62rem; color: var(--txd); cursor: pointer;
  transition: all .15s; font-family: 'Zen Maru Gothic', sans-serif;
  white-space: nowrap;
}
.quick-date-btn:hover, .quick-date-btn.active {
  background: var(--cd); border-color: rgba(94,173,245,0.22); color: var(--c2);
}
.filter-stats {
  font-size: 0.65rem; color: var(--txm);
  padding: 4px 10px; background: var(--s3);
  border: 1px solid var(--bdr2); border-radius: var(--rads);
  white-space: nowrap;
}
.filter-stats strong { color: var(--c2); }

/* ═══════════════════════════════════
   DELETE / TRASH BUTTON
═══════════════════════════════════ */
.delete-row-btn {
  display: inline-flex; align-items: center; justify-content: center;
  width: 22px; height: 22px; border-radius: 5px;
  background: transparent; border: 1px solid transparent;
  color: var(--txm); font-size: 0.6rem; cursor: pointer;
  transition: all .16s; flex-shrink: 0;
}
.delete-row-btn:hover {
  background: rgba(248,113,113,0.1);
  border-color: rgba(248,113,113,0.22);
  color: var(--r);
  transform: scale(1.1);
}

/* ═══════════════════════════════════
   PAGINATION
═══════════════════════════════════ */
.pagination-bar {
  display: flex; align-items: center; justify-content: space-between;
  margin-top: 14px; flex-wrap: wrap; gap: 8px;
}
.pagination-info { font-size: 0.65rem; color: var(--txm); }
.pagination-info strong { color: var(--tx); }
.pagination-controls { display: flex; align-items: center; gap: 4px; }
.pg-btn {
  min-width: 30px; height: 30px; padding: 0 6px;
  display: inline-flex; align-items: center; justify-content: center;
  border-radius: var(--rads); border: 1px solid var(--bdr2);
  background: var(--s2); color: var(--txd);
  font-size: 0.7rem; cursor: pointer; transition: all .15s;
  font-family: 'Zen Maru Gothic', sans-serif;
}
.pg-btn:hover:not(:disabled) { border-color: var(--c); color: var(--c); background: var(--cd); }
.pg-btn.active { background: var(--cd); border-color: rgba(94,173,245,0.3); color: var(--c2); font-weight: 700; }
.pg-btn:disabled { opacity: 0.35; cursor: default; }
.pg-ellipsis { font-size: 0.7rem; color: var(--txm); padding: 0 4px; }
.per-page-select {
  font-size: 0.68rem; color: var(--txd);
  background: var(--s2); border: 1px solid var(--bdr2);
  padding: 4px 7px; border-radius: var(--rads);
  cursor: pointer; font-family: 'Zen Maru Gothic', sans-serif;
  outline: none; transition: all .16s;
}
.per-page-select:hover { border-color: var(--c); }

/* ═══════════════════════════════════
   TRASH MODAL
═══════════════════════════════════ */
.trash-modal-backdrop {
  display: none;
  position: fixed; inset: 0;
  background: rgba(0,0,0,0.6);
  z-index: 500;
  backdrop-filter: blur(4px);
  align-items: center; justify-content: center;
}
.trash-modal-backdrop.open { display: flex; }
.trash-modal {
  background: var(--s1);
  border: 1px solid var(--bdr2);
  border-radius: 16px;
  width: min(680px, 94vw);
  max-height: 80vh;
  display: flex; flex-direction: column;
  box-shadow: 0 24px 60px rgba(0,0,0,0.5);
  animation: modalIn .22s cubic-bezier(0.34,1.56,0.64,1);
  overflow: hidden;
}
@keyframes modalIn {
  from { opacity:0; transform:scale(0.92) translateY(20px); }
  to   { opacity:1; transform:scale(1) translateY(0); }
}
.trash-modal-head {
  display: flex; align-items: center; justify-content: space-between;
  padding: 18px 20px 14px;
  border-bottom: 1px solid var(--bdr);
  flex-shrink: 0;
}
.trash-modal-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 0.82rem; font-weight: 700; color: var(--tx);
}
.trash-modal-title i { color: var(--r); }
.trash-count-badge {
  font-size: 0.6rem; padding: 2px 8px; border-radius: 20px;
  background: rgba(248,113,113,0.12); border: 1px solid rgba(248,113,113,0.22);
  color: var(--r); font-weight: 700;
}
.trash-modal-actions {
  display: flex; align-items: center; gap: 7px;
}
.trash-action-btn {
  display: flex; align-items: center; gap: 5px;
  padding: 6px 12px; border-radius: var(--rads);
  font-size: 0.7rem; cursor: pointer; border: 1px solid;
  font-family: 'Zen Maru Gothic', sans-serif; transition: all .16s;
}
.trash-action-btn.restore {
  background: var(--gd); border-color: rgba(74,222,128,0.22); color: var(--g);
}
.trash-action-btn.restore:hover { background: rgba(74,222,128,0.2); }
.trash-action-btn.clear {
  background: rgba(248,113,113,0.08); border-color: rgba(248,113,113,0.22); color: var(--r);
}
.trash-action-btn.clear:hover { background: rgba(248,113,113,0.15); }
.trash-close-btn {
  width: 30px; height: 30px;
  display: flex; align-items: center; justify-content: center;
  background: var(--s3); border: 1px solid var(--bdr2);
  border-radius: 7px; cursor: pointer; color: var(--txd);
  font-size: 0.75rem; transition: all .15s;
}
.trash-close-btn:hover { color: var(--r); border-color: rgba(248,113,113,0.3); }
.trash-modal-body {
  flex: 1; overflow-y: auto; padding: 14px 20px 18px;
}
.trash-modal-body::-webkit-scrollbar { width: 4px; }
.trash-modal-body::-webkit-scrollbar-thumb { background: var(--bdr); border-radius: 99px; }
.trash-empty {
  text-align: center; padding: 40px 16px;
  color: var(--txm); font-size: 0.78rem;
}
.trash-empty i { font-size: 2rem; display: block; margin-bottom: 10px; opacity: 0.25; }
.trash-item {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 12px;
  background: var(--s2); border: 1px solid var(--bdr2);
  border-radius: 9px; margin-bottom: 7px;
  transition: border-color .15s;
}
.trash-item:hover { border-color: var(--bdr); }
.trash-item-info { flex: 1; min-width: 0; }
.trash-item-ip { font-size: 0.72rem; color: var(--c); font-family: monospace; }
.trash-item-meta { font-size: 0.63rem; color: var(--txm); margin-top: 2px; }
.trash-item-actions { display: flex; gap: 5px; flex-shrink: 0; }
.ti-btn {
  padding: 4px 9px; border-radius: 5px;
  font-size: 0.62rem; cursor: pointer; border: 1px solid;
  font-family: 'Zen Maru Gothic', sans-serif; transition: all .14s;
}
.ti-btn.restore { background: var(--gd); border-color: rgba(74,222,128,0.2); color: var(--g); }
.ti-btn.restore:hover { background: rgba(74,222,128,0.2); }
.ti-btn.perm-del { background: rgba(248,113,113,0.08); border-color: rgba(248,113,113,0.2); color: var(--r); }
.ti-btn.perm-del:hover { background: rgba(248,113,113,0.15); }

/* Trash sidebar badge */
.trash-nav-badge {
  margin-left: auto; font-size: 0.56rem;
  padding: 1px 5px; border-radius: 20px;
  background: rgba(248,113,113,0.12);
  border: 1px solid rgba(248,113,113,0.22);
  color: var(--r); font-weight: 700;
  display: none;
}
.trash-nav-badge.has-items { display: inline; }

@keyframes fadeInUp {
  from { opacity:0; transform: translateY(16px); }
  to   { opacity:1; transform: translateY(0); }
}
.kpi { animation: fadeInUp .4s ease both; }
.kpi:nth-child(1){ animation-delay:.05s; }
.kpi:nth-child(2){ animation-delay:.10s; }
.kpi:nth-child(3){ animation-delay:.15s; }
.kpi:nth-child(4){ animation-delay:.20s; }
.kpi:nth-child(5){ animation-delay:.25s; }
</style>
</head>
<body>

<div class="sb-overlay" id="sbOverlay" onclick="closeSidebar()"></div>

<!-- ═══════════ SIDEBAR ═══════════ -->
<aside class="sidebar" id="sidebar">
  <div class="sb-logo">
    <div class="sb-logo-icon"><i class="fas fa-chart-line"></i></div>
    <div class="sb-logo-txt">
      <strong>MDW Analytics</strong>
      <small>Dashboard v2</small>
    </div>
  </div>

  <nav class="sb-nav">
    <div class="sb-group">Overview</div>
    <a href="#overview" class="sb-item on" onclick="closeSidebar()"><i class="fas fa-gauge-high"></i> Key Metrics</a>
    <a href="#traffic"  class="sb-item" onclick="closeSidebar()"><i class="fas fa-chart-area"></i> Traffic Trend</a>
    <a href="#heatmap"  class="sb-item" onclick="closeSidebar()"><i class="fas fa-clock"></i> Hourly Heatmap</a>

    <div class="sb-group">Geo</div>
    <a href="#map"      class="sb-item" onclick="closeSidebar()"><i class="fas fa-earth-asia"></i> World Map</a>
    <a href="#audience" class="sb-item" onclick="closeSidebar()"><i class="fas fa-users"></i> Audience</a>
    <a href="#domains"  class="sb-item" onclick="closeSidebar()"><i class="fas fa-globe"></i> Domains</a>

    <div class="sb-group">Engagement</div>
    <a href="#referrers" class="sb-item" onclick="closeSidebar()"><i class="fas fa-link"></i> Referrers</a>
    <a href="#pages" class="sb-item" onclick="closeSidebar()">
    <i class="fas fa-file-lines"></i> Top Pages
</a>
    <a href="#sections" class="sb-item" onclick="closeSidebar()"><i class="fas fa-layer-group"></i> Sections</a>
    <a href="#recent"   class="sb-item" onclick="closeSidebar()"><i class="fas fa-user-clock"></i> Recent Visitors <span class="sb-pill">LIVE</span></a>

    <div class="sb-group">Domain Filter</div>
   <a href="?domain=mdigitalwork.com" class="sb-item <?= $activeDomain === 'mdigitalwork.com' ? 'on' : '' ?>">
  <i class="fas fa-globe" style="color:var(--c)"></i>
  mdigitalwork.com
</a>
    <a href="?domain=landing.mdigitalwork.com" class="sb-item <?= $activeDomain === 'landing.mdigitalwork.com' ? 'on' : '' ?>">
  <i class="fas fa-globe" style="color:var(--p)"></i>
  landing.mdigitalwork.com
</a>
    <?php if ($activeDomain): ?><a href="?" class="sb-item" style="color:var(--r)"><i class="fas fa-xmark"></i> Clear Domain Filter</a><?php endif; ?>
    <div class="sb-group">Tools</div>
    <a href="#timezones" class="sb-item" onclick="closeSidebar()"><i class="fas fa-earth-americas"></i> World Clocks</a>
    <a href="chat-dashboard.php" class="sb-item"><i class="fas fa-comments"></i> Chat Dashboard</a>
    <a href="#" class="sb-item" onclick="closeSidebar(); openTrash(); return false;">
      <i class="fas fa-trash-can" style="color:var(--r)"></i> Trash
      <span class="trash-nav-badge" id="trashNavBadge">0</span>
    </a>
  </nav>

  <div class="sb-footer">
    <a href="logout.php"><i class="fas fa-right-from-bracket"></i> Logout</a>
  </div>
</aside>

<!-- ═══════════ MAIN ═══════════ -->
<div class="main">

  <header class="topbar">
    <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">
      <i class="fas fa-bars"></i>
    </button>
    <div class="topbar-title">Analytics <span>/ Overview</span></div>
    <div class="topbar-right">
      <div class="live-chip"><span class="live-dot"></span> <span class="live-label">Live</span></div>
      <select class="tz-select" id="tzSelect" onchange="updateTzClocks()">
        <option value="Asia/Kolkata">🇮🇳 IST</option>
        <option value="America/New_York">🇺🇸 EST</option>
        <option value="America/Chicago">🇺🇸 CST</option>
        <option value="America/Los_Angeles">🇺🇸 PST</option>
        <option value="Europe/London">🇬🇧 GMT</option>
        <option value="Europe/Berlin">🇩🇪 CET</option>
        <option value="Asia/Tokyo">🇯🇵 JST</option>
        <option value="Asia/Dubai">🇦🇪 GST</option>
        <option value="UTC">🌐 UTC</option>
      </select>
      <div id="tb-clock"></div>
      <button class="theme-toggle" id="themeToggle" title="Toggle theme">
        <i class="fas fa-moon"></i>
      </button>
      <button class="tb-btn" onclick="location.reload()"><i class="fas fa-rotate-right"></i> <span>Refresh</span></button>
    </div>
  </header>

  <div class="page">

    <?php if (isset($dbError)): ?>
    <div class="err-box">
      <i class="fas fa-triangle-exclamation"></i>
      DB Error: <?= htmlspecialchars($dbError) ?>
      &nbsp;·&nbsp;<small>Schema check → <code>schema.sql</code></small>
    </div>
    <?php endif; ?>

    <?php if ($activeDomain): ?>
    <div style="background:linear-gradient(135deg,rgba(94,173,245,0.08),rgba(192,132,252,0.08));border:1px solid rgba(94,173,245,0.2);border-radius:var(--rad);padding:12px 18px;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;"><div style="display:flex;align-items:center;gap:10px;font-size:0.8rem;"><i class="fas fa-filter" style="color:var(--c)"></i><span style="color:var(--txd)">Filtering by domain:</span><strong style="color:var(--c2)"><?= htmlspecialchars($activeDomain) ?></strong></div><a href="?" style="font-size:0.72rem;color:var(--r);text-decoration:none;background:rgba(248,113,113,0.08);border:1px solid rgba(248,113,113,0.2);padding:4px 12px;border-radius:20px;"><i class="fas fa-xmark"></i> Clear Filter</a></div>
    <?php endif; ?>

    <div id="domains" class="slabel"><span class="slabel-txt"><i class="fas fa-globe"></i> &nbsp;Domain Breakdown</span></div>
    <div class="card" style="margin-bottom:20px;">
        <div class="card-head"><div class="card-title"><i class="fas fa-sitemap"></i> Traffic by Domain</div><span class="card-badge"><?= count($domainStats ?? []) ?> domains</span></div>
        <?php if (!empty($domainStats)): $maxDV = max(array_column($domainStats, 'visits')); ?>
        <div class="tbl-wrap"><table class="dtbl"><thead><tr><th>Domain</th><th>Total Visits</th><th>Unique IPs</th><th>Avg. Time</th><th>Traffic Share</th><th>Filter</th></tr></thead><tbody>
        <?php foreach ($domainStats as $ds): $pct = $maxDV > 0 ? round($ds['visits'] / $maxDV * 100) : 0; $isActive = ($activeDomain === $ds['domain'] || $activeDomain === preg_replace('/^www\./', '', $ds['domain'])); ?>
        <tr><td><div style="display:flex;align-items:center;gap:8px;"><div style="width:28px;height:28px;border-radius:7px;background:var(--cd);border:1px solid var(--bdr);display:flex;align-items:center;justify-content:center;font-size:0.7rem;color:var(--c);flex-shrink:0;"><i class="fas fa-globe"></i></div><span style="font-size:0.76rem;color:var(--tx);font-weight:600;"><?= htmlspecialchars($ds['domain'] ?: 'Unknown') ?></span></div></td><td style="color:var(--c2);font-weight:700;"><?= number_format($ds['visits']) ?></td><td style="color:var(--txd)"><?= number_format($ds['unique_visitors']) ?></td><td><span class="chip time"><i class="fas fa-stopwatch"></i> <?= fmtTime((int)$ds['avg_time']) ?></span></td><td style="min-width:120px;"><div style="display:flex;align-items:center;gap:8px;"><div class="tbl-prog" style="flex:1;"><div class="tbl-prog-fill" style="width:<?= $pct ?>%"></div></div><span style="font-size:0.65rem;color:var(--txm);min-width:28px;"><?= $pct ?>%</span></div></td><td><?php if ($isActive): ?><a href="?" style="font-size:0.65rem;color:var(--r);text-decoration:none;background:rgba(248,113,113,0.08);border:1px solid rgba(248,113,113,0.18);padding:3px 9px;border-radius:6px;display:inline-flex;align-items:center;gap:4px;"><i class="fas fa-xmark"></i> Clear</a><?php else: ?><a href="?domain=<?= urlencode($ds['domain']) ?>" style="font-size:0.65rem;color:var(--c);text-decoration:none;background:var(--cd);border:1px solid rgba(94,173,245,0.18);padding:3px 9px;border-radius:6px;display:inline-flex;align-items:center;gap:4px;"><i class="fas fa-filter"></i> Filter</a><?php endif; ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
        <?php else: ?><div class="empty"><i class="fas fa-globe"></i>Koi domain data nahi mila. Track.php se data aane ke baad yahan dikhega.</div><?php endif; ?>
    </div>
    <!-- ══ KPI CARDS ══ -->
    <div id="overview" class="slabel"><span class="slabel-txt"><i class="fas fa-bolt"></i> &nbsp;Key Metrics</span></div>
    <div class="kpi-row">
      <div class="kpi kc">
        <div class="kpi-ico"><i class="fas fa-users"></i></div>
        <div class="kpi-lbl">Today's Visitors</div>
        <div class="kpi-val"><?= number_format($today ?? 0) ?></div>
        <div class="kpi-sub">Active sessions today</div>
        <i class="fas fa-users kpi-bg-ico"></i>
      </div>
      <div class="kpi kg">
        <div class="kpi-ico"><i class="fas fa-calendar-day"></i></div>
        <div class="kpi-lbl">This Month</div>
        <div class="kpi-val"><?= number_format($month ?? 0) ?></div>
        <div class="kpi-sub"><?= date('F Y') ?></div>
        <i class="fas fa-calendar kpi-bg-ico"></i>
      </div>
      <div class="kpi kp">
        <div class="kpi-ico"><i class="fas fa-globe"></i></div>
        <div class="kpi-lbl">Total Visitors</div>
        <div class="kpi-val"><?= number_format($total ?? 0) ?></div>
        <div class="kpi-sub"><?= number_format($uniqueIPs ?? 0) ?> unique IPs</div>
        <i class="fas fa-globe kpi-bg-ico"></i>
      </div>
      <div class="kpi ky">
        <div class="kpi-ico"><i class="fas fa-stopwatch"></i></div>
        <div class="kpi-lbl">Avg. Time on Page</div>
        <div class="kpi-val"><?= fmtTime($avgTime) ?></div>
        <div class="kpi-sub">Per session average</div>
        <i class="fas fa-hourglass kpi-bg-ico"></i>
      </div>
      <div class="kpi kr">
        <div class="kpi-ico"><i class="fas fa-person-running"></i></div>
        <div class="kpi-lbl">Bounce Rate</div>
        <div class="kpi-val"><?= $bounceRate ?>%</div>
        <div class="kpi-sub">Sessions under 10s</div>
        <?php
          $trendClass = $weekChange > 0 ? 'up' : ($weekChange < 0 ? 'down' : 'flat');
          $trendIcon  = $weekChange > 0 ? 'fa-arrow-up' : ($weekChange < 0 ? 'fa-arrow-down' : 'fa-minus');
        ?>
        <i class="fas fa-chart-pie kpi-bg-ico"></i>
      </div>
    </div>

    <!-- ══ CHARTS ROW ══ -->
    <div id="traffic" class="slabel"><span class="slabel-txt"><i class="fas fa-chart-area"></i> &nbsp;Traffic Trend</span></div>
    <div class="charts-row">
      <div class="card">
        <div class="card-head">
          <div class="card-title"><i class="fas fa-chart-area"></i> Daily Visitors — Last 14 Days</div>
          <div style="display:flex;align-items:center;gap:8px;">
            <?php if ($lastWeek > 0): ?>
            <span class="kpi-trend <?= $trendClass ?>">
              <i class="fas <?= $trendIcon ?>"></i>
              <?= abs($weekChange) ?>% vs last week
            </span>
            <?php endif; ?>
            <span class="card-badge">14d</span>
          </div>
        </div>
        <canvas id="dailyChart"></canvas>
      </div>
      <div class="card">
        <div class="card-head">
          <div class="card-title"><i class="fas fa-display"></i> Device Split</div>
        </div>
        <canvas id="deviceChart"></canvas>
      </div>
    </div>

    <!-- ══ HOURLY HEATMAP ══ -->
    <div id="heatmap" class="slabel"><span class="slabel-txt"><i class="fas fa-clock"></i> &nbsp;Hourly Traffic — Today</span></div>
    <div class="card" style="margin-bottom:22px;">
      <div class="card-head">
        <div class="card-title"><i class="fas fa-clock"></i> Traffic by Hour</div>
        <span class="card-badge"><?= date('d M Y') ?></span>
      </div>
      <?php
        $hourMap = [];
        foreach(($hourly ?? []) as $h) $hourMap[(int)$h['hr']] = (int)$h['cnt'];
        $maxH = max(array_values($hourMap) ?: [1]);
      ?>
      <div class="hmap-scroll">
        <div class="hmap">
          <?php for ($hr = 0; $hr < 24; $hr++):
            $cnt = $hourMap[$hr] ?? 0;
            $alpha = $maxH > 0 ? (0.07 + ($cnt / $maxH) * 0.85) : 0.07;
            $bg = "rgba(94,173,245,{$alpha})";
          ?>
          <div class="hmap-cell" style="background:<?= $bg ?>">
            <div class="hmap-tip"><?= sprintf('%02d:00', $hr) ?> — <?= $cnt ?> visitor<?= $cnt !== 1 ? 's' : '' ?></div>
          </div>
          <?php endfor; ?>
        </div>
        <div class="hmap-labels">
          <?php for($hr=0;$hr<24;$hr++): ?>
          <div class="hmap-lbl"><?= $hr ?></div>
          <?php endfor; ?>
        </div>
      </div>
    </div>

    <!-- ══ WORLD MAP ══ -->
    <div id="map" class="slabel"><span class="slabel-txt"><i class="fas fa-earth-asia"></i> &nbsp;Visitor Geo Map</span></div>
    <div class="map-wrap">
      <canvas id="worldMap"></canvas>
      <div class="map-overlay map-title"><i class="fas fa-location-dot"></i> Live Visitor Locations</div>
      <div class="map-overlay map-count">
        <strong><?= count($mapPoints ?? []) ?></strong> geo points
      </div>
      <div class="map-overlay map-legend">
        <div class="ml-item"><div class="ml-dot" style="background:#5eadf5"></div> 1–5</div>
        <div class="ml-item"><div class="ml-dot" style="background:#fcd34d"></div> 6–19</div>
        <div class="ml-item"><div class="ml-dot" style="background:#f87171"></div> 20+</div>
      </div>
    </div>

    <!-- ══ WORLD CLOCKS ══ -->
    <div id="timezones" class="slabel"><span class="slabel-txt"><i class="fas fa-earth-americas"></i> &nbsp;World Clocks</span></div>
    <div class="tz-panel">
      <div class="card-head">
        <div class="card-title"><i class="fas fa-clock"></i> Global Timezones</div>
        <span class="card-badge">Live</span>
      </div>
      <div class="tz-clocks" id="tzClocks"></div>
    </div>

    <!-- ══ AUDIENCE ══ -->
    <div id="audience" class="slabel"><span class="slabel-txt"><i class="fas fa-users"></i> &nbsp;Audience Breakdown</span></div>
    <div class="three-col">
      <div class="card">
        <div class="card-head">
          <div class="card-title"><i class="fas fa-flag"></i> Top Countries</div>
          <span class="card-badge"><?= count($countries ?? []) ?></span>
        </div>
        <?php if (!empty($countries)): $mx = $countries[0]['cnt']; ?>
        <div class="bar-list">
          <?php foreach($countries as $c): ?>
          <div>
            <div class="bi-head">
              <span class="bi-name"><?= htmlspecialchars($c['country']) ?></span>
              <span class="bi-num"><?= $c['cnt'] ?></span>
            </div>
            <div class="bar-track"><div class="bf c" style="width:<?= round($c['cnt']/$mx*100) ?>%"></div></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?><div class="empty"><i class="fas fa-globe"></i>No data yet</div><?php endif; ?>
      </div>

      <div class="card">
        <div class="card-head">
          <div class="card-title"><i class="fas fa-window-maximize"></i> Browsers</div>
        </div>
        <?php if (!empty($browsers)): $mx = $browsers[0]['cnt']; ?>
        <div class="bar-list">
          <?php foreach($browsers as $b): ?>
          <div>
            <div class="bi-head">
              <span class="bi-name"><?= htmlspecialchars($b['browser']) ?></span>
              <span class="bi-num"><?= $b['cnt'] ?></span>
            </div>
            <div class="bar-track"><div class="bf g" style="width:<?= round($b['cnt']/$mx*100) ?>%"></div></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?><div class="empty"><i class="fas fa-window-maximize"></i>No data yet</div><?php endif; ?>
      </div>

      <div class="card">
        <div class="card-head">
          <div class="card-title"><i class="fas fa-laptop-code"></i> Operating Systems</div>
        </div>
        <?php if (!empty($osData)): $mx = $osData[0]['cnt']; ?>
        <div class="bar-list">
          <?php foreach($osData as $o): ?>
          <div>
            <div class="bi-head">
              <span class="bi-name"><?= htmlspecialchars($o['os']) ?></span>
              <span class="bi-num"><?= $o['cnt'] ?></span>
            </div>
            <div class="bar-track"><div class="bf p" style="width:<?= round($o['cnt']/$mx*100) ?>%"></div></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?><div class="empty"><i class="fas fa-laptop"></i>No data yet</div><?php endif; ?>
      </div>
    </div>

    <!-- ══ REFERRERS ══ -->
    <div id="referrers" class="slabel"><span class="slabel-txt"><i class="fas fa-link"></i> &nbsp;Top Referrers</span></div>
    <div class="two-col" style="margin-bottom:22px;">
      <div class="card">
        <div class="card-head">
          <div class="card-title"><i class="fas fa-share-nodes"></i> Traffic Sources</div>
          <span class="card-badge"><?= count($referrers ?? []) ?></span>
        </div>
        <?php if (!empty($referrers)): $mx = $referrers[0]['cnt']; ?>
        <div class="bar-list">
          <?php foreach($referrers as $ref):
            $host = parse_url($ref['referrer'], PHP_URL_HOST) ?: $ref['referrer'];
          ?>
          <div>
            <div class="bi-head">
              <span class="bi-name" title="<?= htmlspecialchars($ref['referrer']) ?>"><?= htmlspecialchars($host) ?></span>
              <span class="bi-num"><?= $ref['cnt'] ?></span>
            </div>
            <div class="bar-track"><div class="bf o" style="width:<?= round($ref['cnt']/$mx*100) ?>%"></div></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?><div class="empty"><i class="fas fa-link"></i>No referrer data yet</div><?php endif; ?>
      </div>

      <div class="card">
        <div class="card-head">
          <div class="card-title"><i class="fas fa-chart-pie"></i> Traffic Mix</div>
        </div>
        <canvas id="sourceChart"></canvas>
      </div>
    </div>
    
    <!-- ══ TOP PAGES ══ -->
<div id="pages" class="slabel"><span class="slabel-txt"><i class="fas fa-file"></i> &nbsp;Top Pages</span></div>
<div class="card" style="margin-bottom:22px;">
    <div class="card-head">
        <div class="card-title"><i class="fas fa-file-lines"></i> Most Visited Pages</div>
        <span class="card-badge"><?= count($topPages ?? []) ?> pages</span>
    </div>
    <?php if (!empty($topPages)): $mxP = $topPages[0]['visits']; ?>
    <div class="tbl-wrap">
    <table class="dtbl">
        <thead><tr><th>Page</th><th>Visits</th><th>Avg. Time</th><th>Traffic Share</th></tr></thead>
        <tbody>
        <?php foreach($topPages as $pg):
            $pct = $mxP > 0 ? round($pg['visits'] / $mxP * 100) : 0;
        ?>
        <tr>
            <td><span style="font-size:0.73rem;color:var(--c2);font-family:monospace;"><?= htmlspecialchars($pg['page']) ?></span></td>
            <td style="color:var(--tx);font-weight:700;"><?= number_format($pg['visits']) ?></td>
            <td><span class="chip time"><i class="fas fa-stopwatch"></i> <?= fmtTime((int)$pg['avg_time']) ?></span></td>
            <td>
                <div style="display:flex;align-items:center;gap:8px;">
                    <div class="tbl-prog" style="flex:1;"><div class="tbl-prog-fill" style="width:<?= $pct ?>%"></div></div>
                    <span style="font-size:0.65rem;color:var(--txm);min-width:28px;"><?= $pct ?>%</span>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php else: ?>
    <div class="empty"><i class="fas fa-file"></i>Page data nahi mila abhi.</div>
    <?php endif; ?>
</div>

    <!-- ══ SECTIONS (aggregate) ══ -->
    <div id="sections" class="slabel"><span class="slabel-txt"><i class="fas fa-layer-group"></i> &nbsp;Section Engagement</span></div>
    <div class="card" style="margin-bottom:22px;">
      <?php if (!empty($sections)): $mxS = $sections[0]['avg_sec']; ?>
      <div class="tbl-wrap">
      <table class="dtbl">
        <thead>
          <tr>
            <th>Section</th>
            <th>Avg. Time</th>
            <th>Views</th>
            <th style="min-width:120px">Engagement</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($sections as $s): ?>
          <tr>
            <td><span class="chip sec"><?= htmlspecialchars($s['section_id']) ?></span></td>
            <td><span class="chip time"><i class="fas fa-stopwatch"></i> <?= fmtTime($s['avg_sec']) ?></span></td>
            <td style="color:var(--tx)"><?= number_format($s['views']) ?></td>
            <td>
              <div class="tbl-prog">
                <div class="tbl-prog-fill" style="width:<?= $mxS>0?round($s['avg_sec']/$mxS*100):0 ?>%"></div>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <?php else: ?>
      <div class="empty"><i class="fas fa-layer-group"></i>Section data nahi mila abhi.</div>
      <?php endif; ?>
    </div>

    <!-- ══ RECENT VISITORS ══ -->
    <div id="recent" class="slabel"><span class="slabel-txt"><i class="fas fa-user-clock"></i> &nbsp;Recent Visitors</span></div>
    <div class="card" style="margin-bottom:16px;">

      <div class="filter-bar">
        <input type="text" class="filter-input" id="visitorSearch" placeholder="🔍  Search IP, country, city, browser…" oninput="applyFilters()"/>
        <select class="tz-select" id="deviceFilter" onchange="applyFilters()" style="display:block!important;min-width:110px;">
          <option value="">All Devices</option>
          <option value="desktop">Desktop</option>
          <option value="mobile">Mobile</option>
          <option value="tablet">Tablet</option>
        </select>
        <div class="date-filter-group">
          <input type="date" class="date-input" id="dateFrom" onchange="applyFilters()" title="From date"/>
          <span class="date-sep">→</span>
          <input type="date" class="date-input" id="dateTo" onchange="applyFilters()" title="To date"/>
          <button class="quick-date-btn active" id="qdAll"   onclick="quickDate('all')"   >All</button>
          <button class="quick-date-btn"        id="qdToday" onclick="quickDate('today')" >Today</button>
          <button class="quick-date-btn"        id="qd7"     onclick="quickDate('7')"     >7d</button>
          <button class="quick-date-btn"        id="qd30"    onclick="quickDate('30')"    >30d</button>
          <button class="quick-date-btn"        id="qdThis"  onclick="quickDate('month')" >Month</button>
        </div>
        <span class="filter-stats" id="filterStats"><strong id="filteredCount">—</strong> visitors</span>
        <button class="tb-btn" onclick="openTrash()" style="border-color:rgba(248,113,113,0.25);color:var(--r);">
          <i class="fas fa-trash-can"></i> <span>Trash</span>
          <span id="trashCountBtn" style="display:none;background:rgba(248,113,113,0.15);padding:1px 5px;border-radius:4px;font-size:0.6rem;"></span>
        </button>
      </div>

      <?php if (!empty($recent)): ?>
      <div class="tbl-wrap">
      <table class="dtbl" id="visitorsTable">
        <thead>
          <tr>
            <th style="width:30px"></th><!-- expand toggle -->
            <th>IP Address</th>
            <th>Location</th>
            <th>Device</th>
            <th>Browser / OS</th>
            <th>Time Spent</th>
            <th>Referrer</th>
            <th>Domain</th>
            <th>Visited At</th>
            <th style="width:36px"></th><!-- delete -->
          </tr>
        </thead>
        <tbody>
        <?php foreach($recent as $idx => $v):
          $dc  = match($v['device']) { 'mobile'=>'mob', 'tablet'=>'tab', default=>'desk' };
          $di  = devIcon($v['device']);
          $city    = ($v['city']   && $v['city']   !== 'Unknown') ? htmlspecialchars($v['city'])   : '';
          $region  = (!empty($v['region']) && $v['region'] !== 'Unknown') ? htmlspecialchars($v['region']) : '';
          $country = htmlspecialchars($v['country'] ?? '');
          if ($v['referrer'] === 'direct') {
            $ref = '<span style="color:var(--txm);font-style:italic">Direct</span>';
          } else {
            $host = parse_url($v['referrer'], PHP_URL_HOST) ?: $v['referrer'];
            $ref  = '<span class="ref-txt" title="'.htmlspecialchars($v['referrer']).'">'.htmlspecialchars($host).'</span>';
          }
          $sid          = htmlspecialchars($v['session_id']);
          $hasSections  = !empty($visitorSectionsMap[$v['session_id']]);
          $detailId     = 'vd-' . $idx;
        ?>

          <!-- Main visitor row -->
          <tr class="visitor-main"
              data-device="<?= strtolower(htmlspecialchars($v['device'])) ?>"
              data-date="<?= date('Y-m-d', strtotime($v['created_at'])) ?>"
              data-sid="<?= $sid ?>">
            <td>
              <button
                class="expand-btn<?= $hasSections ? '' : ' no-data' ?>"
                <?= $hasSections ? "onclick=\"toggleDetail('$detailId', this)\" title=\"Section breakdown\"" : "title='No section data'  disabled" ?>
              ><i class="fas fa-chevron-right"></i></button>
            </td>
            <td class="ip-txt"><?= htmlspecialchars($v['ip']) ?></td>
            <td>
              <div class="loc-city"><?= $city ?: ($region ?: '—') ?></div>
              <div class="loc-sub"><?php
                $parts = array_filter([$region && $city ? $region : '', $country]);
                echo implode(', ', $parts);
              ?></div>
            </td>
            <td><span class="chip <?= $dc ?>"><i class="fas <?= $di ?>"></i> <?= ucfirst(htmlspecialchars($v['device'])) ?></span></td>
            <td>
              <div style="font-size:.73rem;color:var(--tx)"><?= htmlspecialchars($v['browser']) ?></div>
              <div style="font-size:.64rem;color:var(--txm)"><?= htmlspecialchars($v['os']) ?></div>
            </td>
            <td class="time-val">
              <?= $v['total_time'] > 0 ? fmtTime($v['total_time']) : '<span style="color:var(--txm)">—</span>' ?>
            </td>
            <td><?= $ref ?></td>
            <td>
              <?php $rowDomain = $v['domain'] ?? ''; if ($rowDomain): ?>
              <a href="?domain=<?= urlencode($rowDomain) ?>" style="font-size:0.65rem;color:var(--c);text-decoration:none;background:var(--cd);border:1px solid rgba(94,173,245,0.15);padding:2px 8px;border-radius:5px;display:inline-block;"><?= htmlspecialchars(str_replace(['https://','http://','www.'], '', $rowDomain)) ?></a>
              <?php else: ?><span style="color:var(--txm);font-size:0.68rem;">—</span><?php endif; ?>
            </td>
            <td class="ts-txt"><?= date('d M, H:i', strtotime($v['created_at'])) ?></td>
            <td>
              <button class="delete-row-btn"
                onclick="trashRow(this, '<?= $sid ?>', '<?= htmlspecialchars($v['ip']) ?>', '<?= htmlspecialchars(addslashes($city ?: $country)) ?>', '<?= date('d M Y, H:i', strtotime($v['created_at'])) ?>')"
                title="Move to trash">
                <i class="fas fa-trash"></i>
              </button>
            </td>
          </tr>

          <!-- Section detail row (hidden by default) -->
          <tr class="visitor-detail-row" id="<?= $detailId ?>">
            <td colspan="10">
              <div class="section-breakdown">
                <div class="section-breakdown-header">
                  <i class="fas fa-layer-group"></i>
                  Section Journey — <?= $city ?: ($country ?: $v['ip']) ?>
                </div>

                <?php if ($hasSections):
                  $sessSections = $visitorSectionsMap[$v['session_id']];
                  $maxSecTime   = max(array_column($sessSections, 'time_spent')) ?: 1;
                ?>
                <div class="section-grid">
                  <?php foreach($sessSections as $si => $sec):
                    $acc = sectionColor($si);
                    $pct = round($sec['time_spent'] / $maxSecTime * 100);
                  ?>
                  <div class="section-card acc-<?= $acc ?>">
                    <div class="section-card-name"><?= htmlspecialchars($sec['section_id']) ?></div>
                    <div class="section-card-time"><?= fmtTime($sec['time_spent']) ?></div>
                    <div class="section-card-bar">
                      <div class="section-card-bar-fill" style="width:<?= $pct ?>%"></div>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>

                <?php else: ?>
                <div class="section-no-data">
                  <i class="fas fa-circle-info"></i>
                  Is visitor ke liye section data available nahi hai.
                </div>
                <?php endif; ?>
              </div>
            </td>
          </tr>

        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <!-- PAGINATION -->
      <div class="pagination-bar" id="paginationBar">
        <div style="display:flex;align-items:center;gap:8px;">
          <span class="pagination-info" id="pageInfo">Showing <strong id="pageFrom">—</strong>–<strong id="pageTo">—</strong> of <strong id="pageTotal">—</strong></span>
          <select class="per-page-select" id="perPageSelect" onchange="changePerPage()">
            <option value="10">10 / page</option>
            <option value="25" selected>25 / page</option>
            <option value="50">50 / page</option>
            <option value="100">100 / page</option>
          </select>
        </div>
        <div class="pagination-controls" id="pagControls"></div>
      </div>
      <?php else: ?>
      <div class="empty"><i class="fas fa-users"></i>Koi visitor nahi aaya abhi tak.</div>
      <?php endif; ?>
    </div>

  </div><!-- /page -->
</div><!-- /main -->

<!-- ═══════════ TRASH MODAL ═══════════ -->
<div class="trash-modal-backdrop" id="trashBackdrop" onclick="if(event.target===this)closeTrash()">
  <div class="trash-modal">
    <div class="trash-modal-head">
      <div class="trash-modal-title">
        <i class="fas fa-trash-can"></i>
        Trash
        <span class="trash-count-badge" id="trashCountBadge">0 items</span>
      </div>
      <div class="trash-modal-actions">
        <button class="trash-action-btn restore" onclick="restoreAll()">
          <i class="fas fa-rotate-left"></i> Restore All
        </button>
        <button class="trash-action-btn clear" onclick="clearTrash()">
          <i class="fas fa-xmark"></i> Clear All
        </button>
        <button class="trash-close-btn" onclick="closeTrash()">
          <i class="fas fa-xmark"></i>
        </button>
      </div>
    </div>
    <div class="trash-modal-body" id="trashModalBody">
      <div class="trash-empty"><i class="fas fa-trash-can"></i>Trash khali hai</div>
    </div>
  </div>
</div>

<?php
/*
  Domain filter SQL (run once if domain column does not exist):
  ALTER TABLE mdw_visitors ADD COLUMN domain VARCHAR(200) DEFAULT '' AFTER referrer;
  CREATE INDEX idx_domain ON mdw_visitors (domain);
  CREATE INDEX idx_domain_date ON mdw_visitors (domain, created_at);
*/
?>
<button id="scrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" title="Back to top">
  <i class="fas fa-arrow-up"></i>
</button>

<script>
/* ════════════════════════════════
   THEME TOGGLE
════════════════════════════════ */
var html  = document.documentElement;
var saved = localStorage.getItem('mdw_theme') || 'dark';
setTheme(saved);

function setTheme(t) {
  html.setAttribute('data-theme', t);
  localStorage.setItem('mdw_theme', t);
  var btn = document.getElementById('themeToggle');
  if (btn) {
    btn.innerHTML = t === 'dark' ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
    btn.title = t === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
  }
  if (window.dailyChartInst)  { window.dailyChartInst.destroy();  drawDailyChart(); }
  if (window.deviceChartInst) { window.deviceChartInst.destroy(); drawDeviceChart(); }
  if (window.sourceChartInst) { window.sourceChartInst.destroy(); drawSourceChart(); }
}
document.getElementById('themeToggle').addEventListener('click', function() {
  setTheme(html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
});

/* ════════════════════════════════
   SIDEBAR MOBILE
════════════════════════════════ */
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('sbOverlay').classList.toggle('show');
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sbOverlay').classList.remove('show');
}

/* ════════════════════════════════
   CLOCK
════════════════════════════════ */
function tick() {
  var tz  = document.getElementById('tzSelect')?.value || 'Asia/Kolkata';
  var now = new Date();
  var opts = { timeZone: tz, day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit', hour12:false };
  try { document.getElementById('tb-clock').textContent = now.toLocaleString('en-GB', opts).replace(',',''); }
  catch(e) { document.getElementById('tb-clock').textContent = now.toLocaleString(); }
  setTimeout(tick, 1000);
}
tick();

/* ════════════════════════════════
   WORLD CLOCKS
════════════════════════════════ */
var TZ_LIST = [
  { tz:'Asia/Kolkata',        city:'Mumbai / Delhi',  flag:'🇮🇳' },
  { tz:'America/New_York',    city:'New York',        flag:'🇺🇸' },
  { tz:'America/Los_Angeles', city:'Los Angeles',     flag:'🇺🇸' },
  { tz:'America/Chicago',     city:'Chicago',         flag:'🇺🇸' },
  { tz:'Europe/London',       city:'London',          flag:'🇬🇧' },
  { tz:'Europe/Berlin',       city:'Berlin',          flag:'🇩🇪' },
  { tz:'Asia/Tokyo',          city:'Tokyo',           flag:'🇯🇵' },
  { tz:'Asia/Dubai',          city:'Dubai',           flag:'🇦🇪' },
  { tz:'Asia/Singapore',      city:'Singapore',       flag:'🇸🇬' },
  { tz:'Australia/Sydney',    city:'Sydney',          flag:'🇦🇺' },
  { tz:'UTC',                 city:'UTC',             flag:'🌐' },
  { tz:'America/Sao_Paulo',   city:'São Paulo',       flag:'🇧🇷' },
];

function buildTzClocks() {
  document.getElementById('tzClocks').innerHTML = TZ_LIST.map(function(t) {
    return '<div class="tz-clock" id="tz-' + t.tz.replace(/\//g,'_') + '">' +
      '<div class="tz-flag">' + t.flag + '</div>' +
      '<div class="tz-city">' + t.city + '</div>' +
      '<div class="tz-time">--:--:--</div>' +
      '<div class="tz-date"></div>' +
    '</div>';
  }).join('');
}

function updateTzClocks() {
  var now = new Date();
  TZ_LIST.forEach(function(t) {
    var el = document.getElementById('tz-' + t.tz.replace(/\//g,'_'));
    if (!el) return;
    try {
      el.querySelector('.tz-time').textContent = now.toLocaleTimeString('en-GB', { timeZone:t.tz, hour:'2-digit', minute:'2-digit', second:'2-digit', hour12:false });
      el.querySelector('.tz-date').textContent = now.toLocaleDateString('en-GB',  { timeZone:t.tz, day:'2-digit', month:'short', weekday:'short' });
    } catch(e) {}
  });
}

buildTzClocks(); updateTzClocks(); setInterval(updateTzClocks, 1000);

/* ════════════════════════════════
   SCROLL TO TOP
════════════════════════════════ */
window.addEventListener('scroll', function() {
  document.getElementById('scrollTop').classList.toggle('visible', window.scrollY > 400);
}, { passive:true });

/* ════════════════════════════════
   SIDEBAR ACTIVE STATE
════════════════════════════════ */
var secEls   = Array.from(document.querySelectorAll('[id]'));
var navLinks = Array.from(document.querySelectorAll('.sb-item[href^="#"]'));
window.addEventListener('scroll', function() {
  var y = window.scrollY + 100, cur = null;
  secEls.forEach(function(el) { if (el.offsetTop <= y) cur = '#' + el.id; });
  navLinks.forEach(function(a) { a.classList.toggle('on', a.getAttribute('href') === cur); });
}, { passive:true });

/* ════════════════════════════════
   VISITOR TABLE — STATE
════════════════════════════════ */
var ROWS_PER_PAGE  = 25;
var currentPage    = 1;
var filteredRows   = []; // array of {main, detail} objects currently visible

// Trash stored in localStorage: array of {sid, ip, loc, date, rowIdx}
var TRASH_KEY = 'mdw_trash_v1';

function getTrash() {
  try { return JSON.parse(localStorage.getItem(TRASH_KEY)) || []; } catch(e){ return []; }
}
function saveTrash(arr) { localStorage.setItem(TRASH_KEY, JSON.stringify(arr)); }

/* ════════════════════════════════
   QUICK DATE PRESETS
════════════════════════════════ */
function quickDate(preset) {
  var now   = new Date();
  var pad   = function(n){ return String(n).padStart(2,'0'); };
  var fmt   = function(d){ return d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate()); };
  var today = fmt(now);
  var from  = document.getElementById('dateFrom');
  var to    = document.getElementById('dateTo');

  // Update active button
  ['qdAll','qdToday','qd7','qd30','qdThis'].forEach(function(id){
    document.getElementById(id).classList.remove('active');
  });

  if (preset === 'all')   { from.value=''; to.value=''; document.getElementById('qdAll').classList.add('active'); }
  if (preset === 'today') { from.value=today; to.value=today; document.getElementById('qdToday').classList.add('active'); }
  if (preset === '7')     { var d=new Date(now); d.setDate(d.getDate()-6); from.value=fmt(d); to.value=today; document.getElementById('qd7').classList.add('active'); }
  if (preset === '30')    { var d=new Date(now); d.setDate(d.getDate()-29); from.value=fmt(d); to.value=today; document.getElementById('qd30').classList.add('active'); }
  if (preset === 'month') { from.value=fmt(new Date(now.getFullYear(),now.getMonth(),1)); to.value=today; document.getElementById('qdThis').classList.add('active'); }

  currentPage = 1;
  applyFilters();
}

/* ════════════════════════════════
   MASTER FILTER FUNCTION
════════════════════════════════ */
function applyFilters() {
  var q       = document.getElementById('visitorSearch').value.toLowerCase().trim();
  var dev     = document.getElementById('deviceFilter').value.toLowerCase();
  var from    = document.getElementById('dateFrom').value;
  var to      = document.getElementById('dateTo').value;
  var trash   = getTrash().map(function(t){ return t.sid; });

  var allMain = Array.from(document.querySelectorAll('#visitorsTable tbody tr.visitor-main'));

  // Hide ALL main rows first; detail rows — let CSS class control them
  allMain.forEach(function(row) {
    row.style.display = 'none';
    var next = row.nextElementSibling;
    if (next && next.classList.contains('visitor-detail-row')) {
      next.style.display = 'none'; // hide by default; renderPage will restore if open
    }
  });

  // Filter
  filteredRows = [];
  allMain.forEach(function(row) {
    var sid     = row.getAttribute('data-sid') || '';
    if (trash.indexOf(sid) !== -1) return;

    var txt     = row.textContent.toLowerCase();
    var rowDev  = row.getAttribute('data-device') || '';
    var rowDate = row.getAttribute('data-date') || '';

    var matchQ    = !q    || txt.includes(q);
    var matchDev  = !dev  || rowDev === dev;
    var matchFrom = !from || rowDate >= from;
    var matchTo   = !to   || rowDate <= to;

    if (matchQ && matchDev && matchFrom && matchTo) {
      var detail = row.nextElementSibling;
      filteredRows.push({
        main:   row,
        detail: (detail && detail.classList.contains('visitor-detail-row')) ? detail : null
      });
    }
  });

  document.getElementById('filteredCount').textContent = filteredRows.length;

  // Reset to page 1 only if filter changed (not on pagination calls)
  renderPage(currentPage);
}

/* ════════════════════════════════
   PAGINATION
════════════════════════════════ */
function changePerPage() {
  ROWS_PER_PAGE = parseInt(document.getElementById('perPageSelect').value);
  currentPage = 1;
  renderPage(1);
}

function renderPage(page) {
  var total    = filteredRows.length;
  var totalPgs = Math.max(1, Math.ceil(total / ROWS_PER_PAGE));
  page = Math.max(1, Math.min(page, totalPgs));
  currentPage  = page;

  var start = (page-1) * ROWS_PER_PAGE;
  var end   = Math.min(start + ROWS_PER_PAGE, total);

  // Show only rows for this page
  filteredRows.forEach(function(r, i) {
    var show = i >= start && i < end;
    r.main.style.display = show ? '' : 'none';
    if (r.detail) {
      if (!show) {
        r.detail.style.display = 'none';
      } else {
        // Remove inline style so CSS class takes control
        // .visitor-detail-row        → display:none  (default)
        // .visitor-detail-row.open   → display:table-row
        r.detail.style.removeProperty('display');
      }
    }
  });

  // Update info
  document.getElementById('pageFrom').textContent  = total === 0 ? 0 : start + 1;
  document.getElementById('pageTo').textContent     = end;
  document.getElementById('pageTotal').textContent  = total;

  // Build page buttons
  buildPagination(page, totalPgs);
}

function buildPagination(cur, total) {
  var el = document.getElementById('pagControls');
  if (!el) return;
  el.innerHTML = '';

  function makeBtn(label, page, active, disabled) {
    var b = document.createElement('button');
    b.className = 'pg-btn' + (active?' active':'');
    b.disabled  = disabled || false;
    b.innerHTML = label;
    if (!disabled && !active) b.onclick = function(){ renderPage(page); };
    el.appendChild(b);
  }

  // Prev
  makeBtn('<i class="fas fa-chevron-left"></i>', cur-1, false, cur===1);

  // Page numbers with ellipsis
  var pages = [];
  if (total <= 7) {
    for (var i=1;i<=total;i++) pages.push(i);
  } else {
    pages = [1];
    if (cur > 3) pages.push('...');
    for (var i=Math.max(2,cur-1);i<=Math.min(total-1,cur+1);i++) pages.push(i);
    if (cur < total-2) pages.push('...');
    pages.push(total);
  }
  pages.forEach(function(p) {
    if (p==='...') { var s=document.createElement('span'); s.className='pg-ellipsis'; s.textContent='…'; el.appendChild(s); }
    else makeBtn(p, p, p===cur, false);
  });

  // Next
  makeBtn('<i class="fas fa-chevron-right"></i>', cur+1, false, cur===total);
}

/* ════════════════════════════════
   TRASH SYSTEM
════════════════════════════════ */
function trashRow(btn, sid, ip, loc, date) {
  // Find the rows
  var mainRow   = btn.closest('tr.visitor-main');
  var detailRow = mainRow ? mainRow.nextElementSibling : null;

  if (!mainRow) return;

  // Animate out
  mainRow.style.transition   = 'opacity .25s, transform .25s';
  mainRow.style.opacity      = '0';
  mainRow.style.transform    = 'translateX(30px)';
  if (detailRow && detailRow.classList.contains('visitor-detail-row')) {
    detailRow.style.display = 'none';
  }

  setTimeout(function() {
    // Add to trash list
    var trash = getTrash();
    // Avoid duplicates
    if (!trash.find(function(t){ return t.sid === sid; })) {
      trash.push({ sid:sid, ip:ip, loc:loc, date:date, trashed: new Date().toISOString() });
      saveTrash(trash);
    }
    updateTrashBadges();
    applyFilters();
  }, 260);
}

function updateTrashBadges() {
  var count = getTrash().length;
  var badge = document.getElementById('trashNavBadge');
  var btn   = document.getElementById('trashCountBtn');
  if (badge) { badge.textContent = count; badge.className = 'trash-nav-badge' + (count>0?' has-items':''); }
  if (btn)   { btn.textContent = count; btn.style.display = count>0 ? '' : 'none'; }
  var mb = document.getElementById('trashCountBadge');
  if (mb) mb.textContent = count + ' item' + (count===1?'':'s');
}

function openTrash() {
  document.getElementById('trashBackdrop').classList.add('open');
  renderTrashModal();
}

function closeTrash() {
  document.getElementById('trashBackdrop').classList.remove('open');
}

function renderTrashModal() {
  var trash = getTrash();
  var body  = document.getElementById('trashModalBody');
  var mb    = document.getElementById('trashCountBadge');
  if (mb) mb.textContent = trash.length + ' item' + (trash.length===1?'':'s');

  if (trash.length === 0) {
    body.innerHTML = '<div class="trash-empty"><i class="fas fa-trash-can"></i>Trash khali hai</div>';
    return;
  }

  body.innerHTML = trash.map(function(item, i) {
    return '<div class="trash-item" id="ti-'+i+'">' +
      '<div class="trash-item-info">' +
        '<div class="trash-item-ip">' + item.ip + '</div>' +
        '<div class="trash-item-meta">' + (item.loc||'—') + ' &nbsp;·&nbsp; Visited: ' + item.date + ' &nbsp;·&nbsp; Trashed: ' + new Date(item.trashed).toLocaleString('en-IN') + '</div>' +
      '</div>' +
      '<div class="trash-item-actions">' +
        '<button class="ti-btn restore" onclick="restoreItem('+i+')"><i class="fas fa-rotate-left"></i> Restore</button>' +
        '<button class="ti-btn perm-del" onclick="permDelete('+i+')"><i class="fas fa-xmark"></i> Remove</button>' +
      '</div>' +
    '</div>';
  }).join('');
}

function restoreItem(i) {
  var trash = getTrash();
  trash.splice(i, 1);
  saveTrash(trash);
  updateTrashBadges();
  applyFilters();
  renderTrashModal();
}

function permDelete(i) {
  var el = document.getElementById('ti-'+i);
  if (el) { el.style.opacity='0'; el.style.transform='translateX(20px)'; el.style.transition='all .2s'; }
  setTimeout(function() {
    var trash = getTrash(); trash.splice(i,1); saveTrash(trash);
    updateTrashBadges(); renderTrashModal();
  }, 200);
}

function restoreAll() {
  saveTrash([]);
  updateTrashBadges();
  applyFilters();
  renderTrashModal();
}

function clearTrash() {
  if (!confirm('Trash permanently clear kar dein? Ye rows wapas nahi aayenge.')) return;
  saveTrash([]);
  updateTrashBadges();
  renderTrashModal();
}

/* ════════════════════════════════
   VISITOR TABLE FILTER (legacy alias)
════════════════════════════════ */
function filterTable() { applyFilters(); }

// Init on load
updateTrashBadges();
applyFilters();

/* ════════════════════════════════
   EXPAND / COLLAPSE VISITOR DETAIL
════════════════════════════════ */
function toggleDetail(detailId, btn) {
  var detailRow = document.getElementById(detailId);
  if (!detailRow) return;
  var isOpen = detailRow.classList.toggle('open');
  btn.classList.toggle('open', isOpen);

  if (isOpen) {
    // Remove inline style so CSS .visitor-detail-row.open { display:table-row } takes effect
    detailRow.style.removeProperty('display');

    // Trigger bar fill animations
    var fills = detailRow.querySelectorAll('.section-card-bar-fill');
    fills.forEach(function(f) {
      var w = f.style.width;
      f.style.width = '0%';
      requestAnimationFrame(function() {
        requestAnimationFrame(function() { f.style.width = w; });
      });
    });
  } else {
    detailRow.style.display = 'none';
  }
}

/* ════════════════════════════════
   CHART HELPERS
════════════════════════════════ */
var daily = <?= json_encode($daily ?? []) ?>;
var devs  = <?= json_encode($devices ?? []) ?>;
var refs  = <?= json_encode($referrers ?? []) ?>;

function getColors() {
  var isDark = html.getAttribute('data-theme') === 'dark';
  return {
    line:    isDark ? '#5eadf5' : '#2563eb',
    grid:    isDark ? 'rgba(255,255,255,0.03)' : 'rgba(0,0,0,0.05)',
    tick:    isDark ? '#2d3f57' : '#94a3b8',
    tip_bg:  isDark ? '#0d1424' : '#ffffff',
    tip_bd:  isDark ? 'rgba(94,173,245,0.2)' : 'rgba(37,99,235,0.15)',
    tip_t:   isDark ? '#5eadf5' : '#2563eb',
    tip_b:   isDark ? '#6b82a0' : '#475569',
    grad0:   isDark ? 'rgba(94,173,245,0.18)' : 'rgba(37,99,235,0.12)',
    grad1:   'rgba(94,173,245,0)',
    donut:   isDark ? ['#5eadf5','#4ade80','#c084fc','#fcd34d'] : ['#2563eb','#16a34a','#7c3aed','#d97706'],
    pie:     isDark
      ? ['#fb923c','#5eadf5','#4ade80','#c084fc','#fcd34d','#f87171','#34d399','#a78bfa']
      : ['#ea580c','#2563eb','#16a34a','#7c3aed','#d97706','#dc2626','#059669','#6d28d9'],
  };
}

function commonTooltip(col) {
  return {
    backgroundColor:col.tip_bg, borderColor:col.tip_bd, borderWidth:1,
    titleColor:col.tip_t, bodyColor:col.tip_b, padding:10,
    titleFont:{family:'Zen Maru Gothic'}, bodyFont:{family:'Zen Maru Gothic'}
  };
}

function drawDailyChart() {
  var col = getColors();
  window.dailyChartInst = new Chart(document.getElementById('dailyChart'), {
    type:'line',
    data:{
      labels: daily.map(function(d) { return new Date(d.d).toLocaleDateString('en-IN',{day:'2-digit',month:'short'}); }),
      datasets:[{
        label:'Visitors',
        data: daily.map(function(d) { return parseInt(d.cnt); }),
        borderColor:col.line,
        backgroundColor:function(ctx) {
          var g=ctx.chart.ctx.createLinearGradient(0,0,0,220);
          g.addColorStop(0,col.grad0); g.addColorStop(1,col.grad1); return g;
        },
        tension:0.42, fill:true,
        pointBackgroundColor:col.line,
        pointBorderColor: html.getAttribute('data-theme')==='dark'?'#090e1a':'#ffffff',
        pointBorderWidth:2, pointRadius:4, pointHoverRadius:7
      }]
    },
    options:{
      responsive:true, maintainAspectRatio:true,
      plugins:{legend:{display:false}, tooltip:commonTooltip(col)},
      scales:{
        x:{ticks:{color:col.tick,font:{size:11,family:'Zen Maru Gothic'}}, grid:{color:col.grid}},
        y:{ticks:{color:col.tick,font:{size:11,family:'Zen Maru Gothic'}}, grid:{color:col.grid}, beginAtZero:true}
      }
    }
  });
}

function drawDeviceChart() {
  var col = getColors();
  window.deviceChartInst = new Chart(document.getElementById('deviceChart'), {
    type:'doughnut',
    data:{
      labels: devs.map(function(d) { return d.device.charAt(0).toUpperCase()+d.device.slice(1); }),
      datasets:[{
        data: devs.map(function(d) { return parseInt(d.cnt); }),
        backgroundColor:col.donut,
        borderColor: html.getAttribute('data-theme')==='dark'?'#090e1a':'#ffffff',
        borderWidth:3, hoverBorderWidth:0
      }]
    },
    options:{
      responsive:true, maintainAspectRatio:true,
      plugins:{
        legend:{position:'bottom', labels:{color:col.tick,font:{size:11,family:'Zen Maru Gothic'},padding:15}},
        tooltip:commonTooltip(col)
      },
      cutout:'68%'
    }
  });
}

function drawSourceChart() {
  var col = getColors();
  var ctx = document.getElementById('sourceChart');
  if (!ctx) return;
  var labels = refs.slice(0,7).map(function(r) {
    try { return new URL(r.referrer).hostname.substring(0,20); } catch(e) { return r.referrer.substring(0,20); }
  });
  var data = refs.slice(0,7).map(function(r) { return parseInt(r.cnt); });
  window.sourceChartInst = new Chart(ctx, {
    type:'bar',
    data:{
      labels:labels,
      datasets:[{ label:'Visits', data:data, backgroundColor:col.pie.slice(0,data.length), borderRadius:5, borderSkipped:false }]
    },
    options:{
      responsive:true, maintainAspectRatio:true, indexAxis:'y',
      plugins:{legend:{display:false}, tooltip:commonTooltip(col)},
      scales:{
        x:{ticks:{color:col.tick,font:{size:11,family:'Zen Maru Gothic'}}, grid:{color:col.grid}},
        y:{ticks:{color:col.tick,font:{size:11,family:'Zen Maru Gothic'}}, grid:{display:false}}
      }
    }
  });
}

drawDailyChart(); drawDeviceChart(); drawSourceChart();

/* ════════════════════════════════
   WORLD MAP
════════════════════════════════ */
(function () {
  var canvas = document.getElementById('worldMap');
  var ctx    = canvas.getContext('2d');

  var pts = <?= json_encode(array_map(function($p) {
    return ['lat'=>(float)$p['latitude'],'lon'=>(float)$p['longitude'],'city'=>$p['city']??'','country'=>$p['country']??'','cnt'=>(int)$p['cnt']];
  }, $mapPoints ?? [])) ?>;

  function proj(lat, lon, W, H) {
    var x      = (lon+180)/360*W;
    var latRad = lat*Math.PI/180;
    var mercN  = Math.log(Math.tan(Math.PI/4+latRad/2));
    return [x, H/2-(H*mercN/(2*Math.PI))];
  }

  function resize() { canvas.width=canvas.offsetWidth; canvas.height=canvas.offsetHeight||360; render(); }

  function drawBase() {
    var W=canvas.width, H=canvas.height;
    var isDark=document.documentElement.getAttribute('data-theme')==='dark';
    ctx.fillStyle=isDark?'#090e1a':'#eaf1fc'; ctx.fillRect(0,0,W,H);
    ctx.strokeStyle=isDark?'rgba(94,173,245,0.05)':'rgba(37,99,235,0.07)'; ctx.lineWidth=0.8;
    for(var lat=-60;lat<=90;lat+=30){var p=proj(lat,-180,W,H);ctx.beginPath();ctx.moveTo(0,p[1]);ctx.lineTo(W,p[1]);ctx.stroke();}
    for(var lon=-180;lon<=180;lon+=30){var x=(lon+180)/360*W;ctx.beginPath();ctx.moveTo(x,0);ctx.lineTo(x,H);ctx.stroke();}
  }

  function drawPoints() {
    var W=canvas.width,H=canvas.height;
    pts.forEach(function(p) {
      if(!p.lat||!p.lon) return;
      var xy=proj(p.lat,p.lon,W,H),x=xy[0],y=xy[1];
      if(x<0||x>W||y<0||y>H) return;
      var r=p.cnt>=20?8:p.cnt>=6?6:4.5;
      var col=p.cnt>=20?'#f87171':p.cnt>=6?'#fcd34d':'#5eadf5';
      var glow=p.cnt>=20?'rgba(248,113,113,0.35)':p.cnt>=6?'rgba(252,211,77,0.32)':'rgba(94,173,245,0.28)';
      var grad=ctx.createRadialGradient(x,y,0,x,y,r+8);
      grad.addColorStop(0,glow); grad.addColorStop(1,'rgba(0,0,0,0)');
      ctx.beginPath();ctx.arc(x,y,r+8,0,Math.PI*2);ctx.fillStyle=grad;ctx.fill();
      ctx.beginPath();ctx.arc(x,y,r,0,Math.PI*2);ctx.fillStyle=col;ctx.fill();
      ctx.beginPath();ctx.arc(x-r*.2,y-r*.25,r*.35,0,Math.PI*2);ctx.fillStyle='rgba(255,255,255,0.6)';ctx.fill();
    });
  }

  var geoCache=null;
  function render() {
    drawBase();
    if(geoCache){drawLand(geoCache);drawPoints();}
    else{
      fetch('https://raw.githubusercontent.com/holtzy/D3-graph-gallery/master/DATA/world.geojson')
        .then(function(r){return r.json();})
        .then(function(geo){geoCache=geo;drawLand(geo);drawPoints();})
        .catch(function(){drawPoints();});
    }
  }

  function drawLand(geo){
    var W=canvas.width,H=canvas.height;
    var isDark=document.documentElement.getAttribute('data-theme')==='dark';
    ctx.save();
    ctx.strokeStyle=isDark?'rgba(94,173,245,0.22)':'rgba(37,99,235,0.25)';
    ctx.fillStyle=isDark?'rgba(94,173,245,0.055)':'rgba(37,99,235,0.06)';
    ctx.lineWidth=0.7;
    geo.features.forEach(function(f){
      var geom=f.geometry; if(!geom) return;
      var rings=geom.type==='Polygon'?[geom.coordinates]:geom.type==='MultiPolygon'?geom.coordinates:[];
      rings.forEach(function(poly){
        poly.forEach(function(ring){
          ctx.beginPath();
          ring.forEach(function(pt,i){var xy=proj(pt[1],pt[0],W,H);i===0?ctx.moveTo(xy[0],xy[1]):ctx.lineTo(xy[0],xy[1]);});
          ctx.closePath();ctx.fill();ctx.stroke();
        });
      });
    });
    ctx.restore();
  }

  canvas.addEventListener('mousemove',function(e){
    var rect=canvas.getBoundingClientRect();
    var mx=(e.clientX-rect.left)*(canvas.width/rect.width);
    var my=(e.clientY-rect.top)*(canvas.height/rect.height);
    var W=canvas.width,H=canvas.height,hit=null;
    pts.forEach(function(p){
      if(!p.lat||!p.lon)return;
      var xy=proj(p.lat,p.lon,W,H),dx=mx-xy[0],dy=my-xy[1];
      if(Math.sqrt(dx*dx+dy*dy)<14)hit=p;
    });
    canvas.title=hit?((hit.city||hit.country)+' — '+hit.cnt+' visitor'+(hit.cnt>1?'s':'')):'' ;
    canvas.style.cursor=hit?'pointer':'default';
  });

  new MutationObserver(function(){render();})
    .observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']});

  window.addEventListener('resize',resize);
  resize();
})();

/* ════════════════════════════════
   AUTO REFRESH
════════════════════════════════ */
setTimeout(function(){location.reload();},60000);
</script>
</body>
</html>