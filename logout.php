<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Auth.php';
Auth::logoutUser();
header('Location: /index.php?mode=login');
exit;
