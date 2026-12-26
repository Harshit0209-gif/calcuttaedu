<?php
require __DIR__ . '/lib.php';
try {
  $me = require_login();
  $admin = $me['role'] === 'admin';
  $m = (isset($_GET['month']) && is_string($_GET['month']) && preg_match('/^\d{4}-\d{2}$/', $_GET['month'])) ? $_GET['month'] : date('Y-m');
  $sql = 'SELECT a.*, u.name FROM attendance a JOIN users u ON u.id = a.user_id WHERE a.day LIKE ?';
  $args = [$m . '-%'];
  if (!$admin) { $sql .= ' AND a.user_id = ?'; $args[] = $me['id']; }
  $st = db()->prepare($sql . ' ORDER BY a.day DESC, u.name'); $st->execute($args); $rows = $st->fetchAll();
  portal_header('Attendance', $me);
  echo '<p><a href="' . e(portal_base()) . 'dashboard.php">&larr; Dashboard</a></p><h1>Attendance</h1>';
  echo '<form method="get" style="max-width:260px"><label for="m">Month</label><input id="m" type="month" name="month" value="' . e($m) . '"><p><button class="btn sm" type="submit">Show</button></p></form>';
  if ($admin) {
    $st = db()->prepare('SELECT name FROM users WHERE role = "teacher" AND active = 1 AND id NOT IN (SELECT user_id FROM attendance WHERE day = ?) ORDER BY name');
    $st->execute([date('Y-m-d')]); $absent = $st->fetchAll(PDO::FETCH_COLUMN);
    echo '<p><b>Not signed in today:</b> ' . e($absent ? implode(', ', $absent) : 'None') . '</p>';
    $days = [];
    foreach ($rows as $r) $days[$r['name']] = (isset($days[$r['name']]) ? $days[$r['name']] : 0) + 1;
    foreach ($days as $n => $c) echo '<span class="chip">' . e($n) . ': ' . $c . ' day(s)</span> ';
  } else echo '<p><b>Days present:</b> ' . count($rows) . '</p>';
  echo '<div class="card tw" style="margin-top:16px"><table><thead><tr><th>Date</th><th>Teacher</th><th>Login</th><th>Logout</th></tr></thead><tbody>';
  foreach ($rows as $r) echo '<tr><td>' . e(date('d-m-Y', strtotime($r['day']))) . '</td><td>' . e($r['name']) . '</td><td>' . e($r['login_at']) . '</td><td>' . e($r['logout_at'] ?: 'Not recorded') . '</td></tr>';
  if (!$rows) echo '<tr><td colspan="4">No attendance recorded for this month.</td></tr>';
  echo '</tbody></table></div>';
  portal_footer();
} catch (Throwable $ex) {
  error_log('CES portal attendance: ' . $ex->getMessage());
  http_response_code(500); echo 'The portal is not available right now.';
}
