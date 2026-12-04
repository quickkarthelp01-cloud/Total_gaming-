<?php
// setup/update_fields.php – Database update to add member_type, game_title, and staff_role fields
require_once __DIR__ . '/../config/database.php';

try {
    $db = db();
    echo "Starting database updates...\n";

    // 1. Add fields if they don't exist
    $columns = $db->query("DESCRIBE members")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('member_type', $columns)) {
        $db->exec("ALTER TABLE `members` ADD COLUMN `member_type` ENUM('Player', 'Creator', 'Staff') NOT NULL DEFAULT 'Player' AFTER `category` ");
        echo "✓ Field 'member_type' added.\n";
    } else {
        echo "✓ Field 'member_type' already exists.\n";
    }

    if (!in_array('game_title', $columns)) {
        $db->exec("ALTER TABLE `members` ADD COLUMN `game_title` VARCHAR(150) DEFAULT NULL AFTER `game_title_id` ");
        echo "✓ Field 'game_title' added.\n";
    } else {
        echo "✓ Field 'game_title' already exists.\n";
    }

    if (!in_array('staff_role', $columns)) {
        $db->exec("ALTER TABLE `members` ADD COLUMN `staff_role` VARCHAR(150) DEFAULT NULL AFTER `role` ");
        echo "✓ Field 'staff_role' added.\n";
    } else {
        echo "✓ Field 'staff_role' already exists.\n";
    }

    // 2. Migrate data
    echo "Migrating data to new fields...\n";

    // Player migration
    $db->exec("UPDATE `members` SET `member_type` = 'Player' WHERE `category` = 'Player'");
    
    // Creator migration
    $db->exec("UPDATE `members` SET `member_type` = 'Creator' WHERE `category` = 'Content Crew'");
    
    // Staff migration
    $db->exec("UPDATE `members` SET `member_type` = 'Staff' WHERE `category` = 'Command Center'");

    // Update game_title names from game_titles table
    $db->exec("UPDATE `members` m 
               JOIN `game_titles` g ON m.game_title_id = g.id 
               SET m.game_title = g.name 
               WHERE m.member_type IN ('Player', 'Creator')");

    // Assign default game title for creators who don't have game_title_id set (e.g., Manish Live to Free Fire MAX)
    $db->exec("UPDATE `members` m 
               JOIN `game_titles` g ON g.name = 'Free Fire MAX'
               SET m.game_title_id = g.id, m.game_title = g.name 
               WHERE m.member_type = 'Creator' AND m.game_title_id IS NULL");

    // Update staff_role from experience column
    $db->exec("UPDATE `members` SET `staff_role` = `experience` WHERE `member_type` = 'Staff'");

    // Clear game title fields for staff members to enforce COMMAND CENTER rules
    $db->exec("UPDATE `members` SET `game_title_id` = NULL, `game_title` = NULL WHERE `member_type` = 'Staff'");

    echo "✓ Data migration completed successfully!\n";
} catch (Exception $e) {
    die("Error during updates: " . $e->getMessage() . "\n");
}
