<?php
require_once __DIR__ . '/config/helper.php';

$user = current_user();
header('Location: ' . ($user ? default_home_for_role($user['role']) : base_url('auth/login.php')));
exit;
