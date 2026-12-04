<?php
require_once __DIR__ . '/../config/database.php';
$pdo = db();

// Update creator
$creator_img = 'uploads/creators/tg_6a1e64521188e4.98848377.png';
$pdo->prepare("UPDATE creators SET image_url = ? WHERE id = 1")->execute([$creator_img]);
echo "Assigned $creator_img to Creator ID 1\n";

// Update staff
$staff_imgs = [
    1 => 'uploads/staff/tg_6a1d67db9fc742.62132821.jpg',
    2 => 'uploads/staff/tg_6a1e63ef6eca83.60733341.jpg',
    3 => 'uploads/staff/tg_6a1e677cdd3cb8.09795154.jpg'
];
foreach ($staff_imgs as $id => $img) {
    $pdo->prepare("UPDATE staff SET image_url = ? WHERE id = ?")->execute([$img, $id]);
    echo "Assigned $img to Staff ID $id\n";
}
