<?php
require __DIR__ . '/lib.php';
security_headers();
$wantsJson = isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /'); exit; }
try {
  start_session();
  $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : (isset($_POST['csrf']) ? $_POST['csrf'] : '');
  if (!csrf_ok($token)) {
    if ($wantsJson) json_out(['ok' => false, 'error' => 'Please refresh the page and try again.'], 403);
    header('Location: ' . portal_base() . 'dashboard.php'); exit;
  }
  if (!empty($_SESSION['uid'])) mark_out((int)$_SESSION['uid']);
  destroy_session();
} catch (Throwable $ex) { error_log('CES portal logout: ' . $ex->getMessage()); }
if ($wantsJson) json_out(['ok' => true]);
header('Location: /');
