<?php
// scratch/test_images.php – Test image rendering and logs

require_once __DIR__ . '/../config/database.php';

function run_test($name, $fn) {
    echo "Testing: $name ... ";
    try {
        $fn();
        echo "\033[32mPASSED\033[0m\n";
    } catch (Exception $e) {
        echo "\033[31mFAILED: " . $e->getMessage() . "\033[0m\n";
    }
}

// Clear old logs if exists
$log_file = __DIR__ . '/image_debug.log';
if (file_exists($log_file)) {
    @unlink($log_file);
}

run_test("Image debug log starts empty", function() use ($log_file) {
    if (file_exists($log_file)) {
        throw new Exception("Log file still exists after deleting.");
    }
});

run_test("Include team.php triggers missing image logs", function() use ($log_file) {
    // Setup required server variables
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['SCRIPT_NAME'] = '/TG/team.php';
    $_SERVER['HTTP_HOST'] = 'localhost';
    
    ob_start();
    include __DIR__ . '/../team.php';
    ob_end_clean();
    
    if (!file_exists($log_file)) {
        throw new Exception("Log file was not created.");
    }
    
    $logs = file_get_contents($log_file);
    echo "\n--- Current logs ---\n" . $logs . "--------------------\n";
    
    if (strpos($logs, 'Missing image detection (creators)') === false) {
        throw new Exception("Expected log for missing creator image not found.");
    }
    
    if (strpos($logs, 'Missing image detection (staff)') === false) {
        throw new Exception("Expected log for missing staff image not found.");
    }
});

run_test("Include index.php triggers missing image logs", function() use ($log_file) {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['SCRIPT_NAME'] = '/TG/index.php';
    $_SERVER['HTTP_HOST'] = 'localhost';
    
    // Clear log before including
    if (file_exists($log_file)) {
        @unlink($log_file);
    }
    
    ob_start();
    include __DIR__ . '/../index.php';
    ob_end_clean();
    
    if (!file_exists($log_file)) {
        throw new Exception("Log file was not created by index.php.");
    }
    
    $logs = file_get_contents($log_file);
    echo "\n--- Current logs from index.php ---\n" . $logs . "--------------------\n";
    
    if (strpos($logs, 'Missing image detection (creators - index)') === false) {
        throw new Exception("Expected log for missing index creator image not found.");
    }
    
    if (strpos($logs, 'Missing image detection (staff - index)') === false) {
        throw new Exception("Expected log for missing index staff image not found.");
    }
});

echo "\nAll Image Tests Completed.\n";
