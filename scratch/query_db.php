<?php
require_once __DIR__ . '/../config/database.php';
$pdo = db();

echo "=== PLAYERS ===\n";
$players = $pdo->query("SELECT id, game_tag, image_url FROM players LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
foreach ($players as $p) {
    echo "ID: {$p['id']}, Tag: {$p['game_tag']}, Image URL: {$p['image_url']}\n";
}

echo "\n=== CREATORS ===\n";
$creators = $pdo->query("SELECT id, name, image_url FROM creators")->fetchAll(PDO::FETCH_ASSOC);
foreach ($creators as $c) {
    echo "ID: {$c['id']}, Name: {$c['name']}, Image URL: {$c['image_url']}\n";
}

echo "\n=== STAFF ===\n";
$staff = $pdo->query("SELECT id, name, image_url FROM staff")->fetchAll(PDO::FETCH_ASSOC);
foreach ($staff as $s) {
    echo "ID: {$s['id']}, Name: {$s['name']}, Image URL: {$s['image_url']}\n";
}
