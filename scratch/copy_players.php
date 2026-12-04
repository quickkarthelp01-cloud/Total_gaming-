<?php
$players_dir = __DIR__ . '/../assets/images/players';
$banners_dir = $players_dir . '/banners';

if (!is_dir($banners_dir)) {
    mkdir($banners_dir, 0755, true);
    echo "Created banners directory.\n";
}

// 1. Copy existing avatars directly
$avatar_mappings = [
    '/900px-TG_DELETE_2026.jfif' => '/delete.png',
    '/TG_FOZYAJAY_2026.jpg' => '/fozyajay.png',
    '/900px-TG_Mafia_2026_(2).jpg' => '/mafia.png',
    '/TG_AZTEC_2026.png' => '/aztec.png',
    '/G_SHANKY_2026.png' => '/shanky27.png'
];

foreach ($avatar_mappings as $src_name => $dest_name) {
    $src = $players_dir . $src_name;
    $dest = $players_dir . $dest_name;
    if (file_exists($src)) {
        if (copy($src, $dest)) {
            echo "Copied avatar: $src_name -> $dest_name\n";
        } else {
            echo "Failed to copy: $src_name\n";
        }
    } else {
        echo "Source file does not exist: $src\n";
    }
}

// 2. Copy generated TG WOTA avatar
$generated_avatar = 'C:/Users/ADMIN/.gemini/antigravity/brain/f389879e-d502-4fec-b2e9-744bc66983c9/tg_wota_avatar_1780374928902.png';
$dest_wota = $players_dir . '/tg-wota.png';
if (file_exists($generated_avatar)) {
    if (copy($generated_avatar, $dest_wota)) {
        echo "Copied generated TG WOTA avatar successfully.\n";
    } else {
        echo "Failed to copy TG WOTA avatar.\n";
    }
} else {
    echo "Generated TG WOTA avatar not found at $generated_avatar\n";
}

// 3. Copy generated banner for all players
$generated_banner = 'C:/Users/ADMIN/.gemini/antigravity/brain/f389879e-d502-4fec-b2e9-744bc66983c9/esports_banner_1780374944199.png';
$player_slugs = ['delete', 'fozyajay', 'mafia', 'aztec', 'shanky27', 'tg-wota'];

if (file_exists($generated_banner)) {
    foreach ($player_slugs as $slug) {
        $dest_banner = $banners_dir . '/' . $slug . '-banner.png';
        if (copy($generated_banner, $dest_banner)) {
            echo "Copied banner for player: $slug\n";
        } else {
            echo "Failed to copy banner for player: $slug\n";
        }
    }
} else {
    echo "Generated banner not found at $generated_banner\n";
}
