<?php
/**
 * Logout Handler
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../classes/User.php';

User::logout();
redirect(APP_URL . '/auth/login.php');
