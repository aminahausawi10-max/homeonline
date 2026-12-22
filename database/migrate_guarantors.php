<?php
require_once __DIR__ . '/../app/Database.php';

$pdo = Database::pdo();
$cols = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_COLUMN, 1);

$newCols = [
    'guarantor1_name'         => "TEXT NOT NULL DEFAULT ''",
    'guarantor1_phone'        => "TEXT NOT NULL DEFAULT ''",
    'guarantor1_relationship' => "TEXT NOT NULL DEFAULT ''",
    'guarantor1_address'      => "TEXT NOT NULL DEFAULT ''",
    'guarantor2_name'         => "TEXT NOT NULL DEFAULT ''",
    'guarantor2_phone'        => "TEXT NOT NULL DEFAULT ''",
    'guarantor2_relationship' => "TEXT NOT NULL DEFAULT ''",
    'guarantor2_address'      => "TEXT NOT NULL DEFAULT ''",
];

foreach ($newCols as $col => $def) {
    if (!in_array($col, $cols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN {$col} {$def}");
    }
}
echo "Guarantor columns ready.\n";
