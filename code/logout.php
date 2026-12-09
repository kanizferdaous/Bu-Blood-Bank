<?php
require __DIR__ . '/includes/bootstrap.php';
require_post_csrf();

$_SESSION = [];
session_destroy();
session_start();
flash('info', 'You are logged out.');
redirect('login.php');
