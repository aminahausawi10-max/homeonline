<?php
declare(strict_types=1);

/**
 * GidaOnline Development & Security Router for `php -S`
 * Blocks direct HTTP access to internal directories (/app, /database, /backups, /includes).
 */
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$blockedPrefixes = ['/app/', '/database/', '/backups/', '/includes/'];

foreach ($blockedPrefixes as $prefix) {
    if (str_starts_with($uri, $prefix)) {
        http_response_code(403);
        exit('403 Forbidden: Internal resource access denied.');
    }
}

$fullPath = __DIR__ . $uri;
if ($uri !== '/' && is_file($fullPath)) {
    if (str_ends_with($uri, '.php')) {
        require $fullPath;
        return true;
    }
    return false; // Serve static file normally in php -S
}

if ($uri === '/') {
    require __DIR__ . '/index.php';
    return true;
}

http_response_code(404);
require __DIR__ . '/index.php';
return true;
