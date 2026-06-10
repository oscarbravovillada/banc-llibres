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
$info  = '';
$error = '';
$sent  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Introdueix un correu electrònic vàlid.';
    } else {
        $user = Database::fetchOne(
            "SELECT id, nom, cognoms, email FROM usuaris WHERE LOWER(TRIM(email)) = ? AND actiu = 1",
            [$email]
        );

        if ($user) {
            // Generar token segur
            $token   = bin2hex(random_bytes(32));
            $expiry  = date('Y-m-d H:i:s', strtotime('+1 hour'));

            Database::execute(
                "UPDATE usuaris SET reset_token = ?, reset_token_exp = ? WHERE id = ?",
                [$token, $expiry, $user['id']]
            );

            $resetUrl = BASE_URL . '/reset_password.php?token=' . $token;
            $nomComplet = $user['nom'] . ' ' . $user['cognoms'];

            // Intentar enviar el correu
            $emailEnviat = false;
            try {
                // Comprovem si existeix el directori vendor/autoload
                $autoload = __DIR__ . '/vendor/autoload.php';
                if (file_exists($autoload)) {
                    require_once $autoload;
                    require_once __DIR__ . '/src/helpers/MailHelper.php';
                    $emailEnviat = MailHelper::enviarResetPassword($user['email'], $nomComplet, $resetUrl);
                }
            } catch (\Throwable $e) {
                // Si el correu falla, continuem igualment (la URL es mostra en dev)
                error_log('Reset password mail error: ' . $e->getMessage());
            }
        }

        // Sempre mostrem el mateix missatge per seguretat (no revelar si existeix l'email)
        $sent = true;
    }
}
?>
<!DOCTYPE html>
<html lang="ca" data-bs-theme="<?= $_darkMode ? 'dark' : 'light' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Recuperar contrasenya — <?= APP_NAME ?></title>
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
  --lc-toggle-bg: rgba(255,255,255,.10);
  --lc-toggle-c:  rgba(255,255,255,.70);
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
  width: 400px;
  box-shadow: 0 20px 60px rgba(0,0,0,.35);
}
.login-logo          { text-align: center; margin-bottom: 28px; }
.login-logo img      { max-width: 140px; margin-bottom: 12px; }
.login-logo h1       { font-size: 1.2rem; font-weight: 600; color: var(--lc-text); }
.login-logo p        { font-size: .8rem; color: var(--lc-muted); font-family: 'IBM Plex Mono', monospace; }
.form-group          { margin-bottom: 16px; }
.form-group label    { display: block; font-size: .82rem; font-weight: 500; color: var(--lc-text); margin-bottom: 5px; }
.form-group input    {
  width: 100%; padding: 10px 12px;
  border: 1.5px solid var(--lc-border);
  border-radius: 7px;
  font-size: .9rem; font-family: inherit; outline: none;
  background: var(--lc-bg-card); color: var(--lc-text);
  transition: border-color .15s;
}
.form-group input:focus { border-color: var(--lc-btn-bg); }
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
  line-height: 1.5;
}
.hint { text-align: center; font-size: .78rem; color: var(--lc-hint); margin-top: 18px; }
.back-link { text-align: center; margin-top: 14px; }
.back-link a { color: var(--lc-btn-bg); text-decoration: none; font-size: .85rem; }
.back-link a:hover { text-decoration: underline; }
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
.dev-box {
  margin-top: 14px;
  background: #fffbeb;
  border: 1px dashed #f59e0b;
  border-radius: 7px;
  padding: 10px 14px;
  font-size: .78rem;
  color: #92400e;
  word-break: break-all;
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
    <h1>Recuperar contrasenya</h1>
    <p><?= APP_NAME ?></p>
  </div>

  <?php if ($error): ?>
    <div class="error-msg">⚠ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <?php if ($sent): ?>
    <div class="ok-msg">
      <strong>✓ Sol·licitud enviada</strong><br>
      Si existeix un compte amb aquest correu, rebràs un missatge amb les instruccions per restablir la contrasenya.<br>
      <small style="opacity:.75">L'enllaç caduca en 1 hora.</small>
    </div>

    <?php
    // En mode DEBUG mostrem l'URL directament per si el correu no funciona
    if (defined('DEBUG') && DEBUG && isset($token)):
        $resetUrlDebug = BASE_URL . '/reset_password.php?token=' . $token;
    ?>
    <div class="dev-box">
      <strong>🛠 Mode DEV — Còpia l'URL per restablir:</strong><br>
      <a href="<?= htmlspecialchars($resetUrlDebug) ?>" style="color:#92400e"><?= htmlspecialchars($resetUrlDebug) ?></a>
    </div>
    <?php endif; ?>

    <div class="back-link">
      <a href="<?= BASE_URL ?>/login.php">← Tornar al login</a>
    </div>

  <?php else: ?>

    <p style="font-size:.88rem; color:var(--lc-muted); margin-bottom:20px;">
      Introdueix el teu correu electrònic i t'enviarem un enllaç per restablir la contrasenya.
    </p>

    <form method="post" novalidate>
      <div class="form-group">
        <label for="email">Correu electrònic</label>
        <input type="email" id="email" name="email"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               placeholder="professor@institut.es" autocomplete="email" required autofocus>
      </div>
      <button type="submit" class="btn-login">
        <i class="bi bi-envelope-arrow-up"></i> Enviar instruccions
      </button>
    </form>

    <div class="back-link">
      <a href="<?= BASE_URL ?>/login.php">← Tornar al login</a>
    </div>

  <?php endif; ?>
</div>

<script>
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
