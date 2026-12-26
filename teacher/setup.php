<?php
/* ONE-TIME SETUP: creates the database and the first administrator account.
   This file deletes itself when it finishes. If it is still on the server afterwards, delete it by hand. */
require __DIR__ . '/lib.php';
try {
  $key = (string)cfg('setup_key', '');
  portal_header('First-time setup');
  echo '<div class="card" style="max-width:520px;margin:0 auto"><h1>First-time setup</h1>';
  if (strlen($key) < 12) {
    echo '<div class="msg err">Setup is locked. Open <b>teacher/config.php</b>, set <b>setup_key</b> to a long private phrase (at least 12 characters), save, and reload this page.</div></div>';
    portal_footer(); exit;
  }
  if (user_count() > 0) {
    echo '<div class="msg ok">Setup is already complete. Please delete <b>teacher/setup.php</b> from the server.</div></div>';
    portal_footer(); exit;
  }
  $err = ''; $done = false;
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $k = (string)(isset($_POST['key']) ? $_POST['key'] : '');
    $lid = trim((string)(isset($_POST['login_id']) ? $_POST['login_id'] : ''));
    $name = trim((string)(isset($_POST['name']) ? $_POST['name'] : ''));
    $pw = (string)(isset($_POST['password']) ? $_POST['password'] : '');
    $pw2 = (string)(isset($_POST['password2']) ? $_POST['password2'] : '');
    if (!hash_equals($key, $k)) { sleep(2); $err = 'The setup key is not correct.'; }
    elseif (!valid_login_id($lid)) $err = 'Login ID must be 3–40 characters (letters, numbers, dot, dash, underscore or @).';
    elseif (ulen($name) < 2) $err = 'Enter the administrator’s name.';
    elseif (!password_ok($pw)) $err = 'Password must be 8+ characters with at least one letter and one number.';
    elseif ($pw !== $pw2) $err = 'The two passwords do not match.';
    else {
      db()->prepare('INSERT INTO users (login_id, name, password_hash, role, active, must_change, created_at) VALUES (?,?,?,?,1,0,?)')
          ->execute([$lid, $name, password_hash($pw, PASSWORD_DEFAULT), 'admin', now_str()]);
      $done = true;
    }
  }
  if ($done) {
    $gone = @unlink(__FILE__);
    echo '<div class="msg ok">The administrator account has been created.</div>';
    echo $gone ? '<p>This setup file has been removed automatically.</p>' : '<p><b>Important:</b> please delete <b>teacher/setup.php</b> from the server now.</p>';
    echo '<p><a class="btn" href="/#teacher-login">Go to the login</a></p></div>';
  } else {
    if ($err) echo '<div class="msg err" role="alert">' . e($err) . '</div>';
    echo '<p class="muted">Create the administrator account that will manage all teacher logins.</p><form method="post" autocomplete="off">';
    echo '<label for="k">Setup key (from config.php)</label><input id="k" name="key" type="password" required>';
    echo '<label for="l">Administrator login ID</label><input id="l" name="login_id" type="text" required maxlength="40" autocapitalize="none" spellcheck="false" value="' . e(isset($_POST['login_id']) ? $_POST['login_id'] : '') . '">';
    echo '<label for="n">Full name</label><input id="n" name="name" type="text" required maxlength="60" value="' . e(isset($_POST['name']) ? $_POST['name'] : '') . '">';
    echo '<label for="p">Password</label><input id="p" name="password" type="password" required minlength="8" autocomplete="new-password"><small class="hint">At least 8 characters, with a letter and a number.</small>';
    echo '<label for="p2">Confirm password</label><input id="p2" name="password2" type="password" required autocomplete="new-password">';
    echo '<p style="margin-top:20px"><button class="btn" type="submit">Create administrator</button></p></form></div>';
  }
  portal_footer();
} catch (Throwable $ex) {
  error_log('CES portal setup: ' . $ex->getMessage());
  http_response_code(500); echo 'Setup could not run. Check that the teacher/data folder is writable.';
}
