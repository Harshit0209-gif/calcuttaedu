<?php
require __DIR__ . '/lib.php';
try {
  $u = require_login(null, true);
  $must = (int)$u['must_change'];
  $err = '';
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok(isset($_POST['csrf']) ? $_POST['csrf'] : '')) { $err = 'Your session expired. Please try again.'; }
    else {
      $cur = (string)(isset($_POST['current']) ? $_POST['current'] : '');
      $new = (string)(isset($_POST['new']) ? $_POST['new'] : '');
      $con = (string)(isset($_POST['confirm']) ? $_POST['confirm'] : '');
      $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?'); $st->execute([$u['id']]); $hash = $st->fetchColumn();
      if (!password_verify($cur, $hash)) $err = 'Your current password is not correct.';
      elseif (!password_ok($new)) $err = 'The new password must be 8–128 characters and include at least one letter and one number.';
      elseif ($new !== $con) $err = 'The new password and confirmation do not match.';
      elseif ($new === $cur) $err = 'Choose a password different from the current one.';
      else {
        db()->prepare('UPDATE users SET password_hash = ?, must_change = 0 WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        flash_set('ok', 'Your password has been changed.');
        header('Location: ' . portal_base() . 'dashboard.php'); exit;
      }
    }
  }
  portal_header('Change password', $u);
  echo '<div class="card" style="max-width:480px;margin:0 auto"><h1>Change password</h1>';
  echo '<p class="muted">' . ($must ? 'For your security, please set a new password before you continue.' : 'Choose a new password for your account.') . '</p>';
  if ($err) echo '<div class="msg err" role="alert">' . e($err) . '</div>';
  echo '<form method="post" autocomplete="off"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
  echo '<label for="c">Current password</label><input id="c" name="current" type="password" autocomplete="current-password" required>';
  echo '<label for="n">New password</label><input id="n" name="new" type="password" autocomplete="new-password" required minlength="8"><small class="hint">At least 8 characters, with a letter and a number.</small>';
  echo '<label for="f">Confirm new password</label><input id="f" name="confirm" type="password" autocomplete="new-password" required>';
  echo '<p style="margin-top:20px"><button class="btn" type="submit">Save new password</button>' . ($must ? '' : ' <a class="btn ghost" href="' . e(portal_base()) . 'dashboard.php">Cancel</a>') . '</p></form></div>';
  portal_footer();
} catch (Throwable $ex) {
  error_log('CES portal change-password: ' . $ex->getMessage());
  http_response_code(500); echo 'The portal is not available right now.';
}
