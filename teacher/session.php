<?php
require __DIR__ . '/lib.php';
security_headers();
header('Content-Type: application/json; charset=utf-8');
try {
  $u = current_user();
  json_out([
    'ok' => true,
    'loggedIn' => (bool)$u,
    'name' => $u ? $u['name'] : '',
    'role' => $u ? $u['role'] : '',
    'csrf' => csrf_token(),
    'dashboard' => portal_base() . 'dashboard.php',
  ]);
} catch (Throwable $ex) {
  error_log('CES portal session: ' . $ex->getMessage());
  json_out(['ok' => false, 'error' => 'The login service is not available right now.'], 500);
}
