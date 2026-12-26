<?php
require __DIR__ . '/lib.php';
try {
  $u = require_login();
  $flash = flash_pop();
  portal_header('Dashboard', $u);
  $base = portal_base();
  if ($flash) echo '<div class="msg ' . ($flash['t'] === 'ok' ? 'ok' : 'err') . '">' . e($flash['m']) . '</div>';
  echo '<h1>Welcome, ' . e($u['name']) . '</h1><p class="muted">You are signed in to the ' . e(cfg('site_name')) . ' staff portal.</p><div class="grid">';
  echo '<section class="card"><h2>Your account</h2><dl class="kv"><dt>Login ID</dt><dd>' . e($u['login_id']) . '</dd><dt>Role</dt><dd>' . ($u['role'] === 'admin' ? 'Administrator' : 'Teacher') . '</dd><dt>Previous sign-in</dt><dd>' . e(!empty($_SESSION['prev_login']) ? $_SESSION['prev_login'] : 'This is your first sign-in') . '</dd></dl><p style="margin-top:16px"><a class="btn ghost sm" href="' . e($base) . 'change-password.php">Change password</a></p></section>';
  if ($u['role'] === 'admin') {
    echo '<section class="card"><h2>Manage teachers</h2><p class="muted">Create teacher IDs, reset passwords and disable accounts.</p><p><a class="btn sm" href="' . e($base) . 'admin.php">Open teacher management</a></p></section>';
  }
  echo '<section class="card"><h2>Profile and attendance</h2><p><a class="btn sm" href="' . e($base) . 'profile.php">My details</a> <a class="btn ghost sm" href="' . e($base) . 'attendance.php">Attendance</a></p><p class="muted">Sign out when you finish for the day.</p></section>';
  echo '<section class="card"><h2>Teaching tools</h2><p class="muted">Your classes, student enquiries and study material will appear here as they are added to the portal.</p></section>';
  echo '</div>';
  portal_footer();
} catch (Throwable $ex) {
  error_log('CES portal dashboard: ' . $ex->getMessage());
  http_response_code(500); echo 'The portal is not available right now.';
}
