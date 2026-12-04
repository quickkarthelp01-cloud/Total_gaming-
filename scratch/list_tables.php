<?php
require_once __DIR__ . '/../config/database.php';
$pdo = db();
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    echo "=== Table: $table ===\n";
    $columns = $pdo->query("DESCRIBE `$table`")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "  Field: {$col['Field']} | Type: {$col['Type']} | Null: {$col['Null']}\n";
    }
    echo "\n";
}
