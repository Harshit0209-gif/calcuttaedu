<?php
/* Shared helpers for the teacher portal. Not a page: it is blocked from direct access. */
ini_set('display_errors', '0');
$GLOBALS['CES_CFG'] = require __DIR__ . '/config.php';

function cfg($k, $d = null) { $c = $GLOBALS['CES_CFG']; return array_key_exists($k, $c) ? $c[$k] : $d; }
date_default_timezone_set(cfg('timezone', 'Asia/Kolkata'));
function ulen($s) { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : (int)preg_match_all('/./us', (string)$s); }
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/* A valid hash used only to keep response time the same when a login ID does not exist. */
const CES_DUMMY_HASH = '$2y$10$hBeQE6tOvkce7vOUjKlmduZKysy18d.LTUDTNcFO3Jq1bjLMR90iK';

function is_https() {
  return (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
}
function security_headers() {
  header('X-Content-Type-Options: nosniff');
  header('X-Frame-Options: DENY');
  header('Referrer-Policy: same-origin');
  header('X-Robots-Tag: noindex, nofollow');
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  header('Pragma: no-cache');
}
function portal_base() { return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/'; }
function client_ip() { return isset($_SERVER['REMOTE_ADDR']) ? substr($_SERVER['REMOTE_ADDR'], 0, 64) : ''; }

function json_out($data, $code = 200) {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}

/* ---------- sessions ---------- */
function start_session() {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  session_name(cfg('session_name', 'CESSESS'));
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
  $sdir = dirname(cfg('db_path')) . '/sessions';
  if (!is_dir($sdir)) @mkdir($sdir, 0700, true);
  if (is_writable($sdir)) session_save_path($sdir);
  ini_set('session.gc_maxlifetime', (string)cfg('max_lifetime', 43200));
  ini_set('session.gc_probability', '1');
  session_start();
}
function destroy_session() {
  start_session();
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
  }
  session_destroy();
}
function csrf_token() {
  start_session();
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}
function csrf_ok($t) {
  start_session();
  return !empty($_SESSION['csrf']) && is_string($t) && $t !== '' && hash_equals($_SESSION['csrf'], $t);
}

/* ---------- database ---------- */
function db() {
  static $pdo = null;
  if ($pdo) return $pdo;
  $path = cfg('db_path');
  $dir = dirname($path);
  if (!is_dir($dir)) @mkdir($dir, 0750, true);
  $pdo = new PDO('sqlite:' . $path);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  $pdo->exec('PRAGMA busy_timeout = 5000');
  $pdo->exec('CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    login_id TEXT NOT NULL UNIQUE COLLATE NOCASE,
    name TEXT NOT NULL,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT "teacher" CHECK (role IN ("admin","teacher")),
    active INTEGER NOT NULL DEFAULT 1,
    must_change INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL,
    last_login TEXT
  )');
  $pdo->exec('CREATE TABLE IF NOT EXISTS login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    login_id TEXT NOT NULL,
    ip TEXT NOT NULL,
    ts INTEGER NOT NULL
  )');
  $pdo->exec('CREATE INDEX IF NOT EXISTS idx_attempts_id ON login_attempts(login_id, ts)');
  $pdo->exec('CREATE INDEX IF NOT EXISTS idx_attempts_ip ON login_attempts(ip, ts)');
  $pdo->exec('CREATE TABLE IF NOT EXISTS profiles (user_id INTEGER PRIMARY KEY, email TEXT, joined TEXT, qualification TEXT, classes TEXT, subjects TEXT, address TEXT)');
  $pdo->exec('CREATE TABLE IF NOT EXISTS attendance (user_id INTEGER NOT NULL, day TEXT NOT NULL, login_at TEXT NOT NULL, logout_at TEXT, PRIMARY KEY (user_id, day))');
  if (!is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\n");
  @chmod($path, 0640);
  return $pdo;
}
function user_count() { return (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn(); }
/* first sign-in and last sign-out of each day */
function mark_in($uid) { db()->prepare('INSERT OR IGNORE INTO attendance (user_id, day, login_at) VALUES (?,?,?)')->execute([$uid, date('Y-m-d'), date('H:i')]); }
function mark_out($uid) { db()->prepare('UPDATE attendance SET logout_at = ? WHERE user_id = ? AND day = ?')->execute([date('H:i'), $uid, date('Y-m-d')]); }
function now_str() { return date('Y-m-d H:i:s'); }

/* ---------- current user ---------- */
function current_user() {
  start_session();
  if (empty($_SESSION['uid'])) return null;
  $now = time();
  if (date('Y-m-d', isset($_SESSION['born']) ? $_SESSION['born'] : 0) !== date('Y-m-d')
   || ($now - (isset($_SESSION['last']) ? $_SESSION['last'] : 0)) > cfg('idle_timeout', 3600)
   || ($now - (isset($_SESSION['born']) ? $_SESSION['born'] : 0)) > cfg('max_lifetime', 43200)) {
    destroy_session(); return null;
  }
  $st = db()->prepare('SELECT id, login_id, name, role, active, must_change, last_login FROM users WHERE id = ?');
  $st->execute([(int)$_SESSION['uid']]);
  $u = $st->fetch();
  if (!$u || !(int)$u['active']) { destroy_session(); return null; }
  $_SESSION['last'] = $now;
  return $u;
}
function require_login($role = null, $allow_must_change = false) {
  $u = current_user();
  if (!$u) { header('Location: ' . '/#teacher-login'); exit; }
  if ((int)$u['must_change'] && !$allow_must_change) { header('Location: ' . portal_base() . 'change-password.php'); exit; }
  if ($role && $u['role'] !== $role) { http_response_code(403); portal_header('Access denied', $u); echo '<div class="card"><h1>Access denied</h1><p>You do not have permission to open this page.</p><p><a class="btn" href="' . e(portal_base()) . 'dashboard.php">Back to dashboard</a></p></div>'; portal_footer(); exit; }
  return $u;
}
function login_session($u) {
  start_session();
  session_regenerate_id(true);
  $_SESSION['uid'] = (int)$u['id'];
  $_SESSION['born'] = $_SESSION['last'] = time();
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/* ---------- throttling ---------- */
function lock_remaining($loginKey, $ip) {
  $win = cfg('lockout_minutes', 15) * 60; $since = time() - $win; $rem = 0;
  $checks = [['login_id', $loginKey, (int)cfg('max_failures', 5)], ['ip', $ip, (int)cfg('max_ip_failures', 25)]];
  foreach ($checks as $c) {
    $st = db()->prepare('SELECT ts FROM login_attempts WHERE ts > ? AND ' . $c[0] . ' = ? ORDER BY ts DESC LIMIT 1 OFFSET ?');
    $st->execute([$since, $c[1], $c[2] - 1]);
    $ts = $st->fetchColumn();
    if ($ts !== false) $rem = max($rem, (int)$ts + $win - time());
  }
  return max(0, $rem);
}
function record_failure($loginKey, $ip) {
  $st = db()->prepare('INSERT INTO login_attempts (login_id, ip, ts) VALUES (?, ?, ?)');
  $st->execute([$loginKey, $ip, time()]);
  if (random_int(1, 20) === 1) db()->prepare('DELETE FROM login_attempts WHERE ts < ?')->execute([time() - 86400]);
}
function clear_failures($loginKey) { db()->prepare('DELETE FROM login_attempts WHERE login_id = ?')->execute([$loginKey]); }

/* ---------- passwords ---------- */
function password_ok($pw) { return strlen($pw) >= 8 && strlen($pw) <= 128 && preg_match('/[A-Za-z]/', $pw) && preg_match('/\d/', $pw); }
function gen_password($n = 12) {
  $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
  do { $p = ''; for ($i = 0; $i < $n; $i++) $p .= $chars[random_int(0, strlen($chars) - 1)]; } while (!password_ok($p));
  return $p;
}
function valid_login_id($s) { return (bool)preg_match('/^[A-Za-z0-9][A-Za-z0-9._@-]{2,39}$/', $s); }

/* ---------- flash messages ---------- */
function flash_set($type, $msg, $extra = null) { start_session(); $_SESSION['flash'] = ['t' => $type, 'm' => $msg, 'x' => $extra]; }
function flash_pop() { start_session(); $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : null; unset($_SESSION['flash']); return $f; }

/* ---------- page layout (portal pages) ---------- */
function portal_header($title, $user = null) {
  security_headers();
  header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; script-src 'none'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
  $base = portal_base();
  echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
  echo '<meta name="robots" content="noindex,nofollow"><title>' . e($title) . ' · ' . e(cfg('site_name')) . '</title>';
  echo '<link rel="icon" href="/favicon.svg" type="image/svg+xml">';
  echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap">';
  echo '<style>
:root{--ink:#1b2250;--mute:#5B6591;--blue:#3D5AFE;--blue2:#2A43D8;--line:#DDE2F7;--bg:#F4F6FF;--red:#c5221f;--green:#1E9E57}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:400 15px/1.55 Inter,system-ui,sans-serif}
a{color:var(--blue2)}h1,h2{font-family:"Plus Jakarta Sans",Inter,system-ui,sans-serif;letter-spacing:-.01em;margin:0 0 6px}
h1{font-size:1.55rem;font-weight:800}h2{font-size:1.08rem;font-weight:700}
.top{background:#fff;border-bottom:1px solid var(--line)}.top .in{max-width:1040px;margin:0 auto;padding:12px 20px;display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.top img{height:44px;width:auto;border-radius:9px;display:block}.top .sp{flex:1}.who{font-size:13.5px;color:var(--mute);text-align:right;line-height:1.3}.who b{display:block;color:var(--ink);font-size:14.5px}
.wrap{max-width:1040px;margin:0 auto;padding:26px 20px 60px}.grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));margin-top:16px}
.card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:22px;box-shadow:0 10px 30px -22px rgba(33,48,140,.5)}
.card p{margin:6px 0}.muted{color:var(--mute)}.kv{display:grid;grid-template-columns:120px 1fr;gap:6px 12px;margin:12px 0 0;font-size:14.5px}.kv dt{color:var(--mute)}.kv dd{margin:0;font-weight:500;word-break:break-word}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:0 18px;border:0;border-radius:12px;cursor:pointer;text-decoration:none;color:#fff;background:linear-gradient(135deg,var(--blue),var(--blue2));font:700 14.5px/1 "Plus Jakarta Sans",Inter,sans-serif}
.btn:hover{filter:brightness(1.07)}.btn.ghost{background:#fff;color:var(--blue2);box-shadow:inset 0 0 0 1.5px var(--blue)}.btn.sm{min-height:34px;padding:0 12px;font-size:13px;border-radius:10px}.btn.danger{background:#fff;color:var(--red);box-shadow:inset 0 0 0 1.5px #e7b4b2}
.chip{display:inline-block;padding:2px 9px;border-radius:99px;font:600 12px/1.6 Inter,sans-serif;background:#EEF1FF;color:var(--blue2)}.chip.off{background:#FDECEA;color:var(--red)}.chip.on{background:#E8F7EE;color:#137a43}
label{display:block;font:600 13px/1.2 Inter,sans-serif;margin:14px 0 6px;color:#2b3366}
textarea{width:100%;padding:10px 12px;border:1.5px solid #D9DEF5;border-radius:10px;background:#F7F8FF;font:500 15px Inter,sans-serif}
input[type=email],input[type=date],input[type=month],input[type=text],input[type=password],select{width:100%;height:44px;padding:0 12px;border:1.5px solid #D9DEF5;border-radius:10px;background:#F7F8FF;color:var(--ink);font:500 15px Inter,sans-serif}
input:focus,select:focus{outline:0;border-color:var(--blue);background:#fff;box-shadow:0 0 0 4px rgba(61,90,254,.15)}
.msg{padding:12px 14px;border-radius:12px;margin:0 0 16px;font-weight:500}.msg.err{background:#FDECEA;color:var(--red)}.msg.ok{background:#E8F7EE;color:#137a43}
.temp{margin-top:8px;padding:10px 12px;background:#fff;border:1.5px dashed #9fb0ff;border-radius:10px;font:600 17px/1.3 ui-monospace,Menlo,Consolas,monospace;letter-spacing:.04em;user-select:all}
table{width:100%;border-collapse:collapse;font-size:14px}th,td{text-align:left;padding:11px 10px;border-bottom:1px solid var(--line);vertical-align:middle}th{font:600 12px/1 Inter,sans-serif;color:var(--mute);text-transform:uppercase;letter-spacing:.05em}
.tw{overflow-x:auto}.acts{display:flex;gap:6px;flex-wrap:wrap}.acts form{margin:0}.row2{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}@media(max-width:560px){.row2{grid-template-columns:1fr}.kv{grid-template-columns:100px 1fr}}
small.hint{display:block;margin-top:6px;color:var(--mute);font-size:12.5px}
</style></head><body><header class="top"><div class="in"><a href="/" aria-label="Back to website"><img src="/logo.png" alt="' . e(cfg('site_name')) . '"></a><div class="sp"></div>';
  if ($user) {
    echo '<div class="who"><b>' . e($user['name']) . '</b>' . ($user['role'] === 'admin' ? 'Administrator' : 'Teacher') . '</div>';
    echo '<form method="post" action="' . e($base) . 'logout.php" style="margin:0"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn ghost sm" type="submit">Sign out</button></form>';
  } else {
    echo '<a class="btn ghost sm" href="/">Back to website</a>';
  }
  echo '</div></header><main class="wrap">';
}
function portal_footer() { echo '</main></body></html>'; }
