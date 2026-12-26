<?php
require __DIR__ . '/lib.php';
try {
  $me = require_login();
  $admin = $me['role'] === 'admin';
  $id = ($admin && isset($_GET['id'])) ? (int)$_GET['id'] : (int)$me['id'];
  $st = db()->prepare('SELECT * FROM users WHERE id = ?'); $st->execute([$id]); $t = $st->fetch();
  if (!$t) { header('Location: ' . portal_base() . 'dashboard.php'); exit; }
  $fields = ['email' => 'Official email ID', 'joined' => 'Date of joining', 'qualification' => 'Qualification', 'classes' => 'Classes allotted', 'subjects' => 'Subjects allotted', 'address' => 'Permanent address'];
  $st = db()->prepare('SELECT * FROM profiles WHERE user_id = ?'); $st->execute([$id]); $p = $st->fetch() ?: [];
  $msg = ''; $ok = false;
  if ($admin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $k => $label) $p[$k] = substr(trim((string)(isset($_POST[$k]) ? $_POST[$k] : '')), 0, 500);
    if (!csrf_ok(isset($_POST['csrf']) ? $_POST['csrf'] : '')) $msg = 'Your session expired. Please try again.';
    elseif ($p['email'] !== '' && !filter_var($p['email'], FILTER_VALIDATE_EMAIL)) $msg = 'Enter a valid email ID.';
    else {
      $vals = [$id]; foreach ($fields as $k => $label) $vals[] = $p[$k];
      db()->prepare('REPLACE INTO profiles (user_id, email, joined, qualification, classes, subjects, address) VALUES (?,?,?,?,?,?,?)')->execute($vals);
      $msg = 'Details saved.'; $ok = true;
    }
  }
  portal_header('Teacher details', $me);
  echo '<p><a href="' . e(portal_base()) . ($admin ? 'admin.php' : 'dashboard.php') . '">&larr; Back</a></p><div class="card" style="max-width:640px;margin:0 auto"><h1>' . e($t['name']) . '</h1><p class="muted">Login ID: ' . e($t['login_id']) . '</p>';
  if ($msg) echo '<div class="msg ' . ($ok ? 'ok' : 'err') . '">' . e($msg) . '</div>';
  if ($admin) {
    echo '<form method="post"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
    foreach ($fields as $k => $label) {
      $v = e(isset($p[$k]) ? $p[$k] : '');
      echo '<label for="' . $k . '">' . $label . '</label>';
      if ($k === 'address') echo '<textarea id="address" name="address" rows="3" maxlength="500">' . $v . '</textarea>';
      else echo '<input id="' . $k . '" name="' . $k . '" type="' . ($k === 'email' ? 'email' : ($k === 'joined' ? 'date' : 'text')) . '" value="' . $v . '">';
    }
    echo '<p style="margin-top:20px"><button class="btn" type="submit">Save details</button></p></form>';
  } else {
    echo '<dl class="kv">';
    foreach ($fields as $k => $label) echo '<dt>' . $label . '</dt><dd>' . e(!empty($p[$k]) ? $p[$k] : 'Not added yet') . '</dd>';
    echo '</dl><p class="muted">Ask the administrator to correct any detail.</p>';
  }
  echo '</div>';
  portal_footer();
} catch (Throwable $ex) {
  error_log('CES portal profile: ' . $ex->getMessage());
  http_response_code(500); echo 'The portal is not available right now.';
}
