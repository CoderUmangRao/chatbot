<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Live Chat Inbox — CRM</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family: 'Segoe UI', sans-serif;
  background: #0a0f1a;
  color: #e2e8f0;
  height: 100vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

/* ── TOP BAR ── */
.topbar {
  background: #0f1829;
  border-bottom: 1px solid rgba(255,255,255,0.08);
  padding: 12px 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-shrink: 0;
}
.topbar__title {
  font-size: 1rem;
  font-weight: 700;
  color: #fff;
  display: flex;
  align-items: center;
  gap: 10px;
}
.topbar__title i { color: #25d366; }
.topbar__live {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.75rem;
  color: #64748b;
}
.live-dot {
  width: 8px; height: 8px;
  background: #25d366;
  border-radius: 50%;
  animation: blink 2s ease-in-out infinite;
}
@keyframes blink { 0%,100%{opacity:1} 50%{opacity:0.3} }

/* ── MAIN LAYOUT ── */
.main {
  display: flex;
  flex: 1;
  overflow: hidden;
}

/* ── SIDEBAR ── */
.sidebar {
  width: 300px;
  flex-shrink: 0;
  background: #0c1525;
  border-right: 1px solid rgba(255,255,255,0.06);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
.sidebar__head {
  padding: 14px 16px;
  border-bottom: 1px solid rgba(255,255,255,0.06);
  flex-shrink: 0;
}
.sidebar__head h3 {
  font-size: 0.85rem;
  font-weight: 600;
  color: #94a3b8;
  text-transform: uppercase;
  letter-spacing: 0.8px;
  margin-bottom: 10px;
}
.filter-tabs {
  display: flex;
  gap: 6px;
}
.filter-tab {
  padding: 5px 12px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid rgba(255,255,255,0.1);
  background: transparent;
  color: #64748b;
  transition: all 0.2s;
}
.filter-tab.active {
  background: #25d366;
  border-color: #25d366;
  color: #fff;
}
.sessions-list {
  flex: 1;
  overflow-y: auto;
  padding: 8px;
}
.sessions-list::-webkit-scrollbar { width: 4px; }
.sessions-list::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 2px; }

.session-item {
  padding: 12px;
  border-radius: 10px;
  cursor: pointer;
  transition: background 0.2s;
  margin-bottom: 4px;
  border: 1px solid transparent;
}
.session-item:hover { background: rgba(255,255,255,0.04); }
.session-item.active {
  background: rgba(37,211,102,0.08);
  border-color: rgba(37,211,102,0.2);
}
.session-item__top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 4px;
}
.session-item__name {
  font-size: 0.85rem;
  font-weight: 700;
  color: #e2e8f0;
}
.session-item__time {
  font-size: 0.68rem;
  color: #475569;
}
.session-item__phone {
  font-size: 0.72rem;
  color: #64748b;
  margin-bottom: 4px;
}
.session-item__preview {
  font-size: 0.75rem;
  color: #475569;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.session-item__badges {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 6px;
}
.badge-status {
  padding: 2px 8px;
  border-radius: 10px;
  font-size: 0.65rem;
  font-weight: 700;
  text-transform: uppercase;
}
.badge-status.waiting  { background: rgba(251,191,36,0.15); color: #fbbf24; }
.badge-status.active   { background: rgba(37,211,102,0.15); color: #25d366; }
.badge-status.closed   { background: rgba(100,116,139,0.15); color: #64748b; }
.badge-unread {
  background: #ef4444;
  color: #fff;
  border-radius: 10px;
  padding: 2px 7px;
  font-size: 0.65rem;
  font-weight: 800;
}

.empty-state {
  text-align: center;
  padding: 40px 20px;
  color: #475569;
}
.empty-state i { font-size: 2rem; margin-bottom: 10px; display: block; }
.empty-state p { font-size: 0.82rem; }

/* ── CHAT PANEL ── */
.chat-panel {
  flex: 1;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  background: #070d18;
}

.chat-panel__empty {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: #334155;
  gap: 12px;
}
.chat-panel__empty i { font-size: 3rem; }
.chat-panel__empty p { font-size: 0.9rem; }

/* Chat header */
.chat-panel__header {
  padding: 14px 20px;
  background: #0c1525;
  border-bottom: 1px solid rgba(255,255,255,0.06);
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-shrink: 0;
}
.chat-panel__user { display: flex; flex-direction: column; gap: 2px; }
.chat-panel__user-name { font-size: 0.95rem; font-weight: 700; color: #fff; }
.chat-panel__user-meta { font-size: 0.75rem; color: #64748b; }
.chat-panel__actions { display: flex; gap: 8px; }
.action-btn {
  padding: 7px 14px;
  border-radius: 8px;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid rgba(255,255,255,0.1);
  background: transparent;
  color: #94a3b8;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  gap: 6px;
}
.action-btn:hover { background: rgba(255,255,255,0.06); }
.action-btn.close-btn { border-color: rgba(239,68,68,0.3); color: #ef4444; }
.action-btn.close-btn:hover { background: rgba(239,68,68,0.1); }

/* Messages */
.chat-panel__messages {
  flex: 1;
  overflow-y: auto;
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.chat-panel__messages::-webkit-scrollbar { width: 4px; }
.chat-panel__messages::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 2px; }

.msg { display: flex; flex-direction: column; }
.msg--user  { align-items: flex-start; }
.msg--agent { align-items: flex-end; }

.msg__bubble {
  max-width: 70%;
  padding: 10px 14px;
  border-radius: 14px;
  font-size: 0.85rem;
  line-height: 1.6;
  word-break: break-word;
}
.msg--user  .msg__bubble {
  background: #0f1e35;
  border: 1px solid rgba(0,229,255,0.12);
  color: #e2e8f0;
  border-bottom-left-radius: 4px;
}
.msg--agent .msg__bubble {
  background: #1a4731;
  border: 1px solid rgba(37,211,102,0.2);
  color: #e2e8f0;
  border-bottom-right-radius: 4px;
}
.msg__meta {
  font-size: 0.67rem;
  color: #475569;
  margin-top: 4px;
  padding: 0 4px;
}

/* Reply area */
.chat-panel__reply {
  padding: 14px 20px;
  background: #0c1525;
  border-top: 1px solid rgba(255,255,255,0.06);
  flex-shrink: 0;
}
.reply-wrap {
  display: flex;
  gap: 10px;
  align-items: flex-end;
}
.reply-input {
  flex: 1;
  background: #0f1e35;
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 10px;
  padding: 10px 14px;
  color: #e2e8f0;
  font-size: 0.85rem;
  font-family: inherit;
  outline: none;
  resize: none;
  max-height: 120px;
  transition: border-color 0.2s;
  line-height: 1.5;
}
.reply-input:focus { border-color: #25d366; }
.reply-send {
  width: 42px; height: 42px;
  background: #25d366;
  border: none;
  border-radius: 10px;
  color: #fff;
  font-size: 1rem;
  cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
  transition: opacity 0.2s;
}
.reply-send:hover { opacity: 0.85; }
.reply-send:disabled { opacity: 0.4; cursor: not-allowed; }
.reply-hint {
  font-size: 0.7rem;
  color: #334155;
  margin-top: 8px;
  text-align: right;
}

/* Closed banner */
.closed-banner {
  padding: 10px 20px;
  background: rgba(100,116,139,0.1);
  border-top: 1px solid rgba(100,116,139,0.2);
  text-align: center;
  font-size: 0.8rem;
  color: #64748b;
}
</style>
</head>
<body>

<?php
// ── CONFIG ──────────────────────────────────────────────
define('AGENT_SECRET', 'mdw_agent_2026_secret');
define('BACKEND_BASE', 'http://localhost'); // same server pe hai

// Yahan apna actual backend URL daalo agar alag server pe hai
// define('BACKEND_BASE', 'https://slategrey-dunlin-783801.hostingersite.com');
?>

<!-- TOP BAR -->
<div class="topbar">
  <div class="topbar__title">
    <i class="fa-solid fa-comments"></i>
    Live Chat Inbox
  </div>
  <div class="topbar__live">
    <span class="live-dot"></span>
    Live · Auto-refresh every 5s
  </div>
</div>

<!-- MAIN -->
<div class="main">

  <!-- SIDEBAR -->
  <div class="sidebar">
    <div class="sidebar__head">
      <h3>Conversations</h3>
      <div class="filter-tabs">
        <button class="filter-tab active" onclick="setFilter('all', this)">All</button>
        <button class="filter-tab" onclick="setFilter('waiting', this)">Waiting</button>
        <button class="filter-tab" onclick="setFilter('active', this)">Active</button>
        <button class="filter-tab" onclick="setFilter('closed', this)">Closed</button>
      </div>
    </div>
    <div class="sessions-list" id="sessionsList">
      <div class="empty-state">
        <i class="fa-solid fa-spinner fa-spin"></i>
        <p>Loading chats...</p>
      </div>
    </div>
  </div>

  <!-- CHAT PANEL -->
  <div class="chat-panel" id="chatPanel">
    <div class="chat-panel__empty" id="panelEmpty">
      <i class="fa-regular fa-comments"></i>
      <p>Select a conversation to start replying</p>
    </div>

    <!-- Header (hidden by default) -->
    <div class="chat-panel__header" id="panelHeader" style="display:none;">
      <div class="chat-panel__user">
        <div class="chat-panel__user-name" id="panelUserName">—</div>
        <div class="chat-panel__user-meta" id="panelUserMeta">—</div>
      </div>
      <div class="chat-panel__actions">
        <button class="action-btn" onclick="refreshMessages()">
          <i class="fa-solid fa-rotate-right"></i> Refresh
        </button>
        <button class="action-btn close-btn" onclick="closeSession()">
          <i class="fa-solid fa-circle-xmark"></i> Close Chat
        </button>
      </div>
    </div>

    <!-- Messages -->
    <div class="chat-panel__messages" id="panelMessages" style="display:none;"></div>

    <!-- Reply area -->
    <div class="chat-panel__reply" id="panelReply" style="display:none;">
      <div class="reply-wrap">
        <textarea class="reply-input" id="replyInput"
          placeholder="Type your reply..."
          rows="2"
          onkeydown="handleReplyKey(event)"
          oninput="autoResize(this)"></textarea>
        <button class="reply-send" id="replySendBtn" onclick="sendReply()">
          <i class="fa-solid fa-paper-plane"></i>
        </button>
      </div>
      <div class="reply-hint">Enter to send · Shift+Enter for new line</div>
    </div>

    <!-- Closed banner -->
    <div class="closed-banner" id="closedBanner" style="display:none;">
      <i class="fa-solid fa-lock" style="margin-right:6px;"></i>
      This conversation is closed.
    </div>
  </div>

</div>

<script>
// ── CONFIG ─────────────────────────────────────────────
var BACKEND     = 'https://slategrey-dunlin-783801.hostingersite.com/chat';
var AGENT_KEY   = 'mdw_agent_2026_secret';

// ── STATE ───────────────────────────────────────────────
var currentSession = null;
var currentStatus  = '';
var lastMsgId      = 0;
var filterStatus   = 'all';
var sessionsTimer  = null;
var messagesTimer  = null;

// ── SESSIONS LIST ───────────────────────────────────────
function loadSessions() {
  var url = BACKEND + '/chat-sessions.php?status=' + filterStatus;
  fetch(url, { headers: { 'X-Agent-Key': AGENT_KEY } })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (!data.success) return;
      renderSessions(data.sessions);
    })
    .catch(function() {});
}

function renderSessions(sessions) {
  var list = document.getElementById('sessionsList');

  if (!sessions || sessions.length === 0) {
    list.innerHTML = '<div class="empty-state"><i class="fa-regular fa-comment-slash"></i><p>No conversations yet</p></div>';
    return;
  }

  var html = '';
  sessions.forEach(function(s) {
    var isActive = currentSession && currentSession.session_id === s.session_id;
    var timeStr  = formatTime(s.updated_at);
    var preview  = s.last_message ? escapeHtml(s.last_message).substring(0, 50) : 'No messages yet';
    var unread   = parseInt(s.unread_count) || 0;

    html += '<div class="session-item' + (isActive ? ' active' : '') + '" onclick="openSession(' + JSON.stringify(s).replace(/"/g, '&quot;') + ')">';
    html += '<div class="session-item__top">';
    html += '<span class="session-item__name">' + escapeHtml(s.name) + '</span>';
    html += '<span class="session-item__time">' + timeStr + '</span>';
    html += '</div>';
    html += '<div class="session-item__phone"><i class="fa-solid fa-phone" style="font-size:10px;margin-right:4px;"></i>' + escapeHtml(s.phone) + '</div>';
    html += '<div class="session-item__preview">' + preview + '</div>';
    html += '<div class="session-item__badges">';
    html += '<span class="badge-status ' + s.status + '">' + s.status + '</span>';
    if (unread > 0) html += '<span class="badge-unread">' + unread + ' new</span>';
    html += '</div>';
    html += '</div>';
  });

  list.innerHTML = html;
}

// ── OPEN SESSION ────────────────────────────────────────
function openSession(session) {
  currentSession = session;
  currentStatus  = session.status;
  lastMsgId      = 0;

  document.getElementById('panelEmpty').style.display   = 'none';
  document.getElementById('panelHeader').style.display  = 'flex';
  document.getElementById('panelMessages').style.display = 'flex';

  document.getElementById('panelUserName').textContent  = session.name;
  document.getElementById('panelUserMeta').textContent  = session.phone + ' · Started from: ' + (session.page_url || 'Direct');

  // Reply area
  if (session.status === 'closed') {
    document.getElementById('panelReply').style.display   = 'none';
    document.getElementById('closedBanner').style.display = 'block';
  } else {
    document.getElementById('panelReply').style.display   = 'block';
    document.getElementById('closedBanner').style.display = 'none';
  }

  document.getElementById('panelMessages').innerHTML = '';
  loadMessages();

  // Stop old messages timer, start new
  if (messagesTimer) clearInterval(messagesTimer);
  messagesTimer = setInterval(loadMessages, 3000);

  loadSessions(); // Sidebar refresh
}

// ── LOAD MESSAGES ───────────────────────────────────────
function loadMessages() {
  if (!currentSession) return;

  fetch(BACKEND + '/chat-fetch.php?session_id=' + currentSession.session_id + '&after_id=' + lastMsgId, {
    headers: { 'X-Agent-Key': AGENT_KEY }
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (!data.success) return;
    if (data.messages && data.messages.length > 0) {
      data.messages.forEach(function(msg) {
        appendMessage(msg);
      });
      lastMsgId = data.last_id;
    }
  })
  .catch(function() {});
}

function appendMessage(msg) {
  var panel = document.getElementById('panelMessages');
  var div   = document.createElement('div');
  div.className = 'msg msg--' + (msg.sender === 'agent' ? 'agent' : 'user');

  var timeStr = formatTime(msg.created_at);
  var label   = msg.sender === 'agent' ? 'You (Agent)' : currentSession.name;

  div.innerHTML =
    '<div class="msg__bubble">' + escapeHtml(msg.message) + '</div>' +
    '<div class="msg__meta">' + label + ' · ' + timeStr + '</div>';

  panel.appendChild(div);
  panel.scrollTop = panel.scrollHeight;
}

// ── SEND REPLY ──────────────────────────────────────────
function sendReply() {
  var input = document.getElementById('replyInput');
  var text  = input.value.trim();
  if (!text || !currentSession) return;

  var btn = document.getElementById('replySendBtn');
  btn.disabled = true;

  fetch(BACKEND + '/chat-reply.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-Agent-Key':  AGENT_KEY
    },
    body: JSON.stringify({
      session_id: currentSession.session_id,
      message:    text
    })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    btn.disabled = false;
    if (data.success) {
      input.value = '';
      input.style.height = 'auto';
      loadMessages();
    } else {
      alert('Failed to send: ' + data.message);
    }
  })
  .catch(function() {
    btn.disabled = false;
    alert('Connection error. Try again.');
  });
}

// ── CLOSE SESSION ───────────────────────────────────────
function closeSession() {
  if (!currentSession) return;
  if (!confirm('Close this chat with ' + currentSession.name + '?')) return;

  fetch(BACKEND + '/chat-close.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-Agent-Key':  AGENT_KEY
    },
    body: JSON.stringify({ session_id: currentSession.session_id })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (data.success) {
      currentSession.status = 'closed';
      currentStatus = 'closed';
      document.getElementById('panelReply').style.display   = 'none';
      document.getElementById('closedBanner').style.display = 'block';
      loadMessages();
      loadSessions();
    }
  })
  .catch(function() {});
}

// ── FILTER ──────────────────────────────────────────────
function setFilter(status, btn) {
  filterStatus = status;
  document.querySelectorAll('.filter-tab').forEach(function(t) { t.classList.remove('active'); });
  btn.classList.add('active');
  loadSessions();
}

function refreshMessages() { loadMessages(); }

// ── HELPERS ─────────────────────────────────────────────
function formatTime(dateStr) {
  if (!dateStr) return '';
  var d = new Date(dateStr);
  var now = new Date();
  var diff = Math.floor((now - d) / 1000);
  if (diff < 60)   return 'Just now';
  if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
  if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
  return d.toLocaleDateString();
}

function escapeHtml(str) {
  return String(str || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function handleReplyKey(e) {
  if (e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault();
    sendReply();
  }
}

function autoResize(el) {
  el.style.height = 'auto';
  el.style.height = Math.min(el.scrollHeight, 120) + 'px';
}

// ── START ────────────────────────────────────────────────
loadSessions();
sessionsTimer = setInterval(loadSessions, 5000); // Har 5 sec mein sidebar refresh
</script>
</body>
</html>
