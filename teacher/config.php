<?php
/* ============================================================
   TEACHER PORTAL SETTINGS. Edit the values below.
   ============================================================ */
return [
  // IMPORTANT: choose a long private phrase (20+ characters). It is needed once, on the
  // first-time setup page, to create the administrator account. Leave "" to keep setup locked.
  'setup_key' => 'Bombay_@aa12336%',

  // Where the database file lives. For extra safety you can move it ABOVE public_html,
  // for example: '/home/u123456789/ces_private/ces.sqlite'  (the folder must be writable).
  'db_path' => __DIR__ . '/data/ces_portal_476cd895b4d06c31.sqlite',

  'site_name'    => 'Calcutta Education Society',
  'timezone'     => 'Asia/Kolkata',
  'session_name' => 'CESSESS',

  'idle_timeout'     => 3600,    // sign out after 60 minutes without activity
  'max_lifetime'     => 43200,   // and always after 12 hours
  'max_failures'     => 5,       // wrong passwords allowed per login ID ...
  'max_ip_failures'  => 25,      // ... and per device/network, within the window below
  'lockout_minutes'  => 15,
];
