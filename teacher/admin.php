<?php
require __DIR__ . '/lib.php';
try {
  $me = require_login('admin');
  $base = portal_base();

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok(isset($_POST['csrf']) ? $_POST['csrf'] : '')) { flash_set('err', 'Your session expired. Please try again.'); header('Location: ' . $base . 'admin.php'); exit; }
    $act = isset($_POST['action']) ? $_POST['action'] : '';
    $pdo = db();

    if ($act === 'create') {
      $lid = trim((string)(isset($_POST['login_id']) ? $_POST['login_id'] : ''));
      $name = trim((string)(isset($_POST['name']) ? $_POST['name'] : ''));
      $role = (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'admin' : 'teacher';
      $pw = (string)(isset($_POST['password']) ? $_POST['password'] : '');
      $exists = $pdo->prepare('SELECT 1 FROM users WHERE login_id = ?'); $exists->execute([$lid]);
      if (!valid_login_id($lid)) flash_set('err', 'Login ID must be 3–40 characters: letters, numbers, dot, dash, underscore or @, starting with a letter or number.');
      elseif (ulen($name) < 2 || ulen($name) > 60) flash_set('err', 'Enter the teacher’s name (2–60 characters).');
      elseif ($exists->fetchColumn()) flash_set('err', 'That login ID is already in use.');
      elseif ($pw !== '' && !password_ok($pw)) flash_set('err', 'A password you type must be 8+ characters with a letter and a number. Leave it blank to generate one.');
      else {
        $generated = ($pw === '');
        if ($generated) $pw = gen_password(12);
        $pdo->prepare('INSERT INTO users (login_id, name, password_hash, role, active, must_change, created_at) VALUES (?,?,?,?,1,1,?)')
            ->execute([$lid, $name, password_hash($pw, PASSWORD_DEFAULT), $role, now_str()]);
        flash_set('ok', 'Account created for ' . $name . ' (ID: ' . $lid . '). Share these sign-in details privately. The temporary password is shown only once.', $pw);
      }
    } elseif ($act === 'reset' || $act === 'toggle') {
      $uid = (int)(isset($_POST['uid']) ? $_POST['uid'] : 0);
      $st = $pdo->prepare('SELECT * FROM users WHERE id = ?'); $st->execute([$uid]); $t = $st->fetch();
      if (!$t) flash_set('err', 'Account not found.');
      elseif ($act === 'reset' && $uid === (int)$me['id']) flash_set('err', 'Use Change password on your dashboard for your own account.');
      elseif ($act === 'reset') {
        $pw = gen_password(12);
        $pdo->prepare('UPDATE users SET password_hash = ?, must_change = 1 WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $uid]);
        clear_failures(strtolower($t['login_id']));
        flash_set('ok', 'Password reset for ' . $t['name'] . ' (ID: ' . $t['login_id'] . '). The temporary password is shown only once.', $pw);
      } else {
        if ($uid === (int)$me['id']) flash_set('err', 'You cannot disable your own account.');
        else {
          $new = (int)$t['active'] ? 0 : 1;
          $pdo->prepare('UPDATE users SET active = ? WHERE id = ?')->execute([$new, $uid]);
          if ($new) clear_failures(strtolower($t['login_id']));
          flash_set('ok', $t['name'] . ($new ? ' can sign in again.' : ' has been disabled and signed out.'));
        }
      }
    }
    header('Location: ' . $base . 'admin.php'); exit;
  }

  $flash = flash_pop();
  $rows = db()->query('SELECT id, login_id, name, role, active, must_change, last_login, created_at FROM users ORDER BY role, name COLLATE NOCASE')->fetchAll();
  portal_header('Manage teachers', $me);
  echo '<p><a href="' . e($base) . 'dashboard.php">&larr; Dashboard</a></p><h1>Manage teachers</h1><p class="muted">Create sign-in IDs for your teachers. Each new or reset account must choose its own password at first sign-in.</p>';
  if ($flash) {
    echo '<div class="msg ' . ($flash['t'] === 'ok' ? 'ok' : 'err') . '" role="status">' . e($flash['m']);
    if ($flash['x']) echo '<div class="temp">' . e($flash['x']) . '</div>';
    echo '</div>';
  }
  echo '<section class="card" style="margin-top:16px"><h2>Add an account</h2><form method="post" autocomplete="off"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="create">';
  echo '<div class="row2"><div><label for="lid">Login ID</label><input id="lid" name="login_id" type="text" maxlength="40" required placeholder="e.g. priya.sen" autocapitalize="none" spellcheck="false"></div>';
  echo '<div><label for="nm">Full name</label><input id="nm" name="name" type="text" maxlength="60" required placeholder="e.g. Priya Sen"></div></div>';
  echo '<div class="row2"><div><label for="pw">Temporary password <span class="muted">(optional)</span></label><input id="pw" name="password" type="text" maxlength="128" autocomplete="off" placeholder="Leave blank to generate"><small class="hint">They will be asked to change it at first sign-in.</small></div>';
  echo '<div><label for="rl">Role</label><select id="rl" name="role"><option value="teacher">Teacher</option><option value="admin">Administrator</option></select></div></div>';
  echo '<p style="margin-top:18px"><button class="btn" type="submit">Create account</button></p></form></section>';
  echo '<section class="card" style="margin-top:16px"><h2>Accounts (' . count($rows) . ')</h2><div class="tw"><table><thead><tr><th>Name</th><th>Login ID</th><th>Role</th><th>Status</th><th>Last sign-in</th><th>Actions</th></tr></thead><tbody>';
  foreach ($rows as $r) {
    $self = ((int)$r['id'] === (int)$me['id']);
    echo '<tr><td><b>' . e($r['name']) . '</b>' . ($self ? ' <span class="muted">(you)</span>' : '') . '</td><td>' . e($r['login_id']) . '</td><td>' . ($r['role'] === 'admin' ? 'Administrator' : 'Teacher') . '</td>';
    echo '<td><span class="chip ' . ((int)$r['active'] ? 'on' : 'off') . '">' . ((int)$r['active'] ? 'Active' : 'Disabled') . '</span>' . ((int)$r['must_change'] ? ' <span class="chip">Password pending</span>' : '') . '</td>';
    echo '<td>' . e($r['last_login'] ?: 'Never') . '</td><td><div class="acts"><a class="btn sm" href="' . e($base) . 'profile.php?id=' . (int)$r['id'] . '">Details</a>';
    if (!$self) echo '<form method="post"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="reset"><input type="hidden" name="uid" value="' . (int)$r['id'] . '"><button class="btn ghost sm" type="submit">Reset password</button></form>';
    if (!$self) echo '<form method="post"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="toggle"><input type="hidden" name="uid" value="' . (int)$r['id'] . '"><button class="btn ' . ((int)$r['active'] ? 'danger' : 'ghost') . ' sm" type="submit">' . ((int)$r['active'] ? 'Disable' : 'Enable') . '</button></form>';
    echo '</div></td></tr>';
  }
  echo '</tbody></table></div></section>';
  portal_footer();
} catch (Throwable $ex) {
  error_log('CES portal admin: ' . $ex->getMessage());
  http_response_code(500); echo 'The portal is not available right now.';
}
