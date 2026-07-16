<?php
session_start();
if (empty($_SESSION['agent_logged_in'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config.php';

try {
    $pdo = getDB();

    $today   = $pdo->query("SELECT COUNT(*) FROM mdw_visitors WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $month   = $pdo->query("SELECT COUNT(*) FROM mdw_visitors WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();
    $total   = $pdo->query("SELECT COUNT(*) FROM mdw_visitors")->fetchColumn();
    $avgTime = $pdo->query("SELECT ROUND(AVG(total_time)) FROM mdw_visitors WHERE total_time > 0")->fetchColumn() ?: 0;

    // Bounce rate (visitors with total_time < 10s)
    $bounced = $pdo->query("SELECT COUNT(*) FROM mdw_visitors WHERE total_time < 10 AND total_time >= 0")->fetchColumn();
    $bounceRate = $total > 0 ? round(($bounced / $total) * 100) : 0;

    // New vs returning (by session uniqueness — approximate)
    $uniqueIPs = $pdo->query("SELECT COUNT(DISTINCT ip) FROM mdw_visitors")->fetchColumn();

    $countries = $pdo->query("
        SELECT country, COUNT(*) as cnt,
               AVG(latitude) as lat, AVG(longitude) as lon
        FROM mdw_visitors
        WHERE country != '' AND country != 'Unknown' AND country != 'Local'
        GROUP BY country ORDER BY cnt DESC LIMIT 10
    ")->fetchAll();

    $devices  = $pdo->query("SELECT device, COUNT(*) as cnt FROM mdw_visitors GROUP BY device ORDER BY cnt DESC")->fetchAll();
    $browsers = $pdo->query("SELECT browser, COUNT(*) as cnt FROM mdw_visitors GROUP BY browser ORDER BY cnt DESC LIMIT 6")->fetchAll();
    $sections = $pdo->query("SELECT section_id, ROUND(AVG(time_spent)) as avg_sec, COUNT(*) as views FROM mdw_section_time GROUP BY section_id ORDER BY avg_sec DESC")->fetchAll();

    $recent = $pdo->query("
        SELECT session_id, ip, country, city, region, device, browser, os, referrer,
               total_time, created_at, latitude, longitude
        FROM mdw_visitors
        ORDER BY created_at DESC
        LIMIT 25
    ")->fetchAll();

    $daily = $pdo->query("
        SELECT DATE(created_at) as d, COUNT(*) as cnt
        FROM mdw_visitors
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
        GROUP BY DATE(created_at) ORDER BY d ASC
    ")->fetchAll();

    $osData = $pdo->query("SELECT os, COUNT(*) as cnt FROM mdw_visitors GROUP BY os ORDER BY cnt DESC LIMIT 6")->fetchAll();

    // Hourly distribution today
    $hourly = $pdo->query("
        SELECT HOUR(created_at) as hr, COUNT(*) as cnt
        FROM mdw_visitors
        WHERE DATE(created_at) = CURDATE()
        GROUP BY HOUR(created_at) ORDER BY hr ASC
    ")->fetchAll();

    // Visitor map data (lat/lon points)
    $mapPoints = $pdo->query("
        SELECT latitude, longitude, city, country, COUNT(*) as cnt
        FROM mdw_visitors
        WHERE latitude != '' AND latitude IS NOT NULL
          AND latitude != 0
        GROUP BY ROUND(latitude,1), ROUND(longitude,1), city, country
        LIMIT 200
    ")->fetchAll();

} catch (Exception $e) {
    $dbError = $e->getMessage();
}

function fmtTime($sec) {
    if ($sec < 60) return $sec . 's';
    return floor($sec/60) . 'm ' . ($sec%60) . 's';
}
function deviceIcon($d) {
    return match($d) { 'mobile'=>'fa-mobile-screen-button', 'tablet'=>'fa-tablet-screen-button', default=>'fa-display' };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>MDW Analytics</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Zen+Maru+Gothic:wght@300;400;500;700;900&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
/* ════════════════════════════════════════════
   ROOT & RESET
════════════════════════════════════════════ */
:root {
  --bg:         #060a12;
  --surface:    #0b1120;
  --surface2:   #0f1929;
  --surface3:   #141f34;
  --surface4:   #1a2840;
  --border:     rgba(99,179,237,0.08);
  --border2:    rgba(255,255,255,0.05);
  --glow:       rgba(99,179,237,0.15);

  --cyan:       #63b3ed;
  --cyan-bright:#90cdf4;
  --cyan-dim:   rgba(99,179,237,0.12);
  --green:      #68d391;
  --green-dim:  rgba(104,211,145,0.12);
  --red:        #fc8181;
  --yellow:     #f6e05e;
  --yellow-dim: rgba(246,224,94,0.1);
  --purple:     #b794f4;
  --purple-dim: rgba(183,148,244,0.12);
  --orange:     #f6ad55;
  --pink:       #f687b3;

  --text:       #e8f0fe;
  --text-dim:   #7c8fa8;
  --text-muted: #3d5068;
  --font:       'Zen Maru Gothic', sans-serif;

  --sidebar-w:  220px;
  --topbar-h:   60px;
  --radius:     14px;
  --radius-sm:  9px;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { height: 100%; scroll-behavior: smooth; }

body {
  font-family: var(--font);
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  display: flex;
  overflow-x: hidden;
}

/* Subtle grid texture */
body::before {
  content: '';
  position: fixed; inset: 0;
  background-image:
    linear-gradient(rgba(99,179,237,0.025) 1px, transparent 1px),
    linear-gradient(90deg, rgba(99,179,237,0.025) 1px, transparent 1px);
  background-size: 40px 40px;
  pointer-events: none; z-index: 0;
}

/* ════════════════════════════════════════════
   SIDEBAR
════════════════════════════════════════════ */
.sidebar {
  width: var(--sidebar-w);
  height: 100vh;
  position: fixed; top: 0; left: 0;
  background: var(--surface);
  border-right: 1px solid var(--border);
  display: flex; flex-direction: column;
  z-index: 200;
  padding: 0 0 20px;
}

.sidebar__logo {
  padding: 22px 20px 18px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; gap: 12px;
}
.logo-mark {
  width: 38px; height: 38px;
  background: linear-gradient(135deg, var(--cyan), #3182ce);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1rem; color: #fff;
  box-shadow: 0 0 20px rgba(99,179,237,0.3);
  flex-shrink: 0;
}
.logo-text { line-height: 1.2; }
.logo-text strong {
  display: block; font-size: 0.88rem; font-weight: 700;
  letter-spacing: 0.5px; color: var(--text);
}
.logo-text small {
  font-size: 0.65rem; color: var(--text-muted); letter-spacing: 1px;
  text-transform: uppercase;
}

.sidebar__nav { flex: 1; padding: 16px 12px; }
.nav-group-label {
  font-size: 0.6rem; letter-spacing: 2px; text-transform: uppercase;
  color: var(--text-muted); padding: 0 10px; margin: 16px 0 8px;
}
.nav-group-label:first-child { margin-top: 0; }

.nav-item {
  display: flex; align-items: center; gap: 10px;
  padding: 9px 12px; border-radius: var(--radius-sm);
  font-size: 0.8rem; color: var(--text-dim);
  cursor: pointer; transition: all .18s;
  margin-bottom: 2px; text-decoration: none;
}
.nav-item i { width: 16px; text-align: center; font-size: 0.82rem; }
.nav-item:hover { background: var(--surface3); color: var(--text); }
.nav-item.active {
  background: var(--cyan-dim);
  color: var(--cyan-bright);
  border: 1px solid rgba(99,179,237,0.15);
}
.nav-item .badge {
  margin-left: auto;
  background: rgba(104,211,145,0.15);
  border: 1px solid rgba(104,211,145,0.25);
  color: var(--green);
  font-size: 0.6rem; padding: 1px 6px; border-radius: 20px;
}

.sidebar__footer {
  padding: 14px 12px 0;
  border-top: 1px solid var(--border);
}
.sidebar__footer a {
  display: flex; align-items: center; gap: 10px;
  padding: 9px 12px; border-radius: var(--radius-sm);
  font-size: 0.8rem; color: var(--text-dim);
  text-decoration: none; transition: all .18s;
}
.sidebar__footer a:hover { background: var(--surface3); color: var(--red); }

/* ════════════════════════════════════════════
   MAIN
════════════════════════════════════════════ */
.main {
  margin-left: var(--sidebar-w);
  flex: 1; min-height: 100vh;
  display: flex; flex-direction: column;
  position: relative; z-index: 1;
}

/* ════════════════════════════════════════════
   TOPBAR
════════════════════════════════════════════ */
.topbar {
  height: var(--topbar-h);
  background: rgba(11,17,32,0.85);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center;
  padding: 0 28px; gap: 16px;
  position: sticky; top: 0; z-index: 100;
}
.topbar__title { font-size: 0.95rem; font-weight: 700; }
.topbar__title span { color: var(--cyan); }

.topbar__right { margin-left: auto; display: flex; align-items: center; gap: 12px; }

.live-pill {
  display: flex; align-items: center; gap: 6px;
  padding: 5px 12px;
  background: var(--green-dim);
  border: 1px solid rgba(104,211,145,0.2);
  border-radius: 20px;
  font-size: 0.68rem; color: var(--green); font-weight: 700;
  letter-spacing: 1px; text-transform: uppercase;
}
.live-dot {
  width: 6px; height: 6px;
  border-radius: 50%; background: var(--green);
  animation: pulse 2s ease-in-out infinite;
}
@keyframes pulse {
  0%,100% { opacity:1; box-shadow: 0 0 0 0 rgba(104,211,145,0.4); }
  50% { opacity:0.6; box-shadow: 0 0 0 4px rgba(104,211,145,0); }
}

#clock {
  font-size: 0.78rem; color: var(--text-dim);
  background: var(--surface2);
  border: 1px solid var(--border2);
  padding: 5px 12px; border-radius: var(--radius-sm);
  letter-spacing: 0.5px;
}

.topbar__btn {
  display: flex; align-items: center; gap: 6px;
  padding: 6px 14px;
  background: var(--surface2);
  border: 1px solid var(--border2);
  border-radius: var(--radius-sm);
  font-size: 0.75rem; color: var(--text-dim);
  cursor: pointer; transition: all .18s; font-family: var(--font);
}
.topbar__btn:hover { border-color: var(--cyan); color: var(--cyan); }

/* ════════════════════════════════════════════
   PAGE CONTENT
════════════════════════════════════════════ */
.page { padding: 28px; flex: 1; }

.section-label {
  display: flex; align-items: center; gap: 10px;
  margin-bottom: 16px;
}
.section-label__text {
  font-size: 0.65rem; letter-spacing: 2px; text-transform: uppercase;
  color: var(--cyan); font-weight: 700;
}
.section-label::after {
  content: ''; flex: 1; height: 1px;
  background: linear-gradient(90deg, var(--border), transparent);
}

/* ════════════════════════════════════════════
   KPI CARDS
════════════════════════════════════════════ */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 14px;
  margin-bottom: 28px;
}
@media(max-width:1200px) { .kpi-grid { grid-template-columns: repeat(3,1fr); } }

.kpi-card {
  background: var(--surface);
  border: 1px solid var(--border2);
  border-radius: var(--radius);
  padding: 20px;
  position: relative; overflow: hidden;
  transition: transform .2s, border-color .2s;
  cursor: default;
}
.kpi-card:hover { transform: translateY(-2px); border-color: var(--border); }
.kpi-card::before {
  content: ''; position: absolute;
  top: 0; left: 0; right: 0; height: 2px;
  opacity: 0.7;
}
.kpi-card.c--cyan::before   { background: linear-gradient(90deg, var(--cyan), transparent); }
.kpi-card.c--green::before  { background: linear-gradient(90deg, var(--green), transparent); }
.kpi-card.c--purple::before { background: linear-gradient(90deg, var(--purple), transparent); }
.kpi-card.c--yellow::before { background: linear-gradient(90deg, var(--yellow), transparent); }
.kpi-card.c--pink::before   { background: linear-gradient(90deg, var(--pink), transparent); }

.kpi__icon {
  width: 34px; height: 34px; border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  font-size: 0.82rem; margin-bottom: 14px;
}
.c--cyan   .kpi__icon { background: var(--cyan-dim);   color: var(--cyan); }
.c--green  .kpi__icon { background: var(--green-dim);  color: var(--green); }
.c--purple .kpi__icon { background: var(--purple-dim); color: var(--purple); }
.c--yellow .kpi__icon { background: var(--yellow-dim); color: var(--yellow); }
.c--pink   .kpi__icon { background: rgba(246,135,179,0.1); color: var(--pink); }

.kpi__label { font-size: 0.68rem; color: var(--text-dim); margin-bottom: 8px; letter-spacing: 0.3px; }
.kpi__val {
  font-size: 1.9rem; font-weight: 900; line-height: 1;
  counter-reset: none;
}
.c--cyan   .kpi__val { color: var(--cyan-bright); }
.c--green  .kpi__val { color: var(--green); }
.c--purple .kpi__val { color: var(--purple); }
.c--yellow .kpi__val { color: var(--yellow); }
.c--pink   .kpi__val { color: var(--pink); }

.kpi__sub {
  font-size: 0.68rem; color: var(--text-muted);
  margin-top: 6px;
}
.kpi__bg-icon {
  position: absolute; right: 14px; bottom: 10px;
  font-size: 2.8rem; color: rgba(255,255,255,0.025);
}

/* ════════════════════════════════════════════
   CHARTS ROW
════════════════════════════════════════════ */
.charts-row {
  display: grid;
  grid-template-columns: 1fr 300px;
  gap: 16px;
  margin-bottom: 28px;
}
@media(max-width:900px) { .charts-row { grid-template-columns: 1fr; } }

/* ════════════════════════════════════════════
   CARD BASE
════════════════════════════════════════════ */
.card {
  background: var(--surface);
  border: 1px solid var(--border2);
  border-radius: var(--radius);
  padding: 22px;
}
.card__head {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 20px;
}
.card__title {
  display: flex; align-items: center; gap: 8px;
  font-size: 0.82rem; font-weight: 700; color: var(--text-dim);
}
.card__title i { color: var(--cyan); font-size: 0.78rem; }
.card__badge {
  font-size: 0.65rem; padding: 3px 8px; border-radius: 20px;
  background: var(--surface3); color: var(--text-muted);
  border: 1px solid var(--border2);
}

canvas { max-height: 230px; }

/* ════════════════════════════════════════════
   WORLD MAP
════════════════════════════════════════════ */
.map-section { margin-bottom: 28px; }
.map-wrap {
  position: relative;
  background: var(--surface);
  border: 1px solid var(--border2);
  border-radius: var(--radius);
  overflow: hidden;
}
#worldMap {
  width: 100%; height: 380px;
  display: block;
}
.map-legend {
  position: absolute; bottom: 16px; left: 16px;
  background: rgba(11,17,32,0.85);
  backdrop-filter: blur(8px);
  border: 1px solid var(--border2);
  border-radius: var(--radius-sm);
  padding: 10px 14px;
  display: flex; gap: 16px;
  font-size: 0.68rem; color: var(--text-dim);
}
.map-legend-item { display: flex; align-items: center; gap: 6px; }
.map-legend-dot { width: 8px; height: 8px; border-radius: 50%; }
.map-count {
  position: absolute; top: 16px; right: 16px;
  background: rgba(11,17,32,0.85);
  backdrop-filter: blur(8px);
  border: 1px solid var(--border2);
  border-radius: var(--radius-sm);
  padding: 8px 14px;
  font-size: 0.72rem; color: var(--text-dim);
}
.map-count strong { color: var(--cyan-bright); font-size: 1rem; display: block; }

/* ════════════════════════════════════════════
   AUDIENCE 3-GRID
════════════════════════════════════════════ */
.audience-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
  margin-bottom: 28px;
}
@media(max-width:1100px) { .audience-grid { grid-template-columns: 1fr 1fr; } }
@media(max-width:700px)  { .audience-grid { grid-template-columns: 1fr; } }

/* ── Bar rows ── */
.bar-list { display: flex; flex-direction: column; gap: 12px; }
.bar-item__head {
  display: flex; align-items: center;
  justify-content: space-between; margin-bottom: 5px;
}
.bar-item__name { font-size: 0.78rem; color: var(--text); }
.bar-item__num  {
  font-size: 0.7rem; color: var(--text-muted);
  background: var(--surface3); padding: 1px 7px;
  border-radius: 4px; border: 1px solid var(--border2);
}
.bar-track {
  height: 4px; background: var(--surface3);
  border-radius: 99px; overflow: hidden;
}
.bar-fill {
  height: 100%; border-radius: 99px;
  transition: width 1.2s cubic-bezier(0.22, 1, 0.36, 1);
}
.bar-fill.cy { background: linear-gradient(90deg, var(--cyan), #3182ce); }
.bar-fill.gr { background: linear-gradient(90deg, var(--green), #38a169); }
.bar-fill.pu { background: linear-gradient(90deg, var(--purple), #6b46c1); }
.bar-fill.or { background: linear-gradient(90deg, var(--orange), #c05621); }

/* ════════════════════════════════════════════
   SECTIONS TABLE
════════════════════════════════════════════ */
.data-table { width: 100%; border-collapse: collapse; }
.data-table th {
  font-size: 0.62rem; letter-spacing: 1.5px; text-transform: uppercase;
  color: var(--text-muted); padding: 10px 14px; text-align: left;
  border-bottom: 1px solid var(--border); white-space: nowrap;
}
.data-table td {
  padding: 11px 14px; font-size: 0.78rem;
  border-bottom: 1px solid rgba(255,255,255,0.03);
  color: var(--text-dim);
}
.data-table tr:last-child td { border-bottom: none; }
.data-table tbody tr:hover td { background: rgba(99,179,237,0.03); }

.chip {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 3px 9px; border-radius: 6px; font-size: 0.7rem; font-weight: 500;
}
.chip.sec   { background: var(--cyan-dim); border: 1px solid rgba(99,179,237,0.2); color: var(--cyan-bright); }
.chip.time  { background: var(--green-dim); border: 1px solid rgba(104,211,145,0.2); color: var(--green); }
.chip.mob   { background: var(--yellow-dim); border: 1px solid rgba(246,224,94,0.2); color: var(--yellow); }
.chip.desk  { background: var(--cyan-dim); border: 1px solid rgba(99,179,237,0.15); color: var(--cyan); }
.chip.tab   { background: var(--purple-dim); border: 1px solid rgba(183,148,244,0.2); color: var(--purple); }

/* ── Progress bar in table ── */
.tbl-bar { height: 3px; background: var(--surface3); border-radius: 99px; min-width: 80px; }
.tbl-bar-fill { height: 100%; border-radius: 99px; background: linear-gradient(90deg, var(--cyan), #3182ce); }

/* ════════════════════════════════════════════
   RECENT VISITORS
════════════════════════════════════════════ */
.ip-text { color: var(--cyan); font-size: 0.72rem; }
.loc-text { font-size: 0.76rem; }
.loc-city { color: var(--text); }
.loc-country { color: var(--text-muted); font-size: 0.7rem; }
.ref-text { font-size: 0.72rem; color: var(--text-muted); max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ts-text { font-size: 0.7rem; color: var(--text-muted); }
.time-val { color: var(--green); font-size: 0.75rem; }

/* ════════════════════════════════════════════
   HOURLY HEATMAP
════════════════════════════════════════════ */
.heatmap-row {
  display: grid; grid-template-columns: repeat(24, 1fr);
  gap: 4px; margin-top: 4px;
}
.heat-cell {
  height: 32px; border-radius: 4px;
  background: var(--surface3);
  position: relative;
  transition: transform .15s;
}
.heat-cell:hover { transform: scaleY(1.1); }
.heat-cell .tooltip {
  display: none; position: absolute; bottom: 110%; left: 50%; transform: translateX(-50%);
  background: var(--surface4); border: 1px solid var(--border2);
  padding: 4px 8px; border-radius: 6px; font-size: 0.65rem; white-space: nowrap;
  color: var(--text); z-index: 10;
}
.heat-cell:hover .tooltip { display: block; }
.heat-labels {
  display: grid; grid-template-columns: repeat(24, 1fr);
  gap: 4px; margin-top: 4px;
}
.heat-label { text-align: center; font-size: 0.55rem; color: var(--text-muted); }

/* ════════════════════════════════════════════
   TABLE WRAP
════════════════════════════════════════════ */
.tbl-wrap { overflow-x: auto; }

/* ════════════════════════════════════════════
   ERROR
════════════════════════════════════════════ */
.err-box {
  background: rgba(252,129,129,0.08);
  border: 1px solid rgba(252,129,129,0.25);
  border-radius: var(--radius-sm);
  padding: 14px 18px; color: var(--red);
  margin-bottom: 24px; font-size: 0.82rem;
}

/* ════════════════════════════════════════════
   EMPTY
════════════════════════════════════════════ */
.empty {
  text-align: center; padding: 36px 20px;
  color: var(--text-muted); font-size: 0.82rem;
}
.empty i { font-size: 1.8rem; display: block; margin-bottom: 10px; opacity: 0.5; }
</style>
</head>
<body>

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<aside class="sidebar">
  <div class="sidebar__logo">
    <div class="logo-mark"><i class="fas fa-chart-line"></i></div>
    <div class="logo-text">
      <strong>MDW Analytics</strong>
      <small>Dashboard v2</small>
    </div>
  </div>

  <nav class="sidebar__nav">
    <div class="nav-group-label">Main</div>
    <a href="#overview" class="nav-item active">
      <i class="fas fa-gauge-high"></i> Overview
    </a>
    <a href="#traffic" class="nav-item">
      <i class="fas fa-chart-area"></i> Traffic
    </a>
    <a href="#map" class="nav-item">
      <i class="fas fa-earth-asia"></i> Geo Map
    </a>

    <div class="nav-group-label">Audience</div>
    <a href="#audience" class="nav-item">
      <i class="fas fa-users"></i> Devices & OS
    </a>
    <a href="#sections" class="nav-item">
      <i class="fas fa-layer-group"></i> Sections
    </a>

    <div class="nav-group-label">Visitors</div>
    <a href="#recent" class="nav-item">
      <i class="fas fa-user-clock"></i> Recent
      <span class="badge">LIVE</span>
    </a>
    <a href="chat-dashboard.php" class="nav-item">
      <i class="fas fa-comments"></i> Chat
    </a>
  </nav>

  <div class="sidebar__footer">
    <a href="logout.php">
      <i class="fas fa-right-from-bracket"></i> Logout
    </a>
  </div>
</aside>

<!-- ═══════════════ MAIN ═══════════════ -->
<div class="main">

  <!-- TOPBAR -->
  <header class="topbar">
    <div class="topbar__title">Overview <span>/ Dashboard</span></div>
    <div class="topbar__right">
      <div class="live-pill">
        <span class="live-dot"></span> Live
      </div>
      <div id="clock"></div>
      <button class="topbar__btn" onclick="location.reload()">
        <i class="fas fa-rotate-right"></i> Refresh
      </button>
    </div>
  </header>

  <div class="page">

    <?php if (isset($dbError)): ?>
    <div class="err-box">
      <i class="fas fa-triangle-exclamation"></i>
      DB Error: <?= htmlspecialchars($dbError) ?>
      &nbsp;|&nbsp; <small>Schema run kiya? → <code>chat/schema.sql</code></small>
    </div>
    <?php endif; ?>

    <!-- ═══════════ KPI CARDS ═══════════ -->
    <div id="overview" class="section-label">
      <span class="section-label__text"><i class="fas fa-tachometer-alt"></i> &nbsp;Key Metrics</span>
    </div>

    <div class="kpi-grid">
      <div class="kpi-card c--cyan">
        <div class="kpi__icon"><i class="fas fa-users"></i></div>
        <div class="kpi__label">Today's Visitors</div>
        <div class="kpi__val"><?= number_format($today ?? 0) ?></div>
        <div class="kpi__sub">Active sessions today</div>
        <i class="fas fa-users kpi__bg-icon"></i>
      </div>
      <div class="kpi-card c--green">
        <div class="kpi__icon"><i class="fas fa-calendar-day"></i></div>
        <div class="kpi__label">This Month</div>
        <div class="kpi__val"><?= number_format($month ?? 0) ?></div>
        <div class="kpi__sub"><?= date('F Y') ?></div>
        <i class="fas fa-calendar kpi__bg-icon"></i>
      </div>
      <div class="kpi-card c--purple">
        <div class="kpi__icon"><i class="fas fa-globe"></i></div>
        <div class="kpi__label">Total Visitors</div>
        <div class="kpi__val"><?= number_format($total ?? 0) ?></div>
        <div class="kpi__sub"><?= number_format($uniqueIPs ?? 0) ?> unique IPs</div>
        <i class="fas fa-globe kpi__bg-icon"></i>
      </div>
      <div class="kpi-card c--yellow">
        <div class="kpi__icon"><i class="fas fa-stopwatch"></i></div>
        <div class="kpi__label">Avg. Time on Page</div>
        <div class="kpi__val"><?= fmtTime($avgTime) ?></div>
        <div class="kpi__sub">Per session average</div>
        <i class="fas fa-clock kpi__bg-icon"></i>
      </div>
      <div class="kpi-card c--pink">
        <div class="kpi__icon"><i class="fas fa-arrow-right-from-bracket"></i></div>
        <div class="kpi__label">Bounce Rate</div>
        <div class="kpi__val"><?= $bounceRate ?>%</div>
        <div class="kpi__sub">Sessions &lt; 10s</div>
        <i class="fas fa-chart-pie kpi__bg-icon"></i>
      </div>
    </div>

    <!-- ═══════════ CHARTS ROW ═══════════ -->
    <div id="traffic" class="section-label">
      <span class="section-label__text"><i class="fas fa-chart-bar"></i> &nbsp;Traffic</span>
    </div>

    <div class="charts-row" style="margin-bottom:28px;">
      <!-- Line Chart -->
      <div class="card">
        <div class="card__head">
          <div class="card__title"><i class="fas fa-chart-area"></i> Daily Visitors — Last 14 Days</div>
          <span class="card__badge">14d</span>
        </div>
        <canvas id="dailyChart"></canvas>
      </div>
      <!-- Doughnut -->
      <div class="card">
        <div class="card__head">
          <div class="card__title"><i class="fas fa-display"></i> Devices</div>
        </div>
        <canvas id="deviceChart"></canvas>
      </div>
    </div>

    <!-- Hourly Heatmap -->
    <div class="card" style="margin-bottom:28px;">
      <div class="card__head">
        <div class="card__title"><i class="fas fa-clock"></i> Hourly Traffic — Today</div>
        <span class="card__badge"><?= date('d M') ?></span>
      </div>
      <?php
        $hourMap = [];
        foreach (($hourly ?? []) as $h) $hourMap[(int)$h['hr']] = (int)$h['cnt'];
        $maxH = max(array_values($hourMap) ?: [1]);
      ?>
      <div class="heatmap-row">
        <?php for ($hr = 0; $hr < 24; $hr++):
          $cnt = $hourMap[$hr] ?? 0;
          $pct = $maxH > 0 ? ($cnt / $maxH) : 0;
          $alpha = 0.1 + $pct * 0.8;
          $col = "rgba(99,179,237,{$alpha})";
        ?>
        <div class="heat-cell" style="background:<?= $col ?>">
          <div class="tooltip"><?= sprintf('%02d:00', $hr) ?> — <?= $cnt ?> visitor<?= $cnt !== 1 ? 's' : '' ?></div>
        </div>
        <?php endfor; ?>
      </div>
      <div class="heat-labels">
        <?php for($hr=0;$hr<24;$hr++): ?>
        <div class="heat-label"><?= $hr ?></div>
        <?php endfor; ?>
      </div>
    </div>

    <!-- ═══════════ WORLD MAP ═══════════ -->
    <div id="map" class="section-label">
      <span class="section-label__text"><i class="fas fa-earth-asia"></i> &nbsp;Geo Location</span>
    </div>

    <div class="map-section">
      <div class="map-wrap">
        <canvas id="worldMap"></canvas>
        <div class="map-count">
          <strong><?= count($mapPoints ?? []) ?></strong>
          location points
        </div>
        <div class="map-legend">
          <div class="map-legend-item">
            <div class="map-legend-dot" style="background:rgba(99,179,237,0.9)"></div>
            1–5 visitors
          </div>
          <div class="map-legend-item">
            <div class="map-legend-dot" style="background:#f6e05e"></div>
            6–20 visitors
          </div>
          <div class="map-legend-item">
            <div class="map-legend-dot" style="background:#fc8181"></div>
            20+ visitors
          </div>
        </div>
      </div>
    </div>

    <!-- ═══════════ AUDIENCE 3-GRID ═══════════ -->
    <div id="audience" class="section-label">
      <span class="section-label__text"><i class="fas fa-users"></i> &nbsp;Audience Breakdown</span>
    </div>

    <div class="audience-grid">
      <!-- Countries -->
      <div class="card">
        <div class="card__head">
          <div class="card__title"><i class="fas fa-flag"></i> Top Countries</div>
          <span class="card__badge"><?= count($countries ?? []) ?></span>
        </div>
        <?php if (!empty($countries)): $max = $countries[0]['cnt']; ?>
        <div class="bar-list">
          <?php foreach($countries as $c): ?>
          <div>
            <div class="bar-item__head">
              <span class="bar-item__name"><?= htmlspecialchars($c['country']) ?></span>
              <span class="bar-item__num"><?= $c['cnt'] ?></span>
            </div>
            <div class="bar-track">
              <div class="bar-fill cy" style="width:<?= round($c['cnt']/$max*100) ?>%"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty"><i class="fas fa-globe"></i>No data yet</div>
        <?php endif; ?>
      </div>

      <!-- Browsers -->
      <div class="card">
        <div class="card__head">
          <div class="card__title"><i class="fas fa-window-maximize"></i> Browsers</div>
        </div>
        <?php if (!empty($browsers)): $max = $browsers[0]['cnt']; ?>
        <div class="bar-list">
          <?php foreach($browsers as $b): ?>
          <div>
            <div class="bar-item__head">
              <span class="bar-item__name"><?= htmlspecialchars($b['browser']) ?></span>
              <span class="bar-item__num"><?= $b['cnt'] ?></span>
            </div>
            <div class="bar-track">
              <div class="bar-fill gr" style="width:<?= round($b['cnt']/$max*100) ?>%"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty"><i class="fas fa-window-maximize"></i>No data yet</div>
        <?php endif; ?>
      </div>

      <!-- OS -->
      <div class="card">
        <div class="card__head">
          <div class="card__title"><i class="fas fa-laptop-code"></i> Operating Systems</div>
        </div>
        <?php if (!empty($osData)): $max = $osData[0]['cnt']; ?>
        <div class="bar-list">
          <?php foreach($osData as $o): ?>
          <div>
            <div class="bar-item__head">
              <span class="bar-item__name"><?= htmlspecialchars($o['os']) ?></span>
              <span class="bar-item__num"><?= $o['cnt'] ?></span>
            </div>
            <div class="bar-track">
              <div class="bar-fill pu" style="width:<?= round($o['cnt']/$max*100) ?>%"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty"><i class="fas fa-laptop"></i>No data yet</div>
        <?php endif; ?>
      </div>
    </div>

    <!-- ═══════════ SECTIONS TABLE ═══════════ -->
    <div id="sections" class="section-label">
      <span class="section-label__text"><i class="fas fa-layer-group"></i> &nbsp;Section Engagement</span>
    </div>

    <div class="card" style="margin-bottom:28px;">
      <?php if (!empty($sections)): $maxSec = $sections[0]['avg_sec']; ?>
      <div class="tbl-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Section ID</th>
            <th>Avg. Time Spent</th>
            <th>Views</th>
            <th style="width:35%">Engagement</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($sections as $s): ?>
          <tr>
            <td><span class="chip sec"><?= htmlspecialchars($s['section_id']) ?></span></td>
            <td><span class="chip time"><i class="fas fa-stopwatch"></i> <?= fmtTime($s['avg_sec']) ?></span></td>
            <td style="color:var(--text)"><?= number_format($s['views']) ?></td>
            <td>
              <div class="tbl-bar">
                <div class="tbl-bar-fill" style="width:<?= $maxSec>0?round($s['avg_sec']/$maxSec*100):0 ?>%"></div>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <?php else: ?>
      <div class="empty"><i class="fas fa-layer-group"></i>Section data abhi available nahi.</div>
      <?php endif; ?>
    </div>

    <!-- ═══════════ RECENT VISITORS ═══════════ -->
    <div id="recent" class="section-label">
      <span class="section-label__text"><i class="fas fa-user-clock"></i> &nbsp;Recent Visitors</span>
    </div>

    <div class="card" style="margin-bottom:40px;">
      <?php if (!empty($recent)): ?>
      <div class="tbl-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>IP Address</th>
            <th>Location</th>
            <th>Device</th>
            <th>Browser / OS</th>
            <th>Time Spent</th>
            <th>Referrer</th>
            <th>Visited At</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($recent as $v):
          $devClass = match($v['device']) { 'mobile'=>'mob', 'tablet'=>'tab', default=>'desk' };
          $devIcon  = deviceIcon($v['device']);
          $ref = $v['referrer'] === 'direct'
            ? '<span style="color:var(--text-muted);font-style:italic">Direct</span>'
            : '<span class="ref-text" title="'.htmlspecialchars($v['referrer']).'">'.htmlspecialchars(parse_url($v['referrer'], PHP_URL_HOST) ?: $v['referrer']).'</span>';
          $city    = ($v['city']   && $v['city']   !== 'Unknown') ? htmlspecialchars($v['city'])   : '';
          $region  = ($v['region'] && $v['region'] !== 'Unknown') ? htmlspecialchars($v['region']) : '';
          $country = htmlspecialchars($v['country'] ?? '');
        ?>
          <tr>
            <td class="ip-text"><?= htmlspecialchars($v['ip']) ?></td>
            <td>
              <div class="loc-city"><?= $city ?: ($region ?: '—') ?></div>
              <?php if ($region && $city): ?>
              <div class="loc-country"><?= $region ?>, <?= $country ?></div>
              <?php elseif ($country): ?>
              <div class="loc-country"><?= $country ?></div>
              <?php endif; ?>
            </td>
            <td>
              <span class="chip <?= $devClass ?>">
                <i class="fas <?= $devIcon ?>"></i>
                <?= ucfirst(htmlspecialchars($v['device'])) ?>
              </span>
            </td>
            <td>
              <div style="font-size:0.76rem;color:var(--text)"><?= htmlspecialchars($v['browser']) ?></div>
              <div style="font-size:0.68rem;color:var(--text-muted)"><?= htmlspecialchars($v['os']) ?></div>
            </td>
            <td class="time-val">
              <?= $v['total_time'] > 0 ? fmtTime($v['total_time']) : '<span style="color:var(--text-muted)">—</span>' ?>
            </td>
            <td><?= $ref ?></td>
            <td class="ts-text"><?= date('d M, H:i', strtotime($v['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <?php else: ?>
      <div class="empty"><i class="fas fa-users"></i>Abhi koi visitor nahi aaya. <code>tracker.js</code> add karo apni site par.</div>
      <?php endif; ?>
    </div>

  </div><!-- /page -->
</div><!-- /main -->

<!-- ═══════════ SCRIPTS ═══════════ -->
<script>
/* ── Clock ── */
function updateClock() {
  var now = new Date();
  document.getElementById('clock').textContent =
    now.toLocaleDateString('en-IN', { day:'2-digit', month:'short' }) + '  ' +
    now.toLocaleTimeString('en-IN', { hour12: false });
}
updateClock();
setInterval(updateClock, 1000);

/* ── Sidebar active on scroll ── */
var sections = document.querySelectorAll('[id]');
var navItems = document.querySelectorAll('.nav-item[href^="#"]');
window.addEventListener('scroll', function () {
  var scrollY = window.scrollY;
  sections.forEach(function (sec) {
    if (sec.offsetTop - 80 <= scrollY) {
      var id = '#' + sec.id;
      navItems.forEach(function (a) {
        a.classList.toggle('active', a.getAttribute('href') === id);
      });
    }
  });
}, { passive: true });

/* ── Daily Line Chart ── */
var dailyData = <?= json_encode($daily ?? []) ?>;
new Chart(document.getElementById('dailyChart'), {
  type: 'line',
  data: {
    labels: dailyData.map(d => {
      var dt = new Date(d.d);
      return dt.toLocaleDateString('en-IN', { day:'2-digit', month:'short' });
    }),
    datasets: [{
      label: 'Visitors',
      data: dailyData.map(d => parseInt(d.cnt)),
      borderColor: '#63b3ed',
      backgroundColor: (ctx) => {
        var gradient = ctx.chart.ctx.createLinearGradient(0, 0, 0, 230);
        gradient.addColorStop(0, 'rgba(99,179,237,0.2)');
        gradient.addColorStop(1, 'rgba(99,179,237,0)');
        return gradient;
      },
      tension: 0.4, fill: true,
      pointBackgroundColor: '#63b3ed',
      pointBorderColor: '#0b1120',
      pointBorderWidth: 2,
      pointRadius: 4, pointHoverRadius: 7
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: true,
    plugins: { legend: { display: false }, tooltip: {
      backgroundColor: '#0f1929',
      borderColor: 'rgba(99,179,237,0.2)', borderWidth: 1,
      titleColor: '#63b3ed', bodyColor: '#7c8fa8',
      padding: 10
    }},
    scales: {
      x: { ticks: { color: '#3d5068', font: { size: 11, family: 'Zen Maru Gothic' } }, grid: { color: 'rgba(255,255,255,0.03)' } },
      y: { ticks: { color: '#3d5068', font: { size: 11, family: 'Zen Maru Gothic' } }, grid: { color: 'rgba(255,255,255,0.03)' }, beginAtZero: true }
    }
  }
});

/* ── Device Doughnut ── */
var deviceData = <?= json_encode($devices ?? []) ?>;
new Chart(document.getElementById('deviceChart'), {
  type: 'doughnut',
  data: {
    labels: deviceData.map(d => d.device.charAt(0).toUpperCase() + d.device.slice(1)),
    datasets: [{
      data: deviceData.map(d => parseInt(d.cnt)),
      backgroundColor: ['#63b3ed','#68d391','#b794f4','#f6ad55'],
      borderColor: '#0b1120',
      borderWidth: 3, hoverBorderWidth: 0
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: true,
    plugins: {
      legend: { position: 'bottom', labels: {
        color: '#7c8fa8', font: { size: 11, family: 'Zen Maru Gothic' }, padding: 16
      }},
      tooltip: {
        backgroundColor: '#0f1929',
        borderColor: 'rgba(99,179,237,0.2)', borderWidth: 1,
        titleColor: '#63b3ed', bodyColor: '#7c8fa8', padding: 10
      }
    },
    cutout: '70%'
  }
});

/* ════════════════════════════════════════
   WORLD MAP — Canvas-based SVG projection
════════════════════════════════════════ */
var mapPoints = <?= json_encode(array_map(function($p) {
    return [
        'lat' => (float)$p['lat'],
        'lon' => (float)$p['lon'],
        'city' => $p['city'],
        'country' => $p['country'],
        'cnt' => (int)$p['cnt']
    ];
}, $mapPoints ?? [])) ?>;

(function() {
  var canvas = document.getElementById('worldMap');
  var ctx    = canvas.getContext('2d');

  function resize() {
    canvas.width  = canvas.offsetWidth;
    canvas.height = canvas.offsetHeight;
    draw();
  }

  /* Equirectangular projection */
  function latLonToXY(lat, lon, w, h) {
    var x = (lon + 180) / 360 * w;
    var y = (90 - lat) / 180 * h;
    return [x, y];
  }

  /* Simplified world map paths (major land masses as polygons) */
  /* We draw a graticule grid + land fill via SVG world paths embedded as image */
  function draw() {
    var W = canvas.width, H = canvas.height;
    ctx.clearRect(0, 0, W, H);

    /* Background */
    ctx.fillStyle = '#0b1120';
    ctx.fillRect(0, 0, W, H);

    /* Graticule grid lines */
    ctx.strokeStyle = 'rgba(99,179,237,0.06)';
    ctx.lineWidth   = 1;

    /* Lat lines */
    for (var lat = -90; lat <= 90; lat += 30) {
      var y = (90 - lat) / 180 * H;
      ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(W, y); ctx.stroke();
    }
    /* Lon lines */
    for (var lon = -180; lon <= 180; lon += 30) {
      var x = (lon + 180) / 360 * W;
      ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, H); ctx.stroke();
    }

    /* ── Load SVG world map as image ── */
    var svgUrl = 'https://raw.githubusercontent.com/holtzy/D3-graph-gallery/master/DATA/world.geojson';

    /* Draw equator label */
    ctx.fillStyle = 'rgba(99,179,237,0.25)';
    ctx.font = '10px Zen Maru Gothic';
    ctx.fillText('0°', 4, H/2 - 3);
    ctx.fillText('90°N', 4, 12);
    ctx.fillText('90°S', 4, H - 4);

    /* Draw visitor points */
    mapPoints.forEach(function(p) {
      if (!p.lat && !p.lon) return;
      var xy  = latLonToXY(p.lat, p.lon, W, H);
      var x = xy[0], y = xy[1];
      var r = p.cnt >= 20 ? 7 : p.cnt >= 6 ? 5 : 4;
      var color = p.cnt >= 20 ? '#fc8181' : p.cnt >= 6 ? '#f6e05e' : '#63b3ed';
      var glow  = p.cnt >= 20 ? 'rgba(252,129,129,0.35)' : p.cnt >= 6 ? 'rgba(246,224,94,0.3)' : 'rgba(99,179,237,0.25)';

      /* Glow ring */
      ctx.beginPath();
      ctx.arc(x, y, r + 4, 0, Math.PI * 2);
      ctx.fillStyle = glow;
      ctx.fill();

      /* Core dot */
      ctx.beginPath();
      ctx.arc(x, y, r, 0, Math.PI * 2);
      ctx.fillStyle = color;
      ctx.fill();

      /* White center */
      ctx.beginPath();
      ctx.arc(x, y, r * 0.4, 0, Math.PI * 2);
      ctx.fillStyle = 'rgba(255,255,255,0.8)';
      ctx.fill();
    });

    /* Continent outlines — draw SVG world using fetch + Path2D */
    drawLandmasses(ctx, W, H);
  }

  /* ── Draw land via GeoJSON ── */
  function drawLandmasses(ctx, W, H) {
    fetch('https://raw.githubusercontent.com/holtzy/D3-graph-gallery/master/DATA/world.geojson')
      .then(function(r) { return r.json(); })
      .then(function(geo) {
        ctx.save();
        ctx.strokeStyle = 'rgba(99,179,237,0.18)';
        ctx.fillStyle   = 'rgba(99,179,237,0.05)';
        ctx.lineWidth   = 0.6;

        geo.features.forEach(function(f) {
          var geom = f.geometry;
          if (!geom) return;

          var rings = geom.type === 'Polygon'
            ? [geom.coordinates]
            : geom.type === 'MultiPolygon'
            ? geom.coordinates
            : [];

          rings.forEach(function(poly) {
            poly.forEach(function(ring) {
              ctx.beginPath();
              ring.forEach(function(pt, i) {
                var xy = latLonToXY(pt[1], pt[0], W, H);
                if (i === 0) ctx.moveTo(xy[0], xy[1]);
                else ctx.lineTo(xy[0], xy[1]);
              });
              ctx.closePath();
              ctx.fill();
              ctx.stroke();
            });
          });
        });

        ctx.restore();

        /* Re-draw points ON TOP of landmasses */
        mapPoints.forEach(function(p) {
          if (!p.lat && !p.lon) return;
          var xy  = latLonToXY(p.lat, p.lon, W, H);
          var x = xy[0], y = xy[1];
          var r = p.cnt >= 20 ? 7 : p.cnt >= 6 ? 5 : 4;
          var color = p.cnt >= 20 ? '#fc8181' : p.cnt >= 6 ? '#f6e05e' : '#63b3ed';
          var glow  = p.cnt >= 20 ? 'rgba(252,129,129,0.35)' : p.cnt >= 6 ? 'rgba(246,224,94,0.3)' : 'rgba(99,179,237,0.25)';

          ctx.beginPath();
          ctx.arc(x, y, r + 4, 0, Math.PI * 2);
          ctx.fillStyle = glow; ctx.fill();

          ctx.beginPath();
          ctx.arc(x, y, r, 0, Math.PI * 2);
          ctx.fillStyle = color; ctx.fill();

          ctx.beginPath();
          ctx.arc(x, y, r * 0.4, 0, Math.PI * 2);
          ctx.fillStyle = 'rgba(255,255,255,0.8)'; ctx.fill();
        });

      })
      .catch(function() {
        /* Fallback: just show points on grid */
      });
  }

  /* Tooltip on hover */
  canvas.addEventListener('mousemove', function(e) {
    var rect = canvas.getBoundingClientRect();
    var mx = e.clientX - rect.left;
    var my = e.clientY - rect.top;
    var W = canvas.width, H = canvas.height;
    var hit = null;
    mapPoints.forEach(function(p) {
      if (!p.lat && !p.lon) return;
      var xy = latLonToXY(p.lat, p.lon, W, H);
      var dx = mx - xy[0], dy = my - xy[1];
      if (Math.sqrt(dx*dx + dy*dy) < 14) hit = p;
    });
    canvas.title = hit ? (hit.city + ', ' + hit.country + ' (' + hit.cnt + ' visitor' + (hit.cnt > 1 ? 's' : '') + ')') : '';
    canvas.style.cursor = hit ? 'pointer' : 'default';
  });

  window.addEventListener('resize', resize);
  resize();
})();

/* ── Auto refresh every 60s ── */
setTimeout(function() { location.reload(); }, 60000);
</script>
</body>
</html>