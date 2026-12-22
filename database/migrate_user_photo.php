<?php
require_once __DIR__ . '/../app/Database.php';

$pdo = Database::pdo();
$cols = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('photo_path', $cols, true)) {
    $pdo->exec("ALTER TABLE users ADD COLUMN photo_path TEXT NOT NULL DEFAULT ''");
}
echo "User photo_path column ready.\n";
