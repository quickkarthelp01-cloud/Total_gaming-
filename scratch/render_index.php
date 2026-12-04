<?php
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SCRIPT_NAME'] = '/TG/index.php';
$_SERVER['HTTP_HOST'] = 'localhost';

ob_start();
include __DIR__ . '/../index.php';
$html = ob_get_clean();

$start_creator = strpos($html, 'class="creator-image-wrap"');
if ($start_creator !== false) {
    echo "=== CREATOR IMAGE CONTAINER HTML ===\n";
    echo substr($html, $start_creator, 1000);
    echo "\n====================================\n\n";
} else {
    echo "creator-image-wrap not found in HTML\n";
}

$start_staff = strpos($html, 'COMMAND CENTER');
if ($start_staff !== false) {
    echo "=== STAFF AVATAR CONTAINER HTML ===\n";
    // Let's find the first <img tag or avatar container inside staff section
    $section_html = substr($html, $start_staff, 3000);
    preg_match_all('/<div style="width:80px;height:80px;.*?>.*?<\/div>/s', $section_html, $matches);
    foreach ($matches[0] as $idx => $match) {
        echo "Staff Member " . ($idx + 1) . ":\n$match\n\n";
    }
    echo "===================================\n";
} else {
    echo "staff section not found in HTML\n";
}
