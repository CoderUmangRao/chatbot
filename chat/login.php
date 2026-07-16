<?php
session_start();

// ── CREDENTIALS — yahan apna username/password change karo ──
define('AGENT_USERNAME', 'admin');
define('AGENT_PASSWORD', 'mdw2026');  // Change this!

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = trim($_POST['password'] ?? '');

    if ($user === AGENT_USERNAME && $pass === AGENT_PASSWORD) {
        $_SESSION['agent_logged_in'] = true;
        $_SESSION['agent_name']      = $user;
        header('Location: chat-dashboard.php');
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>MDW Chat — Agent Login</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
:root {
  --bg:        #04080f;
  --surface:   #080f1c;
  --border:    rgba(0,229,255,0.12);
  --green:     #25d366;
  --cyan:      #00e5ff;
  --red:       #ff4444;
  --text:      #e2ecff;
  --muted:     #4a6080;
  --mono:      'Space Mono', monospace;
  --sans:      'DM Sans', sans-serif;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family: var(--sans);
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  position: relative;
}

/* ── GRID BACKGROUND ── */
body::before {
  content: '';
  position: fixed;
  inset: 0;
  background-image:
    linear-gradient(rgba(0,229,255,0.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(0,229,255,0.03) 1px, transparent 1px);
  background-size: 48px 48px;
  pointer-events: none;
}

/* ── GLOW ORBS ── */
.orb {
  position: fixed;
  border-radius: 50%;
  filter: blur(80px);
  pointer-events: none;
  animation: float 8s ease-in-out infinite;
}
.orb-1 {
  width: 400px; height: 400px;
  background: rgba(37,211,102,0.08);
  top: -100px; left: -100px;
}
.orb-2 {
  width: 300px; height: 300px;
  background: rgba(0,229,255,0.06);
  bottom: -80px; right: -80px;
  animation-delay: -4s;
}
@keyframes float {
  0%,100% { transform: translate(0,0); }
  50%      { transform: translate(20px, 20px); }
}

/* ── CARD ── */
.card {
  position: relative;
  width: 420px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 48px 40px;
  box-shadow: 0 30px 80px rgba(0,0,0,0.5), 0 0 0 1px rgba(0,229,255,0.05);
  animation: card-in 0.5s cubic-bezier(0.34,1.56,0.64,1) both;
}
@keyframes card-in {
  from { opacity: 0; transform: translateY(30px) scale(0.97); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}

/* ── LOGO AREA ── */
.logo-wrap {
  display: flex;
  flex-direction: column;
  align-items: center;
  margin-bottom: 36px;
  gap: 12px;
}
.logo-icon {
  width: 58px; height: 58px;
  background: linear-gradient(135deg, #25d366, #00c45a);
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.5rem;
  color: #fff;
  box-shadow: 0 8px 24px rgba(37,211,102,0.35);
}
.logo-title {
  font-family: var(--mono);
  font-size: 1.1rem;
  font-weight: 700;
  color: var(--text);
  letter-spacing: 1px;
}
.logo-sub {
  font-size: 0.78rem;
  color: var(--muted);
  font-family: var(--mono);
  letter-spacing: 2px;
  text-transform: uppercase;
  margin-top: -6px;
}

/* ── FORM ── */
.field {
  margin-bottom: 18px;
}
.field label {
  display: block;
  font-size: 0.72rem;
  font-weight: 600;
  color: var(--muted);
  letter-spacing: 1.5px;
  text-transform: uppercase;
  margin-bottom: 8px;
  font-family: var(--mono);
}
.input-wrap {
  position: relative;
}
.input-wrap .icon-left {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--muted);
  font-size: 0.85rem;
  pointer-events: none;
}
.field input {
  width: 100%;
  background: #04080f;
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 12px 14px 12px 40px;
  color: var(--text);
  font-size: 0.9rem;
  font-family: var(--sans);
  outline: none;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.field input:focus {
  border-color: var(--cyan);
  box-shadow: 0 0 0 3px rgba(0,229,255,0.08);
}
.field input::placeholder { color: #2a3a50; }

/* ── PASSWORD FIELD — extra right padding for toggle button ── */
#passwordField {
  padding-right: 44px;
}

/* ── PASSWORD TOGGLE BUTTON ── */
.toggle-password-btn {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  cursor: pointer;
  color: var(--muted);
  font-size: 0.85rem;
  padding: 4px 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  transition: color 0.2s, background 0.2s;
  line-height: 1;
}
.toggle-password-btn:hover {
  color: var(--cyan);
  background: rgba(0,229,255,0.06);
}
.toggle-password-btn:focus {
  outline: none;
  color: var(--cyan);
}

/* ── ERROR ── */
.error-box {
  background: rgba(255,68,68,0.08);
  border: 1px solid rgba(255,68,68,0.25);
  border-radius: 10px;
  padding: 11px 14px;
  font-size: 0.82rem;
  color: #ff8080;
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  gap: 8px;
  animation: shake 0.3s ease;
}
@keyframes shake {
  0%,100% { transform: translateX(0); }
  25%      { transform: translateX(-6px); }
  75%      { transform: translateX(6px); }
}

/* ── BUTTON ── */
.btn-login {
  width: 100%;
  padding: 14px;
  background: linear-gradient(135deg, #25d366, #00c45a);
  color: #fff;
  font-size: 0.92rem;
  font-weight: 600;
  font-family: var(--sans);
  border: none;
  border-radius: 10px;
  cursor: pointer;
  margin-top: 8px;
  display: flex; align-items: center; justify-content: center; gap: 8px;
  box-shadow: 0 6px 20px rgba(37,211,102,0.3);
  transition: transform 0.2s, box-shadow 0.2s, opacity 0.2s;
  letter-spacing: 0.3px;
}
.btn-login:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 28px rgba(37,211,102,0.4);
}
.btn-login:active { transform: translateY(0); }

/* ── FOOTER NOTE ── */
.card-footer {
  margin-top: 28px;
  text-align: center;
  font-size: 0.7rem;
  color: var(--muted);
  font-family: var(--mono);
  letter-spacing: 0.5px;
}
.card-footer span {
  color: var(--green);
}

/* ── STATUS LINE ── */
.status-line {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  font-size: 0.7rem;
  color: var(--muted);
  font-family: var(--mono);
  margin-bottom: 28px;
}
.status-dot {
  width: 7px; height: 7px;
  border-radius: 50%;
  background: var(--green);
  animation: pulse 2s ease-in-out infinite;
}
@keyframes pulse {
  0%,100% { opacity: 1; box-shadow: 0 0 0 0 rgba(37,211,102,0.4); }
  50%      { opacity: 0.7; box-shadow: 0 0 0 5px rgba(37,211,102,0); }
}
</style>
</head>
<body>

<div class="orb orb-1"></div>
<div class="orb orb-2"></div>

<div class="card">

  <div class="logo-wrap">
    <div class="logo-icon"><i class="fa-solid fa-headset"></i></div>
    <div class="logo-title">MDW Digital</div>
    <div class="logo-sub">Agent Portal</div>
  </div>

  <div class="status-line">
    <span class="status-dot"></span>
    Live Chat System · Active
  </div>

  <?php if ($error): ?>
  <div class="error-box">
    <i class="fa-solid fa-circle-exclamation"></i>
    <?= htmlspecialchars($error) ?>
  </div>
  <?php endif; ?>

  <form method="POST" autocomplete="off">
    <div class="field">
      <label>Username</label>
      <div class="input-wrap">
        <i class="fa-solid fa-user icon-left"></i>
        <input type="text" name="username" placeholder="Enter username" required autofocus
          value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"/>
      </div>
    </div>

    <div class="field">
      <label>Password</label>
      <div class="input-wrap">
        <i class="fa-solid fa-lock icon-left"></i>
        <input type="password" name="password" id="passwordField" placeholder="Enter password" required/>
        <button type="button" class="toggle-password-btn" id="togglePasswordBtn" onclick="togglePassword()" title="Show/Hide Password">
          <i class="fa-solid fa-eye" id="eyeIcon"></i>
        </button>
      </div>
    </div>

    <button type="submit" class="btn-login">
      <i class="fa-solid fa-right-to-bracket"></i>
      Sign In to Dashboard
    </button>
  </form>

  <div class="card-footer">
    Secured · MDW Digital &copy; <?= date('Y') ?> · <span>vculp.com</span>
  </div>

</div>

<script>
function togglePassword() {
  var field = document.getElementById('passwordField');
  var icon  = document.getElementById('eyeIcon');
  var btn   = document.getElementById('togglePasswordBtn');

  if (field.type === 'password') {
    field.type = 'text';
    icon.className = 'fa-solid fa-eye-slash';
    btn.title = 'Hide Password';
  } else {
    field.type = 'password';
    icon.className = 'fa-solid fa-eye';
    btn.title = 'Show Password';
  }
}
</script>

</body>
</html>