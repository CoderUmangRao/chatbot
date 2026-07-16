<?php
session_start();
if (empty($_SESSION['agent_logged_in'])) {
    header('Location: login.php');
    exit;
}
$agentName = htmlspecialchars($_SESSION['agent_name'] ?? 'Agent');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"/>
<meta name="theme-color" content="#04080f"/>
<meta name="apple-mobile-web-app-capable" content="yes"/>
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"/>
<meta name="apple-mobile-web-app-title" content="MDW Chat"/>
<title>MDW Live Chat — Dashboard</title>
<link rel="manifest" href="manifest.json"/>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
:root {
  --bg:        #04080f;
  --surface:   #080f1c;
  --surface2:  #0c1525;
  --surface3:  #111c30;
  --border:    rgba(0,229,255,0.09);
  --border2:   rgba(255,255,255,0.06);
  --green:     #25d366;
  --green-dim: rgba(37,211,102,0.12);
  --cyan:      #00e5ff;
  --red:       #ef4444;
  --yellow:    #fbbf24;
  --purple:    #a78bfa;
  --text:      #e2ecff;
  --text-dim:  #94a3b8;
  --muted:     #3d5068;
  --mono:      'Space Mono', monospace;
  --sans:      'DM Sans', sans-serif;
  --sidebar-w: 310px;
  --topbar-h:  56px;
  --info-w:    260px;
  --safe-bottom: env(safe-area-inset-bottom, 0px);
  --safe-top: env(safe-area-inset-top, 0px);
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html, body { height: 100%; overflow: hidden; -webkit-tap-highlight-color: transparent; }

body {
  font-family: var(--sans);
  background: var(--bg);
  color: var(--text);
  display: flex;
  flex-direction: column;
  padding-top: var(--safe-top);
}

/* ══════════════════════════════════
   TOP BAR
══════════════════════════════════ */
.topbar {
  height: var(--topbar-h);
  background: var(--surface);
  border-bottom: 1px solid var(--border2);
  display: flex;
  align-items: center;
  padding: 0 16px;
  gap: 12px;
  flex-shrink: 0;
  z-index: 100;
}

.topbar__brand {
  display: flex; align-items: center; gap: 10px; flex-shrink: 0;
}
.topbar__brand-icon {
  width: 34px; height: 34px;
  background: linear-gradient(135deg, #25d366, #00c45a);
  border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  font-size: 0.85rem; color: #fff;
  box-shadow: 0 4px 12px rgba(37,211,102,0.3);
}
.topbar__brand-name {
  font-family: var(--mono);
  font-size: 0.82rem; font-weight: 700;
  color: var(--text); letter-spacing: 0.5px;
}
.topbar__divider { width: 1px; height: 24px; background: var(--border2); flex-shrink: 0; }

.topbar__stats {
  display: flex; align-items: center; gap: 10px; flex: 1;
}
.stat-pill {
  display: flex; align-items: center; gap: 6px;
  padding: 4px 10px;
  border-radius: 20px; font-size: 0.72rem; font-weight: 600;
  border: 1px solid; font-family: var(--mono);
}
.stat-pill.waiting { background: rgba(251,191,36,0.08); border-color: rgba(251,191,36,0.2); color: var(--yellow); }
.stat-pill.active  { background: rgba(37,211,102,0.08); border-color: rgba(37,211,102,0.2); color: var(--green); }
.stat-pill.total   { background: rgba(0,229,255,0.06);  border-color: rgba(0,229,255,0.15); color: var(--cyan); }
.stat-pill .dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; animation: blink 2s ease-in-out infinite; }
@keyframes blink { 0%,100%{opacity:1} 50%{opacity:0.3} }

.topbar__right { display: flex; align-items: center; gap: 8px; margin-left: auto; }
.agent-badge {
  display: flex; align-items: center; gap: 8px;
  padding: 6px 12px;
  background: var(--surface2); border: 1px solid var(--border2); border-radius: 20px;
  font-size: 0.78rem; color: var(--text-dim);
}
.agent-badge i { color: var(--green); }

/* PWA install button */
#installBtn {
  padding: 7px 12px;
  background: linear-gradient(135deg,rgba(37,211,102,0.15),rgba(0,229,255,0.1));
  border: 1px solid rgba(37,211,102,0.3);
  border-radius: 8px; color: var(--green);
  font-size: 0.72rem; font-family: var(--sans); font-weight: 600;
  cursor: pointer; display: none; align-items: center; gap: 5px; transition: all 0.2s;
}
#installBtn:hover { background: rgba(37,211,102,0.2); }
#installBtn.visible { display: flex; }

/* Notif toggle */
.notif-btn {
  width: 34px; height: 34px;
  background: transparent; border: 1px solid var(--border2); border-radius: 8px;
  color: var(--muted); cursor: pointer; display: flex; align-items: center; justify-content: center;
  font-size: 0.85rem; transition: all 0.2s; position: relative;
}
.notif-btn:hover { background: rgba(255,255,255,0.05); color: var(--text-dim); }
.notif-btn.enabled { color: var(--yellow); border-color: rgba(251,191,36,0.3); }
.notif-btn .notif-dot {
  position: absolute; top: 4px; right: 4px;
  width: 7px; height: 7px; border-radius: 50%; background: var(--red);
  display: none; border: 1px solid var(--bg);
}
.notif-btn.has-badge .notif-dot { display: block; }

/* Analytics button */
.analytics-btn {
  text-decoration: none;
  display: inline-flex; align-items: center; gap: 5px;
  font-size: 0.73rem; padding: 7px 11px;
  color: var(--cyan); border-color: rgba(0,229,255,0.25);
}
.analytics-btn:hover { background: rgba(0,229,255,0.08); color: var(--cyan); }
.analytics-txt { white-space: nowrap; }

.btn-logout {
  padding: 7px 12px; background: transparent;
  border: 1px solid rgba(239,68,68,0.25); border-radius: 8px; color: #ff7070;
  font-size: 0.75rem; font-family: var(--sans); font-weight: 500;
  cursor: pointer; display: flex; align-items: center; gap: 5px; transition: all 0.2s;
}
.btn-logout:hover { background: rgba(239,68,68,0.1); border-color: rgba(239,68,68,0.4); }

/* Mobile menu btn */
.mob-menu-btn {
  display: none;
  width: 34px; height: 34px;
  background: transparent; border: 1px solid var(--border2); border-radius: 8px;
  color: var(--text-dim); cursor: pointer; align-items: center; justify-content: center;
  font-size: 1rem; flex-shrink: 0;
}

/* ══════════════════════════════════
   LAYOUT
══════════════════════════════════ */
.layout {
  display: flex; flex: 1; overflow: hidden; position: relative;
}

/* ══════════════════════════════════
   SIDEBAR
══════════════════════════════════ */
.sidebar {
  width: var(--sidebar-w); flex-shrink: 0;
  background: var(--surface2); border-right: 1px solid var(--border2);
  display: flex; flex-direction: column; overflow: hidden;
  transition: transform 0.3s cubic-bezier(0.4,0,0.2,1);
}

.sidebar__head { padding: 12px 14px; border-bottom: 1px solid var(--border2); flex-shrink: 0; }
.sidebar__head-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.sidebar__title { font-size: 0.72rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: 1.5px; font-family: var(--mono); }
.refresh-btn {
  width: 26px; height: 26px; background: transparent; border: 1px solid var(--border2);
  border-radius: 6px; color: var(--muted); cursor: pointer;
  display: flex; align-items: center; justify-content: center; font-size: 0.72rem; transition: all 0.2s;
}
.refresh-btn:hover { background: rgba(255,255,255,0.05); color: var(--text-dim); }
.refresh-btn.spinning i { animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

.filter-tabs { display: flex; gap: 4px; }
.filter-tab {
  flex: 1; padding: 6px 0; border-radius: 8px; font-size: 0.68rem; font-weight: 600;
  cursor: pointer; border: 1px solid var(--border2); background: transparent;
  color: var(--muted); transition: all 0.2s; font-family: var(--mono);
}
.filter-tab.active { background: var(--green-dim); border-color: rgba(37,211,102,0.3); color: var(--green); }
.filter-tab:hover:not(.active) { background: rgba(255,255,255,0.04); color: var(--text-dim); }

.sidebar__search { padding: 10px 14px; border-bottom: 1px solid var(--border2); flex-shrink: 0; }
.search-wrap { position: relative; }
.search-wrap i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 0.75rem; }
.search-input {
  width: 100%; background: var(--bg); border: 1px solid var(--border); border-radius: 8px;
  padding: 8px 10px 8px 30px; color: var(--text); font-size: 0.8rem; font-family: var(--sans);
  outline: none; transition: border-color 0.2s;
}
.search-input:focus { border-color: rgba(0,229,255,0.25); }
.search-input::placeholder { color: var(--muted); }

.sessions-list { flex: 1; overflow-y: auto; padding: 6px; }
.sessions-list::-webkit-scrollbar { width: 3px; }
.sessions-list::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.07); border-radius: 2px; }

.session-card {
  padding: 11px 12px; border-radius: 10px; cursor: pointer;
  transition: background 0.15s; margin-bottom: 3px;
  border: 1px solid transparent; position: relative; user-select: none;
}
.session-card:hover { background: rgba(255,255,255,0.03); }
.session-card.selected { background: rgba(37,211,102,0.07); border-color: rgba(37,211,102,0.18); }
.sc-row1 { display: flex; justify-content: space-between; align-items: center; margin-bottom: 3px; }
.sc-name { font-size: 0.84rem; font-weight: 600; color: var(--text); }
.sc-time { font-size: 0.64rem; color: var(--muted); font-family: var(--mono); }
.sc-phone { font-size: 0.7rem; color: var(--muted); margin-bottom: 4px; }
.sc-preview { font-size: 0.73rem; color: #3d5068; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 6px; }
.sc-footer { display: flex; align-items: center; gap: 6px; }
.badge-status {
  padding: 2px 8px; border-radius: 20px; font-size: 0.6rem; font-weight: 700;
  text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--mono);
}
.badge-status.waiting { background: rgba(251,191,36,0.12); color: var(--yellow); }
.badge-status.active  { background: rgba(37,211,102,0.12); color: var(--green); }
.badge-status.closed  { background: rgba(100,116,139,0.12); color: #64748b; }
.badge-unread {
  background: var(--red); color: #fff; border-radius: 20px;
  padding: 2px 7px; font-size: 0.6rem; font-weight: 800; font-family: var(--mono);
  animation: badge-pop 0.3s cubic-bezier(0.34,1.56,0.64,1);
}
@keyframes badge-pop { from { transform: scale(0); } to { transform: scale(1); } }
.empty-state { padding: 50px 20px; text-align: center; color: var(--muted); }
.empty-state i { font-size: 2rem; margin-bottom: 10px; display: block; opacity: 0.5; }
.empty-state p { font-size: 0.8rem; }

/* ══════════════════════════════════
   CHAT PANEL
══════════════════════════════════ */
.chat-panel {
  flex: 1; display: flex; flex-direction: column; overflow: hidden; background: var(--bg);
  position: relative;
}

.panel-empty {
  flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
  gap: 14px; color: var(--muted);
}
.panel-empty .big-icon {
  width: 72px; height: 72px; border: 2px dashed rgba(0,229,255,0.1);
  border-radius: 50%; display: flex; align-items: center; justify-content: center;
  font-size: 1.8rem; color: rgba(0,229,255,0.15);
}
.panel-empty p { font-size: 0.85rem; }
.panel-empty span { font-size: 0.72rem; font-family: var(--mono); }

/* Panel header */
.panel-header {
  padding: 12px 18px; background: var(--surface2); border-bottom: 1px solid var(--border2);
  display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;
}
.ph-left { display: flex; flex-direction: column; gap: 3px; }
.ph-name { font-size: 0.95rem; font-weight: 700; color: var(--text); }
.ph-meta { font-size: 0.72rem; color: var(--muted); display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.ph-meta a { color: var(--cyan); text-decoration: none; font-size: 0.7rem; }
.ph-typing { font-size: 0.7rem; color: var(--green); font-style: italic; display: none; animation: fadeIn 0.3s; }
@keyframes fadeIn { from {opacity:0} to {opacity:1} }
.ph-actions { display: flex; gap: 6px; }
.act-btn {
  padding: 6px 11px; border-radius: 8px; font-size: 0.73rem; font-weight: 500;
  cursor: pointer; border: 1px solid var(--border2); background: transparent; color: var(--text-dim);
  font-family: var(--sans); display: flex; align-items: center; gap: 5px; transition: all 0.2s;
}
.act-btn:hover { background: rgba(255,255,255,0.05); }
.act-btn.danger { border-color: rgba(239,68,68,0.25); color: #ff7070; }
.act-btn.danger:hover { background: rgba(239,68,68,0.08); border-color: rgba(239,68,68,0.4); }

/* Messages */
.panel-messages {
  flex: 1; overflow-y: auto; padding: 18px 20px;
  display: flex; flex-direction: column; gap: 12px;
}
.panel-messages::-webkit-scrollbar { width: 4px; }
.panel-messages::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.07); border-radius: 2px; }

.msg { display: flex; flex-direction: column; }
.msg--user  { align-items: flex-start; }
.msg--agent { align-items: flex-end; }

.msg__bubble {
  max-width: 72%; padding: 10px 14px; border-radius: 16px; font-size: 0.86rem;
  line-height: 1.6; word-break: break-word; position: relative;
  animation: msg-in 0.2s ease;
}
@keyframes msg-in { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
.msg--user  .msg__bubble { background: #0a1525; border: 1px solid rgba(0,229,255,0.1); color: var(--text); border-bottom-left-radius: 4px; }
.msg--agent .msg__bubble { background: #0d2b1a; border: 1px solid rgba(37,211,102,0.18); color: #d4f5e0; border-bottom-right-radius: 4px; }

/* Msg actions on hover */
.msg__actions {
  display: none; position: absolute; top: -28px;
  background: var(--surface3); border: 1px solid var(--border2);
  border-radius: 8px; padding: 3px 5px; gap: 2px;
  flex-direction: row; white-space: nowrap; z-index: 10;
}
.msg--agent .msg__actions { right: 0; }
.msg--user  .msg__actions { left: 0; }
.msg__bubble:hover .msg__actions { display: flex; }
.msg-act-btn {
  background: transparent; border: none; color: var(--muted); cursor: pointer;
  font-size: 0.7rem; padding: 3px 6px; border-radius: 5px; transition: all 0.15s;
}
.msg-act-btn:hover { background: rgba(255,255,255,0.08); color: var(--text-dim); }
.msg-act-btn.del:hover { color: var(--red); }

.msg__meta {
  font-size: 0.63rem; color: var(--muted); margin-top: 4px;
  padding: 0 4px; font-family: var(--mono); display: flex; align-items: center; gap: 5px;
}
.read-receipt { color: var(--cyan); font-size: 0.65rem; }
.read-receipt.seen { color: var(--green); }

/* Image msg */
.msg__image { max-width: 200px; border-radius: 10px; cursor: pointer; display: block; border: 1px solid var(--border2); }
.msg__image:hover { opacity: 0.85; }

/* File / PDF msg */
.msg__file {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 12px;
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 10px; cursor: pointer;
  text-decoration: none; color: inherit;
  min-width: 200px; max-width: 260px;
  transition: background 0.15s;
}
.msg__file:hover { background: rgba(255,255,255,0.08); }
.msg__file-icon { font-size: 1.8rem; flex-shrink: 0; line-height: 1; }
.msg__file-info { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.msg__file-name { font-size: 0.8rem; font-weight: 600; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.msg__file-meta { font-size: 0.65rem; color: var(--muted); font-family: var(--mono); }
.msg__file-dl { color: var(--cyan); font-size: 0.85rem; flex-shrink: 0; }

/* Day separator */
.day-sep {
  display: flex; align-items: center; gap: 10px; margin: 6px 0;
}
.day-sep::before, .day-sep::after { content: ''; flex: 1; height: 1px; background: var(--border2); }
.day-sep span { font-size: 0.64rem; color: var(--muted); font-family: var(--mono); white-space: nowrap; }

/* Typing indicator */
.typing-indicator {
  display: flex; align-items: center; gap: 4px; padding: 10px 14px;
  background: #0a1525; border: 1px solid rgba(0,229,255,0.1);
  border-radius: 16px; border-bottom-left-radius: 4px; width: fit-content;
}
.typing-indicator span {
  width: 6px; height: 6px; border-radius: 50%; background: var(--muted);
  animation: typing 1.2s ease-in-out infinite;
}
.typing-indicator span:nth-child(2) { animation-delay: 0.2s; }
.typing-indicator span:nth-child(3) { animation-delay: 0.4s; }
@keyframes typing { 0%,60%,100% { transform: translateY(0); opacity: 0.4; } 30% { transform: translateY(-4px); opacity: 1; } }

/* ══════════════════════════════════
   REPLY AREA
══════════════════════════════════ */
.reply-area {
  padding: 10px 16px calc(10px + var(--safe-bottom));
  background: var(--surface2); border-top: 1px solid var(--border2); flex-shrink: 0;
}

/* Canned responses dropdown */
.canned-dropdown {
  background: var(--surface3); border: 1px solid var(--border2);
  border-radius: 12px; margin-bottom: 8px; overflow: hidden;
  animation: slide-up 0.2s ease; display: none; max-height: 200px; overflow-y: auto;
}
.canned-dropdown.open { display: block; }
@keyframes slide-up { from { opacity:0; transform: translateY(8px); } to { opacity:1; transform: translateY(0); } }
.canned-item {
  padding: 9px 14px; cursor: pointer; transition: background 0.15s;
  display: flex; justify-content: space-between; align-items: center; gap: 10px;
}
.canned-item:hover { background: rgba(255,255,255,0.05); }
.canned-item .shortcut { font-size: 0.72rem; color: var(--cyan); font-family: var(--mono); flex-shrink: 0; }
.canned-item .preview { font-size: 0.78rem; color: var(--text-dim); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.canned-dropdown::-webkit-scrollbar { width: 3px; }
.canned-dropdown::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.07); }

/* Emoji picker */
.emoji-panel {
  display: none; background: var(--surface3); border: 1px solid var(--border2);
  border-radius: 12px; padding: 10px; margin-bottom: 8px;
  animation: slide-up 0.2s ease;
}
.emoji-panel.open { display: block; }
.emoji-grid { display: flex; flex-wrap: wrap; gap: 4px; }
.emoji-btn { background: none; border: none; font-size: 1.3rem; cursor: pointer; padding: 4px; border-radius: 6px; transition: background 0.15s; line-height: 1; }
.emoji-btn:hover { background: rgba(255,255,255,0.08); }

/* Edit mode indicator */
.edit-indicator {
  display: none; align-items: center; gap: 8px; padding: 7px 12px;
  background: rgba(167,139,250,0.1); border: 1px solid rgba(167,139,250,0.2);
  border-radius: 8px; margin-bottom: 8px; font-size: 0.75rem; color: var(--purple);
}
.edit-indicator.show { display: flex; }
.edit-cancel { margin-left: auto; cursor: pointer; color: var(--muted); transition: color 0.15s; }
.edit-cancel:hover { color: var(--red); }

/* Reply toolbar */
.reply-toolbar {
  display: flex; align-items: center; gap: 6px; margin-bottom: 8px;
}
.tb-btn {
  width: 30px; height: 30px; background: transparent; border: 1px solid var(--border2);
  border-radius: 8px; color: var(--muted); cursor: pointer;
  display: flex; align-items: center; justify-content: center; font-size: 0.8rem; transition: all 0.2s;
}
.tb-btn:hover { background: rgba(255,255,255,0.06); color: var(--text-dim); }
.tb-btn.active { background: rgba(0,229,255,0.1); color: var(--cyan); border-color: rgba(0,229,255,0.25); }

/* File preview */
.file-preview {
  display: none; align-items: center; gap: 10px; padding: 8px 12px;
  background: rgba(0,229,255,0.05); border: 1px solid rgba(0,229,255,0.15);
  border-radius: 8px; margin-bottom: 8px;
}
.file-preview.show { display: flex; }
.file-preview img { width: 40px; height: 40px; object-fit: cover; border-radius: 6px; }
.file-preview .file-name { font-size: 0.75rem; color: var(--text-dim); flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.file-preview .file-remove { cursor: pointer; color: var(--muted); font-size: 0.85rem; transition: color 0.15s; }
.file-preview .file-remove:hover { color: var(--red); }

.reply-wrap { display: flex; gap: 8px; align-items: flex-end; }
.reply-input {
  flex: 1; background: var(--bg); border: 1px solid var(--border);
  border-radius: 12px; padding: 10px 13px; color: var(--text);
  font-size: 0.88rem; font-family: var(--sans); outline: none; resize: none;
  max-height: 120px; line-height: 1.5; transition: border-color 0.2s, box-shadow 0.2s;
}
.reply-input:focus { border-color: rgba(37,211,102,0.35); box-shadow: 0 0 0 3px rgba(37,211,102,0.06); }
.reply-input::placeholder { color: var(--muted); }
.reply-input:disabled { opacity: 0.4; cursor: not-allowed; }

.reply-send {
  width: 44px; height: 44px;
  background: linear-gradient(135deg, #25d366, #00c45a);
  border: none; border-radius: 12px; color: #fff; font-size: 1rem;
  cursor: pointer; display: flex; align-items: center; justify-content: center;
  flex-shrink: 0; box-shadow: 0 4px 12px rgba(37,211,102,0.3);
  transition: opacity 0.2s, transform 0.2s;
}
.reply-send:hover:not(:disabled) { opacity: 0.85; transform: scale(1.05); }
.reply-send:disabled { opacity: 0.35; cursor: not-allowed; transform: none; box-shadow: none; }

.reply-hint { margin-top: 6px; font-size: 0.66rem; color: var(--muted); text-align: right; font-family: var(--mono); }

.closed-banner {
  padding: 14px 20px; background: rgba(100,116,139,0.07);
  border-top: 1px solid rgba(100,116,139,0.15);
  text-align: center; font-size: 0.8rem; color: #64748b; flex-shrink: 0;
}
.closed-banner i { margin-right: 6px; }

/* ══════════════════════════════════
   IMAGE LIGHTBOX
══════════════════════════════════ */
.lightbox {
  display: none; position: fixed; inset: 0; z-index: 9000;
  background: rgba(0,0,0,0.9); align-items: center; justify-content: center; cursor: pointer;
}
.lightbox.open { display: flex; }
.lightbox img { max-width: 90vw; max-height: 90vh; border-radius: 12px; }
.lightbox-close {
  position: absolute; top: 20px; right: 20px;
  color: #fff; font-size: 1.5rem; cursor: pointer; background: rgba(255,255,255,0.1);
  width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
}

/* ══════════════════════════════════
   TOAST
══════════════════════════════════ */
.toast {
  position: fixed; bottom: calc(24px + var(--safe-bottom)); right: 24px;
  padding: 12px 18px; border-radius: 10px; font-size: 0.82rem; color: #fff; font-weight: 500;
  z-index: 9999; animation: toast-in 0.3s cubic-bezier(0.34,1.56,0.64,1);
  pointer-events: none; box-shadow: 0 8px 24px rgba(0,0,0,0.4);
}
.toast.success { background: #1a4731; border: 1px solid rgba(37,211,102,0.3); }
.toast.error   { background: #3a1010; border: 1px solid rgba(239,68,68,0.3); }
.toast.info    { background: #0d1f35; border: 1px solid rgba(0,229,255,0.3); color: var(--cyan); }
@keyframes toast-in { from { opacity: 0; transform: translateY(10px) scale(0.95); } to { opacity: 1; transform: translateY(0) scale(1); } }

/* ══════════════════════════════════
   MOBILE OVERLAY
══════════════════════════════════ */
.sidebar-overlay {
  display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6);
  z-index: 199; backdrop-filter: blur(2px);
}

/* ══════════════════════════════════
   RESPONSIVE — TABLET (≤900px)
══════════════════════════════════ */
@media (max-width: 900px) {
  :root { --sidebar-w: 270px; }
  .stat-pill.total { display: none; }
  .agent-badge span { display: none; }
  .analytics-txt { display: none; }
  .analytics-btn { padding: 7px 10px; gap: 0; }
}

/* ══════════════════════════════════
   RESPONSIVE — SMALL TABLET (≤768px)
══════════════════════════════════ */
@media (max-width: 768px) {
  .topbar__stats { gap: 6px; }
  .stat-pill { padding: 4px 8px; font-size: 0.68rem; }
  .topbar__right { gap: 5px; }
  #installBtn { display: none; }
}

/* ══════════════════════════════════
   RESPONSIVE — MOBILE (≤640px)
══════════════════════════════════ */
@media (max-width: 640px) {
  :root { --topbar-h: 52px; }

  .topbar { padding: 0 10px; gap: 5px; }
  .topbar__brand-name { display: none; }
  .topbar__divider { display: none; }
  .topbar__stats { display: none; }
  .agent-badge { display: none; }
  .btn-logout span { display: none; }
  .btn-logout { padding: 7px 10px; }
  .notif-btn[title="Test Sound"] { display: none; }
  .analytics-txt { display: none; }
  .analytics-btn { padding: 7px 10px; gap: 0; }
  .mob-menu-btn { display: flex; }
  #installBtn { display: none; }

  .sidebar {
    position: fixed; left: 0; top: 0; bottom: 0; z-index: 200;
    width: 285px;
    transform: translateX(-100%);
    padding-top: calc(var(--topbar-h) + var(--safe-top));
  }
  .sidebar.open { transform: translateX(0); }
  .sidebar-overlay { display: block; opacity: 0; pointer-events: none; transition: opacity 0.3s; }
  .sidebar-overlay.open { opacity: 1; pointer-events: all; }

  .chat-panel { width: 100%; }
  .panel-header { padding: 10px 14px; }
  .ph-actions .act-btn span { display: none; }
  .act-btn { padding: 7px 10px; }
  .panel-messages { padding: 14px 12px; gap: 10px; }
  .msg__bubble { max-width: 88%; font-size: 0.84rem; }
  .reply-area { padding: 8px 12px calc(8px + var(--safe-bottom)); }

  .swipe-hint {
    position: absolute; left: 0; top: 50%; transform: translateY(-50%);
    width: 4px; height: 60px; background: rgba(37,211,102,0.3);
    border-radius: 0 4px 4px 0; pointer-events: none; animation: pulse-hint 2s ease-in-out 3;
  }
  @keyframes pulse-hint { 0%,100%{opacity:0} 50%{opacity:1} }
}

/* ══════════════════════════════════
   RESPONSIVE — SMALL MOBILE (≤400px)
══════════════════════════════════ */
@media (max-width: 400px) {
  .topbar { padding: 0 8px; gap: 3px; }
  #soundBtn { display: none; }
  .topbar__brand-icon { width: 28px; height: 28px; font-size: 0.75rem; }
}

/* ── Sound unlock banner ── */
.sound-unlock-banner {
  position: fixed; bottom: 70px; right: 24px; z-index: 9998;
  background: var(--surface3); border: 1px solid rgba(37,211,102,0.35);
  border-radius: 12px; padding: 11px 15px;
  display: flex; align-items: center; gap: 10px;
  font-size: 0.8rem; color: var(--text-dim);
  box-shadow: 0 8px 24px rgba(0,0,0,0.5);
  cursor: pointer; animation: toast-in 0.3s cubic-bezier(0.34,1.56,0.64,1);
}
.sound-unlock-banner i { color: var(--green); font-size: 1rem; }
.sound-unlock-banner:hover { background: rgba(37,211,102,0.12); }
</style>
</head>
<body>

<!-- ── TOP BAR ── -->
<div class="topbar">
  <button class="mob-menu-btn" id="mobMenuBtn" onclick="toggleSidebar()">
    <i class="fa-solid fa-bars"></i>
  </button>
  <div class="topbar__brand">
    <div class="topbar__brand-icon"><i class="fa-solid fa-headset"></i></div>
    <div class="topbar__brand-name">MDW Chat</div>
  </div>
  <div class="topbar__divider"></div>
  <div class="topbar__stats">
    <div class="stat-pill waiting"><span class="dot"></span> <span id="statWaiting">0</span> Waiting</div>
    <div class="stat-pill active"><span class="dot"></span>  <span id="statActive">0</span> Active</div>
    <div class="stat-pill total"><span class="dot"></span>   <span id="statTotal">0</span> Total</div>
  </div>
  <div class="topbar__right">
    <button id="installBtn" onclick="installPWA()" title="Install App">
      <i class="fa-solid fa-download"></i> Install App
    </button>
    <!-- FIX: Sound button — no hardcoded style, JS initializes it -->
    <button class="notif-btn" id="soundBtn" onclick="toggleSound()" title="Sound ON">
      <i class="fa-solid fa-volume-high"></i>
    </button>
    <button class="notif-btn" onclick="testSound()" title="Test Sound" style="font-size:0.7rem">
      <i class="fa-solid fa-play"></i>
    </button>
    <button class="notif-btn" id="notifBtn" onclick="toggleNotifications()" title="Enable Notifications">
      <i class="fa-solid fa-bell"></i>
      <span class="notif-dot"></span>
    </button>
    <button class="notif-btn" id="voiceReminderBtn" 
  onclick="toggleVoiceReminder()" 
  title="Voice Reminder ON"
  style="color:var(--purple);border-color:rgba(167,139,250,0.35);">
  <i class="fa-solid fa-bell-concierge"></i>
</button>
    <div class="agent-badge">
      <i class="fa-solid fa-circle-user"></i>
      <span><?= $agentName ?></span>
    </div>
    <a href="analytics.php" class=" analytics-btn" title="Analytics">
      <i class="fa-solid fa-chart-line"></i><span class="analytics-txt"> Analytics</span>
    </a>
    <button class="btn-logout" onclick="logout()">
      <i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span>
    </button>
  </div>
</div>

<!-- ── LAYOUT ── -->
<div class="layout">
  <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

  <!-- ── SIDEBAR ── -->
  <div class="sidebar" id="sidebar">
    <div class="sidebar__head">
      <div class="sidebar__head-top">
        <span class="sidebar__title">Conversations</span>
        <button class="refresh-btn" id="refreshBtn" onclick="manualRefresh()" title="Refresh">
          <i class="fa-solid fa-rotate-right"></i>
        </button>
      </div>
      <div class="filter-tabs">
        <button class="filter-tab active" data-filter="all"     onclick="setFilter('all',this)">All</button>
        <button class="filter-tab"        data-filter="waiting" onclick="setFilter('waiting',this)">Wait</button>
        <button class="filter-tab"        data-filter="active"  onclick="setFilter('active',this)">Active</button>
        <button class="filter-tab"        data-filter="closed"  onclick="setFilter('closed',this)">Closed</button>
      </div>
    </div>
    <div class="sidebar__search">
      <div class="search-wrap">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" class="search-input" id="searchInput"
          placeholder="Search by name or phone..."
          oninput="filterSearch(this.value)"/>
      </div>
    </div>
    <div class="sessions-list" id="sessionsList">
      <div class="empty-state">
        <i class="fa-solid fa-spinner fa-spin"></i>
        <p>Loading conversations...</p>
      </div>
    </div>
  </div>

  <!-- ── CHAT PANEL ── -->
  <div class="chat-panel" id="chatPanel">
    <div class="swipe-hint" id="swipeHint"></div>

    <!-- Empty state -->
    <div class="panel-empty" id="panelEmpty">
      <div class="big-icon"><i class="fa-regular fa-comments"></i></div>
      <p>No conversation selected</p>
      <span>← Select a chat from the sidebar</span>
    </div>

    <!-- Header -->
    <div class="panel-header" id="panelHeader" style="display:none;">
      <div class="ph-left">
        <div style="display:flex;align-items:center;gap:10px">
          <div class="ph-name" id="phName">—</div>
          <div class="ph-typing" id="phTyping"><i class="fa-solid fa-ellipsis" style="margin-right:4px"></i>typing…</div>
        </div>
        <div class="ph-meta" id="phMeta">—</div>
      </div>
      <div class="ph-actions">
        <button class="act-btn" onclick="loadMessages()">
          <i class="fa-solid fa-rotate-right"></i> <span>Refresh</span>
        </button>
        <button class="act-btn danger" onclick="closeSession()">
          <i class="fa-solid fa-circle-xmark"></i> <span>Close</span>
        </button>
      </div>
    </div>

    <!-- Messages -->
    <div class="panel-messages" id="panelMessages" style="display:none;"></div>

    <!-- Reply Area -->
    <div class="reply-area" id="replyArea" style="display:none;">

      <!-- Edit indicator -->
      <div class="edit-indicator" id="editIndicator">
        <i class="fa-solid fa-pen-to-square" style="color:var(--purple)"></i>
        <span id="editIndicatorText">Editing message…</span>
        <span class="edit-cancel" onclick="cancelEdit()"><i class="fa-solid fa-xmark"></i></span>
      </div>

      <!-- File preview -->
      <div class="file-preview" id="filePreview">
        <div id="fileThumbWrap">
          <img id="fileThumb" src="" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:6px;display:none;"/>
          <div id="fileIcon" style="display:none;width:40px;height:40px;border-radius:6px;background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.3);display:flex;align-items:center;justify-content:center;font-size:1.2rem;color:#ef4444;"></div>
        </div>
        <div style="flex:1;min-width:0;">
          <div class="file-name" id="fileName">file.jpg</div>
          <div id="fileSize" style="font-size:0.65rem;color:var(--muted);margin-top:2px;font-family:var(--mono);"></div>
          <!-- Upload progress bar -->
          <div id="uploadProgressWrap" style="display:none;margin-top:5px;">
            <div style="height:3px;background:rgba(255,255,255,0.08);border-radius:2px;overflow:hidden;">
              <div id="uploadProgressBar" style="height:100%;background:var(--green);border-radius:2px;width:0%;transition:width 0.3s;"></div>
            </div>
            <div id="uploadProgressTxt" style="font-size:0.62rem;color:var(--muted);margin-top:3px;font-family:var(--mono);">Uploading…</div>
          </div>
        </div>
        <span class="file-remove" onclick="clearFile()"><i class="fa-solid fa-xmark"></i></span>
      </div>

      <!-- Emoji panel -->
      <div class="emoji-panel" id="emojiPanel">
        <div class="emoji-grid" id="emojiGrid"></div>
      </div>

      <!-- Canned responses -->
      <div class="canned-dropdown" id="cannedDropdown"></div>

      <!-- Toolbar -->
      <div class="reply-toolbar">
        <button class="tb-btn" id="emojiToggleBtn" onclick="toggleEmoji()" title="Emoji"><i class="fa-regular fa-face-smile"></i></button>
        <button class="tb-btn" onclick="triggerFileUpload()" title="Attach image / PDF"><i class="fa-solid fa-paperclip"></i></button>
        <input type="file" id="fileInput" accept="image/*,application/pdf,.pdf,.doc,.docx" style="display:none" onchange="handleFileSelect(this)"/>
        <button class="tb-btn" onclick="showCannedHelp()" title="Canned responses — type /"><i class="fa-solid fa-bolt"></i></button>
        <span style="flex:1"></span>
        <span style="font-size:0.65rem;color:var(--muted);font-family:var(--mono)">Enter=send · Shift+Enter=newline · /=canned</span>
      </div>

      <div class="reply-wrap">
        <textarea class="reply-input" id="replyInput"
          placeholder="Type your reply… (/ for quick replies)"
          rows="2"
          onkeydown="handleKey(event)"
          oninput="handleInput(this)"></textarea>
        <button class="reply-send" id="replySendBtn" onclick="sendReply()">
          <i class="fa-solid fa-paper-plane"></i>
        </button>
      </div>
    </div>

    <!-- Closed banner -->
    <div class="closed-banner" id="closedBanner" style="display:none;">
      <i class="fa-solid fa-lock"></i> This conversation has been closed.
    </div>
  </div>
</div>

<!-- Image lightbox -->
<div class="lightbox" id="lightbox" onclick="closeLightbox()">
  <div class="lightbox-close" onclick="closeLightbox()"><i class="fa-solid fa-xmark"></i></div>
  <img id="lightboxImg" src="" alt=""/>
</div>

<!-- Sound unlock banner -->
<div class="sound-unlock-banner" id="soundUnlockBanner" onclick="dismissUnlockBanner()" style="display:none;">
  <i class="fa-solid fa-volume-high"></i>
  <span>Click anywhere to enable sounds 🔊</span>
  <i class="fa-solid fa-xmark" style="margin-left:4px;opacity:0.5"></i>
</div>

<script>
// ══════════════════════════════════════════════════════
//  CONFIG
// ══════════════════════════════════════════════════════
var BACKEND = 'https://landing.mdigitalwork.com/chat';
var AGENT_KEY = 'mdw_agent_2026_secret';

// ══════════════════════════════════════════════════════
//  CANNED RESPONSES
// ══════════════════════════════════════════════════════
var CANNED = [
  { shortcut: '/hello',    text: 'Hello! 👋 Welcome to MDW Support. How can I help you today?' },
  { shortcut: '/hi',       text: 'Hi there! 😊 How may I assist you?' },
  { shortcut: '/pricing',  text: 'Our pricing plans start from ₹999/month. Please visit our website for full details.' },
  { shortcut: '/wait',     text: 'Please hold on for a moment, I\'m looking into this for you.' },
  { shortcut: '/thanks',   text: 'Thank you for contacting MDW Support! Is there anything else I can help you with?' },
  { shortcut: '/bye',      text: 'Thank you for chatting with us! Have a great day! 😊' },
  { shortcut: '/sorry',    text: 'I apologize for the inconvenience. Let me help you resolve this right away.' },
  { shortcut: '/callback', text: 'Our team will call you back within 24 hours on your registered number.' },
  { shortcut: '/hours',    text: 'We are available Monday–Saturday, 9 AM to 6 PM IST.' },
  { shortcut: '/resolved', text: 'I\'m glad we could resolve your issue! 🎉 Closing this chat now. Feel free to reach out anytime.' }
];

// ══════════════════════════════════════════════════════
//  EMOJIS
// ══════════════════════════════════════════════════════
var EMOJIS = ['😊','😀','😂','🥰','😎','👍','👋','🙏','❤️','🔥','✅','⚡','🎉','💯','🤝','😅','🤔','💪','📞','💬','✍️','📌','🚀','⭐','🙌'];

// ══════════════════════════════════════════════════════
//  STATE
// ══════════════════════════════════════════════════════
var allSessions      = [];
var currentFilter    = 'all';
var searchQuery      = '';
var currentSession   = null;
var lastMsgId        = 0;
var sessionsTimer    = null;
var messagesTimer    = null;
var totalUnread      = 0;
var origTitle        = 'MDW Live Chat — Dashboard';
var notifEnabled     = false;
var deferredInstall  = null;
var editingMsgId     = null;
var selectedFile     = null;
var knownSessionIds  = new Set();
var agentIsTyping    = false;
var typingTimer      = null;

// Swipe state
var touchStartX = 0, touchStartY = 0;

// ══════════════════════════════════════════════════════
//  PWA
// ══════════════════════════════════════════════════════
window.addEventListener('beforeinstallprompt', function(e) {
  e.preventDefault();
  deferredInstall = e;
  document.getElementById('installBtn').classList.add('visible');
});

function installPWA() {
  if (!deferredInstall) return;
  deferredInstall.prompt();
  deferredInstall.userChoice.then(function(r) {
    if (r.outcome === 'accepted') {
      document.getElementById('installBtn').classList.remove('visible');
      showToast('App installed! 🎉', 'success');
    }
    deferredInstall = null;
  });
}

// ══════════════════════════════════════════════════════
//  NOTIFICATIONS  ← FIX: button-only trigger, proper state
// ══════════════════════════════════════════════════════
function enableNotifications() {
  notifEnabled = true;
  var btn = document.getElementById('notifBtn');
  btn.classList.add('enabled');
  btn.style.color       = 'var(--yellow)';
  btn.style.borderColor = 'rgba(251,191,36,0.3)';
  btn.title = 'Notifications ON — click to disable';
}

function toggleNotifications() {
  if (notifEnabled) {
    // Turn OFF
    notifEnabled = false;
    var btn = document.getElementById('notifBtn');
    btn.classList.remove('enabled');
    btn.style.color       = '';
    btn.style.borderColor = '';
    btn.title = 'Enable Notifications';
    showToast('Notifications disabled', 'info');
    return;
  }

  // Turn ON — request permission first
  if (!('Notification' in window)) {
    showToast('Browser does not support notifications', 'error');
    return;
  }
  if (Notification.permission === 'granted') {
    enableNotifications();
    showToast('🔔 Notifications enabled!', 'success');
  } else if (Notification.permission === 'denied') {
    showToast('Notifications blocked — allow in browser settings', 'error');
  } else {
    Notification.requestPermission().then(function(p) {
      if (p === 'granted') {
        enableNotifications();
        showToast('🔔 Notifications enabled!', 'success');
      } else {
        showToast('Notification permission denied', 'error');
      }
    });
  }
}

function sendPushNotif(title, body) {
  if (!notifEnabled || Notification.permission !== 'granted') return;
  if (document.hasFocus()) return;
  var n = new Notification(title, {
    body: body,
    icon: 'icon-192.png',
    badge: 'icon-72.png',
    tag: 'mdw-chat'
  });
  n.onclick = function() { window.focus(); n.close(); };
  setTimeout(function() { n.close(); }, 6000);
}

// ══════════════════════════════════════════════════════
//  SOUND SYSTEM  ← FIX: button initializes via JS on load
// ══════════════════════════════════════════════════════
var soundEnabled    = true;
var userInteracted  = false;
var audioCtx        = null;

var sounds = {
  message:  new Audio('sounds/message.mp3'),
  session:  new Audio('sounds/session.mp3'),
  notify:   new Audio('sounds/notify.mp3')
};
sounds.message.volume = 0.6;
sounds.session.volume = 0.7;
sounds.notify.volume  = 0.6;
Object.values(sounds).forEach(function(a) { a.preload = 'auto'; a.load(); });

function unlockAudio() {
  if (userInteracted) return;
  userInteracted = true;
  if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume();
  Object.values(sounds).forEach(function(a) {
    var p = a.play();
    if (p && p.then) p.then(function() { a.pause(); a.currentTime = 0; }).catch(function(){});
  });
}
['click','touchstart','keydown'].forEach(function(evt) {
  document.addEventListener(evt, unlockAudio, { once: false, passive: true });
});

function playSound(name) {
  if (!soundEnabled) return;
  if (!userInteracted) return;
  var audio = sounds[name];
  if (!audio) return;
  try {
    audio.currentTime = 0;
    var p = audio.play();
    if (p && p.catch) p.catch(function() { playBeep(name); });
  } catch(e) { playBeep(name); }
}

function playBeep(name) {
  try {
    if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    if (audioCtx.state === 'suspended') { audioCtx.resume(); return; }
    var freqs   = { message: [880, 0], session: [660, 880], notify: [523, 659] };
    var pattern = freqs[name] || [880, 0];
    pattern.forEach(function(freq, i) {
      if (!freq) return;
      var o = audioCtx.createOscillator();
      var g = audioCtx.createGain();
      o.connect(g); g.connect(audioCtx.destination);
      o.type = 'sine';
      o.frequency.setValueAtTime(freq, audioCtx.currentTime + i * 0.18);
      g.gain.setValueAtTime(0, audioCtx.currentTime + i * 0.18);
      g.gain.linearRampToValueAtTime(0.15, audioCtx.currentTime + i * 0.18 + 0.02);
      g.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + i * 0.18 + 0.4);
      o.start(audioCtx.currentTime + i * 0.18);
      o.stop(audioCtx.currentTime + i * 0.18 + 0.4);
    });
  } catch(e) {}
}

function playNewMessage() { playSound('message'); }
function playNewSession()  { playSound('session');  }
function playNotify()      { playSound('notify');   }

// FIX: toggleSound properly updates button color + icon + border
function toggleSound() {
  soundEnabled = !soundEnabled;
  var btn = document.getElementById('soundBtn');
  if (btn) {
    if (soundEnabled) {
      btn.title            = 'Sound ON';
      btn.innerHTML        = '<i class="fa-solid fa-volume-high"></i>';
      btn.style.color       = 'var(--green)';
      btn.style.borderColor = 'rgba(37,211,102,0.3)';
    } else {
      btn.title            = 'Sound OFF';
      btn.innerHTML        = '<i class="fa-solid fa-volume-xmark"></i>';
      btn.style.color       = 'var(--muted)';
      btn.style.borderColor = '';
    }
  }
  showToast(soundEnabled ? '🔊 Sound ON' : '🔇 Sound OFF', 'info');
}

function testSound() {
  unlockAudio();
  setTimeout(function() { playSound('message'); }, 100);
  showToast('🔊 Testing sound…', 'info');
}

// ── Init sound button state on page load ──
function initSoundBtn() {
  var btn = document.getElementById('soundBtn');
  if (!btn) return;
  btn.style.color       = 'var(--green)';
  btn.style.borderColor = 'rgba(37,211,102,0.3)';
}

// ══════════════════════════════════════════════════════
//  TAB TITLE
// ══════════════════════════════════════════════════════
function updateTabTitle() {
  document.title = totalUnread > 0
    ? '(' + totalUnread + ') MDW Chat'
    : origTitle;
}

// ══════════════════════════════════════════════════════
//  SESSIONS  ← FIX: sort by updated_at descending so
//              latest activity always floats to top
// ══════════════════════════════════════════════════════
function loadSessions(silent) {
  if (!silent) document.getElementById('refreshBtn').classList.add('spinning');

  fetch(BACKEND + '/chat-sessions.php?status=all', { headers: { 'X-Agent-Key': AGENT_KEY } })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      document.getElementById('refreshBtn').classList.remove('spinning');
      if (!data.success) return;

      var newSessions = data.sessions || [];

      // Merge local timestamps: if bumpSessionToTop set a newer ts locally, keep it
      // This prevents server stale updated_at from undoing our sort
      var localTsMap = {};
      allSessions.forEach(function(s) { localTsMap[s.session_id] = s.updated_at; });
      newSessions.forEach(function(s) {
        var localTs = localTsMap[s.session_id];
        if (localTs && new Date(localTs) > new Date(s.updated_at)) {
          s.updated_at = localTs;
        }
      });

      // Sort by updated_at descending — new message = top
      newSessions.sort(function(a, b) {
        return new Date(b.updated_at) - new Date(a.updated_at);
      });

      // Detect truly new sessions
      newSessions.forEach(function(s) {
        if (!knownSessionIds.has(s.session_id) && knownSessionIds.size > 0) {
          playNewSession();
          playNotify();
          sendPushNotif('New Chat — ' + s.name, s.last_message || 'Started a conversation');
          showToast('🆕 New chat from ' + s.name, 'info');
        }
        knownSessionIds.add(s.session_id);
      });

      // Count unread
      totalUnread = 0;
      newSessions.forEach(function(s) {
        var unread   = parseInt(s.unread_count) || 0;
        var isCurrent = currentSession && currentSession.session_id === s.session_id;
        if (!isCurrent) totalUnread += unread;
        if (unread > 0 && !isCurrent) {
          sendPushNotif('Message from ' + s.name, s.last_message || '');
        }
      });

      updateTabTitle();
      var notifBtn = document.getElementById('notifBtn');
      if (totalUnread > 0) notifBtn.classList.add('has-badge');
      else notifBtn.classList.remove('has-badge');

      allSessions = newSessions;
      updateStats();
      applyFilters();
    })
    .catch(function() {
      document.getElementById('refreshBtn').classList.remove('spinning');
    });
}

function updateStats() {
  var waiting = allSessions.filter(function(s){ return s.status === 'waiting'; }).length;
  var active  = allSessions.filter(function(s){ return s.status === 'active'; }).length;
  document.getElementById('statWaiting').textContent = waiting;
  document.getElementById('statActive').textContent  = active;
  document.getElementById('statTotal').textContent   = allSessions.length;
}

function applyFilters() {
  var q = searchQuery.toLowerCase();
  var filtered = allSessions.filter(function(s) {
    var matchFilter = currentFilter === 'all' || s.status === currentFilter;
    var matchSearch = !q || s.name.toLowerCase().includes(q) || s.phone.toLowerCase().includes(q);
    return matchFilter && matchSearch;
  });
  renderSessions(filtered);
}

function renderSessions(sessions) {
  var list = document.getElementById('sessionsList');
  if (!sessions || sessions.length === 0) {
    list.innerHTML = '<div class="empty-state"><i class="fa-regular fa-comment-slash"></i><p>No conversations found</p></div>';
    return;
  }
  list.innerHTML = sessions.map(function(s) {
    var isSelected = currentSession && currentSession.session_id === s.session_id;
    var unread     = parseInt(s.unread_count) || 0;
    var preview    = s.last_message ? esc(s.last_message).substring(0, 55) : '<em>No messages</em>';
    var timeStr    = relativeTime(s.updated_at);
    return '<div class="session-card' + (isSelected ? ' selected' : '') + '" onclick=\'openSession(' + JSON.stringify(s).replace(/'/g, "&#39;") + ')\'>' +
      '<div class="sc-row1"><span class="sc-name">' + esc(s.name) + '</span><span class="sc-time">' + timeStr + '</span></div>' +
      '<div class="sc-phone"><i class="fa-solid fa-phone" style="font-size:9px;margin-right:4px;opacity:.5"></i>' + esc(s.phone) + '</div>' +
      '<div class="sc-preview">' + preview + '</div>' +
      '<div class="sc-footer"><span class="badge-status ' + s.status + '">' + s.status + '</span>' +
        (unread > 0 ? '<span class="badge-unread">' + unread + ' new</span>' : '') + '</div>' +
    '</div>';
  }).join('');
}

// ══════════════════════════════════════════════════════
//  OPEN SESSION
// ══════════════════════════════════════════════════════
function openSession(session) {
  currentSession = session;
  lastMsgId      = 0;

  document.getElementById('panelEmpty').style.display    = 'none';
  document.getElementById('panelHeader').style.display   = 'flex';
  document.getElementById('panelMessages').style.display = 'flex';
  document.getElementById('phName').textContent = session.name;

  var pageLink = session.page_url
    ? ' · <a href="' + esc(session.page_url) + '" target="_blank">View Page <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:9px"></i></a>'
    : '';
  document.getElementById('phMeta').innerHTML =
    '<i class="fa-solid fa-phone" style="font-size:10px;opacity:.5;margin-right:4px"></i>' + esc(session.phone) + pageLink;

  if (session.status === 'closed') {
    document.getElementById('replyArea').style.display    = 'none';
    document.getElementById('closedBanner').style.display = 'block';
  } else {
    document.getElementById('replyArea').style.display    = 'block';
    document.getElementById('closedBanner').style.display = 'none';
    setTimeout(function(){ document.getElementById('replyInput').focus(); }, 100);
  }

  document.getElementById('panelMessages').innerHTML = '';
  cancelEdit();
  loadMessages();

  if (messagesTimer) clearInterval(messagesTimer);
  messagesTimer = setInterval(function() {
    pollMessages();
    pollTyping();
  }, 3000);

  closeSidebar();
  loadSessions(true);
}

// ══════════════════════════════════════════════════════
//  MESSAGES
// ══════════════════════════════════════════════════════
function loadMessages() {
  if (!currentSession) return;
  fetch(BACKEND + '/chat-fetch.php?session_id=' + currentSession.session_id + '&after_id=0', {
    headers: { 'X-Agent-Key': AGENT_KEY }
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (!data.success || !data.messages) return;
    document.getElementById('panelMessages').innerHTML = '';
    lastMsgId = 0;
    data.messages.forEach(appendMessage);
    if (data.last_id) lastMsgId = data.last_id;
    scrollBottom();
  });
}

// Locally move a session to top of allSessions array + re-render sidebar immediately
// This works even if server's updated_at is stale or slow to update
function bumpSessionToTop(sessionId, lastMsg) {
  var idx = allSessions.findIndex(function(s) { return s.session_id === sessionId; });
  if (idx === -1) return;
  var session = allSessions.splice(idx, 1)[0];
  session.updated_at   = new Date().toISOString(); // set to NOW locally
  if (lastMsg) session.last_message = lastMsg;
  allSessions.unshift(session); // move to front
  applyFilters(); // re-render sidebar
}

function pollMessages() {
  if (!currentSession) return;
  fetch(BACKEND + '/chat-fetch.php?session_id=' + currentSession.session_id + '&after_id=' + lastMsgId, {
    headers: { 'X-Agent-Key': AGENT_KEY }
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (!data.success || !data.messages || !data.messages.length) return;
    var hadNew = false;
    var lastText = '';
    data.messages.forEach(function(msg) {
      appendMessage(msg);
      if (msg.sender !== 'agent') { hadNew = true; lastText = msg.message || ''; }
    });
    if (data.last_id) lastMsgId = data.last_id;
    scrollBottom();
    if (hadNew) {
      playNewMessage();
      sendPushNotif('New message from ' + currentSession.name, lastText);
      // Bump this session to top immediately without waiting for server
      bumpSessionToTop(currentSession.session_id, lastText);
    }
  });
}

function appendMessage(msg) {
  var panel   = document.getElementById('panelMessages');
  var isAgent = msg.sender === 'agent';
  var div     = document.createElement('div');
  div.className = 'msg msg--' + (isAgent ? 'agent' : 'user');
  div.dataset.msgId = msg.id;

  var label = isAgent ? 'You' : esc(currentSession ? currentSession.name : 'User');

  var actionsHtml = '';
  if (isAgent && msg.message_type !== 'image' && msg.message_type !== 'file') {
    actionsHtml = '<div class="msg__actions">' +
      '<button class="msg-act-btn" onclick="startEdit(' + msg.id + ',this)" title="Edit"><i class="fa-solid fa-pen"></i></button>' +
      '<button class="msg-act-btn del" onclick="deleteMsg(' + msg.id + ',this)" title="Delete"><i class="fa-solid fa-trash"></i></button>' +
    '</div>';
  }

  var receipt = isAgent
    ? '<span class="read-receipt' + (msg.is_read ? ' seen' : '') + '" title="' + (msg.is_read ? 'Seen' : 'Sent') + '">' +
      (msg.is_read ? '✓✓' : '✓') + '</span>'
    : '';

  var contentHtml;
  var msgText = msg.message || '';
  var ext = msgText.split('.').pop().toLowerCase().split('?')[0];
  var isImageMsg = msg.message_type === 'image' || msgText.match(/\.(jpg|jpeg|png|gif|webp)(\?|$)/i);
  var isPdfMsg   = msg.message_type === 'file' && ext === 'pdf' || msgText.match(/\.pdf(\?|$)/i);
  var isDocMsg   = msg.message_type === 'file' && ['doc','docx','xls','xlsx'].includes(ext);

  if (isImageMsg) {
    contentHtml = '<img class="msg__image" src="' + esc(msgText) + '" alt="Image" onclick="openLightbox(\'' + esc(msgText) + '\')" loading="lazy"/>';
  } else if (isPdfMsg) {
    var fname = decodeURIComponent(msgText.split('/').pop().split('?')[0]);
    contentHtml =
      '<a class="msg__file" href="' + esc(msgText) + '" target="_blank" download>' +
        '<div class="msg__file-icon" style="color:#ef4444">📄</div>' +
        '<div class="msg__file-info">' +
          '<span class="msg__file-name">' + esc(fname) + '</span>' +
          '<span class="msg__file-meta">PDF Document · Click to open</span>' +
        '</div>' +
        '<i class="fa-solid fa-arrow-down-to-line msg__file-dl"></i>' +
      '</a>';
  } else if (isDocMsg) {
    var docIcons = { doc:'📝', docx:'📝', xls:'📊', xlsx:'📊' };
    var fname2 = decodeURIComponent(msgText.split('/').pop().split('?')[0]);
    contentHtml =
      '<a class="msg__file" href="' + esc(msgText) + '" target="_blank" download>' +
        '<div class="msg__file-icon">' + (docIcons[ext] || '📎') + '</div>' +
        '<div class="msg__file-info">' +
          '<span class="msg__file-name">' + esc(fname2) + '</span>' +
          '<span class="msg__file-meta">' + ext.toUpperCase() + ' File · Click to download</span>' +
        '</div>' +
        '<i class="fa-solid fa-arrow-down-to-line msg__file-dl"></i>' +
      '</a>';
  } else {
    contentHtml = actionsHtml + esc(msgText);
  }

  div.innerHTML =
    '<div class="msg__bubble">' + contentHtml + '</div>' +
    '<div class="msg__meta">' + label + ' · ' + formatTime(msg.created_at) + receipt + '</div>';

  panel.appendChild(div);
}

function scrollBottom() {
  var p = document.getElementById('panelMessages');
  p.scrollTop = p.scrollHeight;
}

// ══════════════════════════════════════════════════════
//  TYPING INDICATOR
// ══════════════════════════════════════════════════════
var typingVisible    = false;
var typingHideTimer  = null;

function pollTyping() {
  if (!currentSession) return;
  fetch(BACKEND + '/chat-typing-status.php?session_id=' + currentSession.session_id + '&who=user', {
    headers: { 'X-Agent-Key': AGENT_KEY }
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (data && data.is_typing) showTypingIndicator();
    else hideTypingIndicator();
  })
  .catch(function() {});
}

function showTypingIndicator() {
  if (typingVisible) {
    clearTimeout(typingHideTimer);
    typingHideTimer = setTimeout(hideTypingIndicator, 4000);
    return;
  }
  typingVisible = true;
  var ph = document.getElementById('phTyping');
  if (ph) ph.style.display = 'inline-flex';
  var panel = document.getElementById('panelMessages');
  var existing = document.getElementById('typingBubble');
  if (!existing) {
    var bubble = document.createElement('div');
    bubble.id = 'typingBubble';
    bubble.className = 'msg msg--user';
    bubble.innerHTML =
      '<div class="typing-indicator"><span></span><span></span><span></span></div>' +
      '<div class="msg__meta" style="font-size:0.62rem">User is typing…</div>';
    panel.appendChild(bubble);
    scrollBottom();
  }
  clearTimeout(typingHideTimer);
  typingHideTimer = setTimeout(hideTypingIndicator, 4000);
}

function hideTypingIndicator() {
  typingVisible = false;
  var ph = document.getElementById('phTyping');
  if (ph) ph.style.display = 'none';
  var bubble = document.getElementById('typingBubble');
  if (bubble) bubble.remove();
}

// ══════════════════════════════════════════════════════
//  SEND REPLY
// ══════════════════════════════════════════════════════
function sendReply() {
  var input = document.getElementById('replyInput');
  var text  = input.value.trim();
  if (!currentSession) return;
  if (editingMsgId) { submitEdit(); return; }
  if (selectedFile) { sendFile(); return; }
  if (!text) return;

  var btn = document.getElementById('replySendBtn');
  btn.disabled = true;

  fetch(BACKEND + '/chat-reply.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Agent-Key': AGENT_KEY },
    body: JSON.stringify({ session_id: currentSession.session_id, message: text })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    btn.disabled = false;
    if (data.success) {
      input.value = ''; input.style.height = 'auto';
      closeCanned(); closeEmoji();
      pollMessages();
      showToast('Message sent!', 'success');
    } else {
      showToast('Failed: ' + (data.message || 'Error'), 'error');
    }
  })
  .catch(function() { btn.disabled = false; showToast('Connection error.', 'error'); });
}

// ══════════════════════════════════════════════════════
//  FILE / IMAGE / PDF UPLOAD
// ══════════════════════════════════════════════════════
var FILE_ICONS = {
  'pdf':  { icon: '📄', color: '#ef4444', bg: 'rgba(239,68,68,0.15)', border: 'rgba(239,68,68,0.3)' },
  'doc':  { icon: '📝', color: '#3b82f6', bg: 'rgba(59,130,246,0.15)', border: 'rgba(59,130,246,0.3)' },
  'docx': { icon: '📝', color: '#3b82f6', bg: 'rgba(59,130,246,0.15)', border: 'rgba(59,130,246,0.3)' },
  'xls':  { icon: '📊', color: '#22c55e', bg: 'rgba(34,197,94,0.15)', border: 'rgba(34,197,94,0.3)' },
  'xlsx': { icon: '📊', color: '#22c55e', bg: 'rgba(34,197,94,0.15)', border: 'rgba(34,197,94,0.3)' }
};

function getFileExt(name) { return (name.split('.').pop() || '').toLowerCase(); }
function formatBytes(bytes) {
  if (bytes < 1024) return bytes + ' B';
  if (bytes < 1024*1024) return (bytes/1024).toFixed(1) + ' KB';
  return (bytes/1024/1024).toFixed(1) + ' MB';
}
function triggerFileUpload() { document.getElementById('fileInput').click(); }

function handleFileSelect(input) {
  var file = input.files[0];
  if (!file) return;
  var maxSize = 10 * 1024 * 1024;
  if (file.size > maxSize) { showToast('File too large (max 10MB)', 'error'); return; }
  selectedFile = file;
  var ext      = getFileExt(file.name);
  var isImage  = file.type.startsWith('image/');
  document.getElementById('fileName').textContent = file.name.length > 30 ? file.name.substring(0,27)+'…' : file.name;
  document.getElementById('fileSize').textContent = formatBytes(file.size);
  document.getElementById('filePreview').classList.add('show');
  var thumbEl = document.getElementById('fileThumb');
  var iconEl  = document.getElementById('fileIcon');
  if (isImage) {
    var reader = new FileReader();
    reader.onload = function(e) {
      thumbEl.src = e.target.result;
      thumbEl.style.display = 'block';
      iconEl.style.display  = 'none';
    };
    reader.readAsDataURL(file);
  } else {
    thumbEl.style.display = 'none';
    var fi = FILE_ICONS[ext] || { icon: '📎', color: '#94a3b8', bg: 'rgba(148,163,184,0.15)', border: 'rgba(148,163,184,0.3)' };
    iconEl.style.cssText = 'display:flex;width:40px;height:40px;border-radius:6px;background:' + fi.bg + ';border:1px solid ' + fi.border + ';align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;';
    iconEl.textContent = fi.icon;
  }
}

function clearFile() {
  selectedFile = null;
  document.getElementById('filePreview').classList.remove('show');
  document.getElementById('fileInput').value = '';
  document.getElementById('fileThumb').src = '';
  document.getElementById('fileThumb').style.display = 'none';
  document.getElementById('fileIcon').style.display = 'none';
  document.getElementById('uploadProgressWrap').style.display = 'none';
  document.getElementById('uploadProgressBar').style.width = '0%';
}

function sendFile() {
  if (!selectedFile || !currentSession) return;
  var btn = document.getElementById('replySendBtn');
  btn.disabled = true;
  document.getElementById('uploadProgressWrap').style.display = 'block';
  document.getElementById('uploadProgressTxt').textContent = 'Uploading…';
  var formData = new FormData();
  formData.append('session_id', currentSession.session_id);
  formData.append('file', selectedFile);
  formData.append('file_name', selectedFile.name);
  formData.append('file_type', selectedFile.type);
  var xhr = new XMLHttpRequest();
  xhr.open('POST', BACKEND + '/chat-upload.php');
  xhr.setRequestHeader('X-Agent-Key', AGENT_KEY);
  xhr.upload.onprogress = function(e) {
    if (e.lengthComputable) {
      var pct = Math.round((e.loaded / e.total) * 100);
      document.getElementById('uploadProgressBar').style.width = pct + '%';
      document.getElementById('uploadProgressTxt').textContent = 'Uploading… ' + pct + '%';
    }
  };
  xhr.onload = function() {
    btn.disabled = false;
    try {
      var data = JSON.parse(xhr.responseText);
      if (data.success) {
        document.getElementById('uploadProgressTxt').textContent = 'Sent! ✓';
        setTimeout(function() { clearFile(); }, 800);
        pollMessages();
        showToast('File sent! 📎', 'success');
      } else {
        document.getElementById('uploadProgressWrap').style.display = 'none';
        showToast('Upload failed: ' + (data.message || 'Error'), 'error');
      }
    } catch(e) {
      document.getElementById('uploadProgressWrap').style.display = 'none';
      showToast('Upload error', 'error');
    }
  };
  xhr.onerror = function() {
    btn.disabled = false;
    document.getElementById('uploadProgressWrap').style.display = 'none';
    showToast('Connection error', 'error');
  };
  xhr.send(formData);
}

// ══════════════════════════════════════════════════════
//  EDIT MESSAGE
// ══════════════════════════════════════════════════════
function startEdit(msgId, btn) {
  var bubble   = btn.closest('.msg__bubble');
  var textNode = Array.from(bubble.childNodes).find(function(n) { return n.nodeType === 3; });
  var text     = textNode ? textNode.textContent.trim() : '';
  editingMsgId = msgId;
  document.getElementById('replyInput').value = text;
  document.getElementById('editIndicatorText').textContent = 'Editing message…';
  document.getElementById('editIndicator').classList.add('show');
  document.getElementById('replyInput').focus();
  autoResize(document.getElementById('replyInput'));
}

function submitEdit() {
  var text = document.getElementById('replyInput').value.trim();
  if (!text || !editingMsgId) return;
  fetch(BACKEND + '/chat-edit.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Agent-Key': AGENT_KEY },
    body: JSON.stringify({ message_id: editingMsgId, message: text, session_id: currentSession.session_id })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (data.success) {
      cancelEdit();
      document.getElementById('replyInput').value = '';
      loadMessages();
      showToast('Message edited', 'success');
    } else {
      showToast('Edit failed', 'error');
    }
  });
}

function cancelEdit() {
  editingMsgId = null;
  document.getElementById('editIndicator').classList.remove('show');
  document.getElementById('replyInput').value = '';
  document.getElementById('replyInput').style.height = 'auto';
}

// ══════════════════════════════════════════════════════
//  DELETE MESSAGE
// ══════════════════════════════════════════════════════
function deleteMsg(msgId, btn) {
  if (!confirm('Delete this message?')) return;
  fetch(BACKEND + '/chat-delete.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Agent-Key': AGENT_KEY },
    body: JSON.stringify({ message_id: msgId, session_id: currentSession.session_id })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (data.success) {
      var card = document.querySelector('[data-msg-id="' + msgId + '"]');
      if (card) {
        card.style.opacity = '0';
        card.style.transform = 'scale(0.9)';
        card.style.transition = 'all 0.2s';
        setTimeout(function() { card.remove(); }, 200);
      }
      showToast('Message deleted', 'success');
    }
  });
}

// ══════════════════════════════════════════════════════
//  EMOJI PICKER
// ══════════════════════════════════════════════════════
function initEmojis() {
  var grid = document.getElementById('emojiGrid');
  grid.innerHTML = EMOJIS.map(function(e) {
    return '<button class="emoji-btn" onclick="insertEmoji(\'' + e + '\')">' + e + '</button>';
  }).join('');
}

function toggleEmoji() {
  var panel = document.getElementById('emojiPanel');
  var btn   = document.getElementById('emojiToggleBtn');
  var open  = panel.classList.toggle('open');
  btn.classList.toggle('active', open);
  if (open) closeCanned();
}

function closeEmoji() {
  document.getElementById('emojiPanel').classList.remove('open');
  document.getElementById('emojiToggleBtn').classList.remove('active');
}

function insertEmoji(emoji) {
  var inp = document.getElementById('replyInput');
  var pos = inp.selectionStart || 0;
  inp.value = inp.value.substring(0, pos) + emoji + inp.value.substring(pos);
  inp.selectionStart = inp.selectionEnd = pos + emoji.length;
  inp.focus();
  autoResize(inp);
}

// ══════════════════════════════════════════════════════
//  CANNED RESPONSES
// ══════════════════════════════════════════════════════
function showCannedHelp() {
  document.getElementById('replyInput').value = '/';
  document.getElementById('replyInput').focus();
  showCanned('');
}

function showCanned(query) {
  var matches = CANNED.filter(function(c) {
    return c.shortcut.toLowerCase().includes(query.toLowerCase());
  });
  var dd = document.getElementById('cannedDropdown');
  if (!matches.length) { closeCanned(); return; }
  dd.innerHTML = matches.map(function(c) {
    return '<div class="canned-item" onclick="selectCanned(' + JSON.stringify(c.text) + ')">' +
      '<span class="shortcut">' + esc(c.shortcut) + '</span>' +
      '<span class="preview">' + esc(c.text.substring(0, 60)) + (c.text.length > 60 ? '…' : '') + '</span>' +
    '</div>';
  }).join('');
  dd.classList.add('open');
}

function closeCanned() {
  document.getElementById('cannedDropdown').classList.remove('open');
}

function selectCanned(text) {
  document.getElementById('replyInput').value = text;
  document.getElementById('replyInput').focus();
  autoResize(document.getElementById('replyInput'));
  closeCanned();
}

// ══════════════════════════════════════════════════════
//  AGENT TYPING
// ══════════════════════════════════════════════════════
function broadcastTyping() {
  if (!currentSession) return;
  fetch(BACKEND + '/chat-typing.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Agent-Key': AGENT_KEY },
    body: JSON.stringify({ session_id: currentSession.session_id, who: 'agent' })
  }).catch(function(){});
}

// ══════════════════════════════════════════════════════
//  INPUT HANDLER
// ══════════════════════════════════════════════════════
function handleInput(el) {
  autoResize(el);
  var val = el.value;
  if (!agentIsTyping) { agentIsTyping = true; broadcastTyping(); }
  clearTimeout(typingTimer);
  typingTimer = setTimeout(function() { agentIsTyping = false; }, 2000);
  if (val.startsWith('/')) showCanned(val.substring(1));
  else closeCanned();
}

function handleKey(e) {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendReply(); }
  if (e.key === 'Escape') { cancelEdit(); closeCanned(); closeEmoji(); }
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
    var items = document.querySelectorAll('.canned-item');
    if (!items.length) return;
    e.preventDefault();
    var focused = document.querySelector('.canned-item:focus');
    var idx = focused ? Array.from(items).indexOf(focused) : -1;
    if (e.key === 'ArrowDown') idx = (idx + 1) % items.length;
    else idx = (idx - 1 + items.length) % items.length;
    items[idx].focus();
  }
}

// ══════════════════════════════════════════════════════
//  CLOSE SESSION
// ══════════════════════════════════════════════════════
function closeSession() {
  if (!currentSession) return;
  if (!confirm('Close chat with ' + currentSession.name + '?\n\nUser will see a closing message.')) return;
  fetch(BACKEND + '/chat-close.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Agent-Key': AGENT_KEY },
    body: JSON.stringify({ session_id: currentSession.session_id })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (data.success) {
      currentSession.status = 'closed';
      document.getElementById('replyArea').style.display    = 'none';
      document.getElementById('closedBanner').style.display = 'block';
      loadMessages(); loadSessions(true);
      showToast('Chat closed.', 'success');
    }
  });
}

// ══════════════════════════════════════════════════════
//  FILTER & SEARCH
// ══════════════════════════════════════════════════════
function setFilter(status, btn) {
  currentFilter = status;
  document.querySelectorAll('.filter-tab').forEach(function(t){ t.classList.remove('active'); });
  btn.classList.add('active');
  applyFilters();
}

function filterSearch(q) { searchQuery = q; applyFilters(); }
function manualRefresh()  { loadSessions(false); }

// ══════════════════════════════════════════════════════
//  LIGHTBOX
// ══════════════════════════════════════════════════════
function openLightbox(src) {
  document.getElementById('lightboxImg').src = src;
  document.getElementById('lightbox').classList.add('open');
}
function closeLightbox() {
  document.getElementById('lightbox').classList.remove('open');
}

// ══════════════════════════════════════════════════════
//  MOBILE SIDEBAR
// ══════════════════════════════════════════════════════
function toggleSidebar() {
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sidebarOverlay');
  var isOpen  = sidebar.classList.toggle('open');
  overlay.classList.toggle('open', isOpen);
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('open');
}

// ══════════════════════════════════════════════════════
//  SWIPE GESTURES
// ══════════════════════════════════════════════════════
var chatPanel = document.getElementById('chatPanel');
chatPanel.addEventListener('touchstart', function(e) {
  touchStartX = e.touches[0].clientX;
  touchStartY = e.touches[0].clientY;
}, { passive: true });
chatPanel.addEventListener('touchend', function(e) {
  var dx = e.changedTouches[0].clientX - touchStartX;
  var dy = e.changedTouches[0].clientY - touchStartY;
  if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > 60) {
    if (dx > 0) toggleSidebar();
    else closeSidebar();
  }
}, { passive: true });

// ══════════════════════════════════════════════════════
//  LOGOUT
// ══════════════════════════════════════════════════════
function logout() {
  if (confirm('Logout karna chahte ho?')) window.location.href = 'logout.php';
}

// ══════════════════════════════════════════════════════
//  HELPERS
// ══════════════════════════════════════════════════════
function esc(str) {
  return String(str || '')
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function relativeTime(dateStr) {
  if (!dateStr) return '';
  var d = new Date(dateStr.includes('T') || dateStr.includes('Z') || dateStr.includes('+') 
    ? dateStr 
    : dateStr + ' UTC');
  var diff = Math.floor((Date.now() - d) / 1000);
  if (diff < 60)    return 'Just now';
  if (diff < 3600)  return Math.floor(diff / 60) + 'm ago';
  if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
  return d.toLocaleDateString('en-IN', { timeZone: 'Asia/Kolkata' });
}
function formatTime(dateStr) {
  if (!dateStr) return '';
  // ' UTC' append karo agar already Z ya +offset nahi hai
  var d = new Date(dateStr.includes('T') || dateStr.includes('Z') || dateStr.includes('+') 
    ? dateStr 
    : dateStr + ' UTC');
  return d.toLocaleTimeString('en-IN', { 
    hour: '2-digit', 
    minute: '2-digit',
    timeZone: 'Asia/Kolkata'
  });
}
function autoResize(el) {
  el.style.height = 'auto';
  el.style.height = Math.min(el.scrollHeight, 120) + 'px';
}
var toastTimer = null;
function showToast(msg, type) {
  var old = document.querySelector('.toast');
  if (old) old.remove();
  if (toastTimer) clearTimeout(toastTimer);
  var t = document.createElement('div');
  t.className = 'toast ' + (type || 'success');
  var icon = type === 'success' ? '<i class="fa-solid fa-circle-check" style="margin-right:8px;color:#25d366"></i>'
           : type === 'error'   ? '<i class="fa-solid fa-circle-exclamation" style="margin-right:8px;color:#ef4444"></i>'
           : '<i class="fa-solid fa-circle-info" style="margin-right:8px;color:#00e5ff"></i>';
  t.innerHTML = icon + esc(msg);
  document.body.appendChild(t);
  toastTimer = setTimeout(function(){ t.remove(); }, 3000);
}

// ══════════════════════════════════════════════════════
//  SERVICE WORKER (PWA)
// ══════════════════════════════════════════════════════
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function() {
    navigator.serviceWorker.register('sw.js').catch(function(){});
  });
}
// ══════════════════════════════════════════════════════
//  VOICE REMINDER SYSTEM
// ══════════════════════════════════════════════════════
var voiceEnabled       = true;
var voiceReminderTimer = null;
var voiceAlertedIds    = new Set(); // already alerted sessions track karo
var VOICE_INTERVAL     = 2 * 60 * 1000; // 2 minutes

function speakText(text) {
  if (!voiceEnabled) return;
  if (!window.speechSynthesis) return;
  window.speechSynthesis.cancel();
  var u = new SpeechSynthesisUtterance(text);
  u.lang   = 'en-IN';
  u.rate   = 0.9;
  u.pitch  = 1;
  u.volume = 1;
  window.speechSynthesis.speak(u);
}

function checkWaitingAndAlert() {
  var needsReply = [];

  allSessions.forEach(function(s) {
    // waiting wale — jinhe reply hi nahi mila
    if (s.status === 'waiting') {
      needsReply.push(s.name);
      return;
    }

    // active wale — jinke unread messages hain
    // aur jo current open session nahi hai
    if (s.status === 'active') {
      var unread    = parseInt(s.unread_count) || 0;
      var isCurrent = currentSession && currentSession.session_id === s.session_id;
      if (unread > 0 && !isCurrent) {
        needsReply.push(s.name);
      }
    }
  });

  if (!needsReply.length) return;

  var text = '';
  if (needsReply.length === 1) {
    text = needsReply[0] + ' is waiting for your reply. Please check the chat.';
  } else if (needsReply.length === 2) {
    text = needsReply[0] + ' and ' + needsReply[1] + ' are waiting for your reply.';
  } else {
    text = needsReply.length + ' clients are waiting for your reply — '
      + needsReply.slice(0, 2).join(', ')
      + ' and others. Please respond.';
  }

  speakText(text);
}

function startVoiceReminder() {
  if (voiceReminderTimer) clearInterval(voiceReminderTimer);
  voiceReminderTimer = setInterval(checkWaitingAndAlert, VOICE_INTERVAL);
}

function stopVoiceReminder() {
  if (voiceReminderTimer) clearInterval(voiceReminderTimer);
  voiceReminderTimer = null;
}

function toggleVoiceReminder() {
  voiceEnabled = !voiceEnabled;
  var btn = document.getElementById('voiceReminderBtn');
  if (voiceEnabled) {
    btn.style.color       = 'var(--purple)';
    btn.style.borderColor = 'rgba(167,139,250,0.35)';
    btn.title = 'Voice Reminder ON';
    startVoiceReminder();
    showToast('🔔 Voice reminder ON', 'success');
    speakText('Voice reminders enabled.');
  } else {
    btn.style.color       = '';
    btn.style.borderColor = '';
    btn.title = 'Voice Reminder OFF';
    stopVoiceReminder();
    showToast('Voice reminder OFF', 'info');
  }
}
// ══════════════════════════════════════════════════════
//  INIT
// ══════════════════════════════════════════════════════
initEmojis();
startVoiceReminder(); // voice reminder auto-start
initSoundBtn();       // FIX: set green color on sound button at startup
// NOTE: requestNotifPermission() REMOVED — now only triggers on button click
loadSessions();
sessionsTimer = setInterval(function(){ loadSessions(true); }, 5000);

// Sound unlock banner
setTimeout(function() {
  if (!userInteracted) {
    var banner = document.getElementById('soundUnlockBanner');
    if (banner) banner.style.display = 'flex';
  }
}, 1500);
document.addEventListener('click', function() { dismissUnlockBanner(); }, { once: true });

function dismissUnlockBanner() {
  var banner = document.getElementById('soundUnlockBanner');
  if (banner) {
    banner.style.opacity = '0';
    banner.style.transform = 'translateY(8px)';
    banner.style.transition = 'all 0.25s';
    setTimeout(function() { banner.style.display = 'none'; }, 250);
  }
}
</script>

</body></html>