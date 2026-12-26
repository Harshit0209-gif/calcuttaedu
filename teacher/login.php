<?php
require __DIR__ . '/lib.php';
security_headers();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Method not allowed.'], 405);

try {
  start_session();
  $raw = file_get_contents('php://input');
  $in = (stripos(isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '', 'application/json') !== false)
    ? (json_decode($raw, true) ?: []) : $_POST;

  $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : (isset($in['csrf']) ? $in['csrf'] : '');
  if (!csrf_ok($token)) json_out(['ok' => false, 'error' => 'Your session expired. Please try again.', 'csrf' => csrf_token()], 403);

  $id = trim((string)(isset($in['id']) ? $in['id'] : ''));
  $pw = (string)(isset($in['password']) ? $in['password'] : '');
  if ($id === '' || $pw === '') json_out(['ok' => false, 'error' => 'Enter your login ID and password.'], 400);
  if (strlen($id) > 64 || strlen($pw) > 256) json_out(['ok' => false, 'error' => 'Incorrect ID or password.'], 401);

  $key = strtolower($id);
  $ip = client_ip();

  $rem = lock_remaining($key, $ip);
  if ($rem > 0) {
    $min = (int)ceil($rem / 60);
    json_out(['ok' => false, 'error' => 'Too many unsuccessful attempts. Please try again in ' . $min . ' minute' . ($min === 1 ? '' : 's') . '.', 'retry' => $rem], 429);
  }

  $st = db()->prepare('SELECT * FROM users WHERE login_id = ?');
  $st->execute([$id]);
  $u = $st->fetch();

  $valid = password_verify($pw, $u ? $u['password_hash'] : CES_DUMMY_HASH);
  if (!$u || !$valid) {
    record_failure($key, $ip);
    json_out(['ok' => false, 'error' => 'Incorrect ID or password.'], 401);
  }
  if (!(int)$u['active']) json_out(['ok' => false, 'error' => 'This account is disabled. Please contact the administrator.'], 403);

  if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
  }
  clear_failures($key);
  db()->prepare('UPDATE users SET last_login = ? WHERE id = ?')->execute([now_str(), $u['id']]);
  login_session($u);
  if ($u['role'] === 'teacher') mark_in($u['id']);
  $_SESSION['prev_login'] = $u['last_login'];

  json_out([
    'ok' => true,
    'name' => $u['name'],
    'role' => $u['role'],
    'redirect' => portal_base() . ((int)$u['must_change'] ? 'change-password.php' : 'dashboard.php'),
    'csrf' => csrf_token(),
  ]);
} catch (Throwable $ex) {
  error_log('CES portal login: ' . $ex->getMessage());
  json_out(['ok' => false, 'error' => 'The login service is not available right now. Please try again later.'], 500);
}
