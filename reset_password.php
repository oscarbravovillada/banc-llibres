<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/helpers/Database.php';
require_once __DIR__ . '/src/helpers/Auth.php';

Auth::start();

if (Auth::check()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$_darkMode = !empty($_SESSION['dark_mode']);
$token  = trim($_GET['token'] ?? '');
$error  = '';
$success = false;

// Validar token
$user = null;
if ($token) {
    $user = Database::fetchOne(
        "SELECT id, nom, cognoms, email, reset_token_exp
         FROM usuaris
         WHERE reset_token = ? AND actiu = 1",
        [$token]
    );

    if (!$user) {
        $error = 'L\'enllaç no és vàlid o ja ha estat utilitzat.';
    } elseif (new DateTime() > new DateTime($user['reset_token_exp'])) {
        // Netejar el token caducat
        Database::execute("UPDATE usuaris SET reset_token = NULL, reset_token_exp = NULL WHERE id = ?", [$user['id']]);
        $user  = null;
        $error = 'L\'enllaç ha caducat (validesa: 1 hora). Sol·licita un de nou.';
    }
} else {
    $error = 'Token no especificat.';
}

// Processar canvi de contrasenya
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $pass1 = $_POST['password']  ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (strlen($pass1) < 8) {
        $error = 'La contrasenya ha de tenir almenys 8 caràcters.';
    } elseif (!preg_match('/[A-Z]/', $pass1)) {
        $error = 'La contrasenya ha de contenir almenys una lletra majúscula.';
    } elseif (!preg_match('/[0-9]/', $pass1)) {
        $error = 'La contrasenya ha de contenir almenys un número.';
    } elseif ($pass1 !== $pass2) {
        $error = 'Les contrasenyes no coincideixen.';
    } else {
        Database::execute(
            "UPDATE usuaris SET password = ?, reset_token = NULL, reset_token_exp = NULL WHERE id = ?",
            [password_hash($pass1, PASSWORD_DEFAULT), $user['id']]
        );
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="ca" data-bs-theme="<?= $_darkMode ? 'dark' : 'light' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Nova contrasenya — <?= APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@300;400;500;600&family=IBM+Plex+Mono&display=swap" rel="stylesheet">
<style>
:root {
  --lc-bg-outer: #0f1a3a;
  --lc-bg-card:  #ffffff;
  --lc-text:     #1e2a3a;
  --lc-muted:    #64748b;
  --lc-border:   #dde3ee;
  --lc-btn-bg:   #1a4fa0;
  --lc-btn-hov:  #153e84;
  --lc-err-bg:   #fee2e2;
  --lc-err-c:    #991b1b;
  --lc-err-b:    #fca5a5;
  --lc-ok-bg:    #d1fae5;
  --lc-ok-c:     #065f46;
  --lc-ok-b:     #6ee7b7;
  --lc-hint:     #94a3b8;
  --lc-toggle-bg: rgba(255,255,255,.12);
  --lc-toggle-c:  rgba(255,255,255,.85);
  --lc-strength-0: #e5e7eb;
  --lc-strength-1: #ef4444;
  --lc-strength-2: #f59e0b;
  --lc-strength-3: #10b981;
  --lc-strength-4: #059669;
}
[data-bs-theme="dark"] {
  --lc-bg-outer: #080c16;
  --lc-bg-card:  #1c1f2e;
  --lc-text:     #dde1ec;
  --lc-muted:    #8892b0;
  --lc-border:   #2a2f45;
  --lc-btn-bg:   #1a4fa0;
  --lc-btn-hov:  #2563eb;
  --lc-err-bg:   #2a1215;
  --lc-err-c:    #fca5a5;
  --lc-err-b:    #c62828;
  --lc-ok-bg:    #052e16;
  --lc-ok-c:     #6ee7b7;
  --lc-ok-b:     #065f46;
  --lc-hint:     #555e7a;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
  min-height: 100vh;
  background: var(--lc-bg-outer);
  display: flex; align-items: center; justify-content: center;
  font-family: 'IBM Plex Sans', sans-serif;
}
.login-card {
  background: var(--lc-bg-card);
  border-radius: 14px;
  padding: 44px 40px 36px;
  width: 420px;
  box-shadow: 0 20px 60px rgba(0,0,0,.35);
}
.login-logo          { text-align: center; margin-bottom: 28px; }
.login-logo img      { max-width: 140px; margin-bottom: 12px; }
.login-logo h1       { font-size: 1.2rem; font-weight: 600; color: var(--lc-text); }
.login-logo p        { font-size: .8rem; color: var(--lc-muted); font-family: 'IBM Plex Mono', monospace; }
.form-group          { margin-bottom: 16px; }
.form-group label    { display: block; font-size: .82rem; font-weight: 500; color: var(--lc-text); margin-bottom: 5px; }
.input-wrap          { position: relative; }
.form-group input    {
  width: 100%; padding: 10px 40px 10px 12px;
  border: 1.5px solid var(--lc-border);
  border-radius: 7px;
  font-size: .9rem; font-family: inherit; outline: none;
  background: var(--lc-bg-card); color: var(--lc-text);
  transition: border-color .15s;
}
.form-group input:focus { border-color: var(--lc-btn-bg); }
.toggle-pass {
  position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
  background: none; border: none; cursor: pointer;
  color: var(--lc-muted); font-size: 1rem; padding: 2px;
}
.btn-login {
  width: 100%; padding: 11px;
  background: var(--lc-btn-bg); color: #fff; border: none;
  border-radius: 7px; font-size: .9rem; font-weight: 600;
  cursor: pointer; transition: background .15s; font-family: inherit;
}
.btn-login:hover { background: var(--lc-btn-hov); }
.error-msg {
  background: var(--lc-err-bg); color: var(--lc-err-c);
  border: 1px solid var(--lc-err-b);
  border-radius: 7px; padding: 10px 12px; font-size: .83rem; margin-bottom: 16px;
}
.ok-msg {
  background: var(--lc-ok-bg); color: var(--lc-ok-c);
  border: 1px solid var(--lc-ok-b);
  border-radius: 7px; padding: 14px 16px; font-size: .88rem; margin-bottom: 16px;
}
.back-link { text-align: center; margin-top: 14px; }
.back-link a { color: var(--lc-btn-bg); text-decoration: none; font-size: .85rem; }
.back-link a:hover { text-decoration: underline; }
.strength-bar { height: 4px; border-radius: 2px; margin-top: 6px; transition: background .2s, width .2s; }
.strength-text { font-size: .75rem; margin-top: 3px; }
.req-list { font-size: .78rem; color: var(--lc-muted); margin-top: 6px; list-style: none; }
.req-list li::before { content: '○ '; }
.req-list li.ok { color: #059669; }
.req-list li.ok::before { content: '✓ '; }
.login-theme-btn {
  position: fixed; top: 16px; right: 16px;
  display: flex; align-items: center; gap: .45rem;
  padding: .45rem .9rem;
  background: var(--lc-toggle-bg);
  border: 1px solid rgba(255,255,255,.2);
  border-radius: 20px;
  color: var(--lc-toggle-c);
  font-size: .82rem; font-weight: 500;
  cursor: pointer; font-family: inherit;
  backdrop-filter: blur(6px);
  z-index: 999;
}
</style>
</head>
<body>

<button class="login-theme-btn" onclick="toggleDark()">
  <span id="loginToggleTxt"><?= $_darkMode ? '☀ Mode clar' : '🌙 Mode fosc' ?></span>
</button>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<div class="login-card">

  <div class="login-logo">
    <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Logo centre">
    <h1>Nova contrasenya</h1>
    <p><?= APP_NAME ?></p>
  </div>

  <?php if ($error): ?>
    <div class="error-msg">⚠ <?= htmlspecialchars($error) ?></div>
    <div class="back-link">
      <?php if (str_contains($error, 'caducat')): ?>
        <a href="<?= BASE_URL ?>/forgot_password.php">→ Sol·licitar un nou enllaç</a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/login.php">← Tornar al login</a>
      <?php endif; ?>
    </div>

  <?php elseif ($success): ?>
    <div class="ok-msg">
      <strong>✓ Contrasenya restablerta correctament</strong><br>
      Ja pots iniciar sessió amb la nova contrasenya.
    </div>
    <a href="<?= BASE_URL ?>/login.php" class="btn-login" style="display:block;text-align:center;text-decoration:none;padding:11px;">
      <i class="bi bi-box-arrow-in-right"></i> Anar al login
    </a>

  <?php elseif ($user): ?>
    <p style="font-size:.88rem; color:var(--lc-muted); margin-bottom:20px;">
      Hola, <strong><?= htmlspecialchars($user['nom']) ?></strong>. Introdueix la teva nova contrasenya.
    </p>

    <?php if ($error): ?>
      <div class="error-msg">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

      <div class="form-group">
        <label for="password">Nova contrasenya</label>
        <div class="input-wrap">
          <input type="password" id="password" name="password"
                 placeholder="Mínim 8 caràcters" autocomplete="new-password"
                 oninput="checkStrength(this.value)" required>
          <button type="button" class="toggle-pass" onclick="togglePass('password', this)">
            <i class="bi bi-eye"></i>
          </button>
        </div>
        <div class="strength-bar" id="strengthBar" style="background:var(--lc-strength-0);width:100%"></div>
        <div class="strength-text" id="strengthText" style="color:var(--lc-muted)"></div>
        <ul class="req-list" id="reqList">
          <li id="req-len">Almenys 8 caràcters</li>
          <li id="req-upper">Almenys una majúscula</li>
          <li id="req-num">Almenys un número</li>
        </ul>
      </div>

      <div class="form-group">
        <label for="password2">Confirmar contrasenya</label>
        <div class="input-wrap">
          <input type="password" id="password2" name="password2"
                 placeholder="Repeteix la contrasenya" autocomplete="new-password"
                 oninput="checkMatch()" required>
          <button type="button" class="toggle-pass" onclick="togglePass('password2', this)">
            <i class="bi bi-eye"></i>
          </button>
        </div>
        <div id="matchMsg" style="font-size:.78rem;margin-top:4px"></div>
      </div>

      <button type="submit" class="btn-login" id="btnSubmit">
        <i class="bi bi-shield-lock"></i> Restablir contrasenya
      </button>
    </form>

    <div class="back-link">
      <a href="<?= BASE_URL ?>/login.php">← Tornar al login</a>
    </div>
  <?php endif; ?>

</div>

<script>
function togglePass(id, btn) {
  const input = document.getElementById(id);
  const icon  = btn.querySelector('i');
  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'bi bi-eye-slash';
  } else {
    input.type = 'password';
    icon.className = 'bi bi-eye';
  }
}

function checkStrength(val) {
  const bar = document.getElementById('strengthBar');
  const txt = document.getElementById('strengthText');
  const r1  = document.getElementById('req-len');
  const r2  = document.getElementById('req-upper');
  const r3  = document.getElementById('req-num');

  const ok1 = val.length >= 8;
  const ok2 = /[A-Z]/.test(val);
  const ok3 = /[0-9]/.test(val);

  r1.className = ok1 ? 'ok' : '';
  r2.className = ok2 ? 'ok' : '';
  r3.className = ok3 ? 'ok' : '';

  const score = ok1 + ok2 + ok3 + (val.length >= 12 ? 1 : 0);
  const colors = ['#e5e7eb','#ef4444','#f59e0b','#10b981','#059669'];
  const labels = ['','Feble','Acceptable','Bona','Excel·lent'];
  bar.style.background = colors[score];
  txt.textContent = score > 0 ? labels[score] : '';
  txt.style.color = colors[score];

  checkMatch();
}

function checkMatch() {
  const p1  = document.getElementById('password').value;
  const p2  = document.getElementById('password2').value;
  const msg = document.getElementById('matchMsg');
  if (!p2) { msg.textContent = ''; return; }
  if (p1 === p2) {
    msg.textContent = '✓ Les contrasenyes coincideixen';
    msg.style.color = '#059669';
  } else {
    msg.textContent = '✗ Les contrasenyes no coincideixen';
    msg.style.color = '#ef4444';
  }
}

window.toggleDark = function () {
  const html = document.documentElement;
  const isDark = html.getAttribute('data-bs-theme') === 'dark';
  html.setAttribute('data-bs-theme', isDark ? 'light' : 'dark');
  document.getElementById('loginToggleTxt').textContent = isDark ? '🌙 Mode fosc' : '☀ Mode clar';
  fetch('<?= BASE_URL ?>/toggle_theme.php').catch(() => {});
};
</script>

</body>
</html>
