<?php
require_once __DIR__ . '/../config/database.php';
$pdo = db();
$stmt = $pdo->query('SHOW COLUMNS FROM members');
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $col) {
    echo $col['Field'] . ' | ' . $col['Type'] . ' | ' . $col['Default'] . PHP_EOL;
}
