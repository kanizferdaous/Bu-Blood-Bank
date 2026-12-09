<?php
// ---- Database (XAMPP defaults) ----
define('DB_HOST', getenv('BUBB_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('BUBB_DB_NAME') ?: 'bu_blood_bank');
define('DB_USER', getenv('BUBB_DB_USER') ?: 'root');
define('DB_PASS', getenv('BUBB_DB_PASS') !== false ? getenv('BUBB_DB_PASS') : '');

// ---- App ----
define('APP_NAME', 'BU Blood Bank');
// Folder name under htdocs. Use '' if the app is served from the web root.
define('BASE_URL', getenv('BUBB_BASE_URL') !== false ? getenv('BUBB_BASE_URL') : '/bu-blood-bank');

// ---- Medical rules (change here, used everywhere) ----
define('DONATION_GAP_DAYS', 120);   // minimum days between whole-blood donations
define('DONOR_MIN_AGE', 18);
define('DONOR_MAX_AGE', 60);
define('UNIT_SHELF_DAYS', 35);      // whole blood in CPDA-1 bags
define('NEAR_EXPIRY_DAYS', 7);      // warn when a bag expires within this many days
define('MAX_UNITS_PER_REQUEST', 6);

// When false, the password reset link is shown on screen instead of emailed
// (handy on XAMPP where mail() is not configured).
define('MAIL_ENABLED', false);

date_default_timezone_set('Asia/Dhaka');
