<?php
/**
 * Da.am World - Logout
 */

require_once __DIR__ . '/includes/auth.php';

Auth::logout();

$_SESSION['flash_message'] = 'Амжилттай гарлаа';
$_SESSION['flash_type'] = 'success';

redirect(SITE_URL);

