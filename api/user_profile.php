<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Auth.php';
require_once __DIR__ . '/../app/Csrf.php';
require_once __DIR__ . '/../app/Uploader.php';
require_once __DIR__ . '/../app/Helpers.php';

$user = Auth::requireUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

Csrf::requireValid();

if (empty($_FILES['user_photo'])) {
    json_response(['ok' => false, 'error' => 'Please select a JPEG, PNG, or WebP photograph.'], 422);
}

$up = Uploader::storeImage($_FILES['user_photo'], 'passports');
if (!$up['ok']) {
    json_response($up, 422);
}

Database::pdo()->prepare('UPDATE users SET photo_path = ? WHERE id = ?')
    ->execute([$up['path'], (int)$user['id']]);

json_response([
    'ok'         => true,
    'photo_path' => $up['path'],
    'message'    => 'ID photograph updated successfully.',
]);
