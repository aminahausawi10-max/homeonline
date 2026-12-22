<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Auth.php';
Auth::logoutOfficer();
header('Location: /admin/login.php');
exit;
