<?php
// scratch/fix_fk.php – Database foreign keys migration

require_once __DIR__ . '/../config/database.php';

try {
    $db = db();
    echo "Starting foreign keys migration...\n";

    // Disable foreign key checks temporarily
    $db->exec("SET FOREIGN_KEY_CHECKS = 0;");

    $tables = [
        'player_statistics',
        'player_achievements',
        'player_tournaments',
        'player_gallery',
        'player_social_links',
        'player_timeline'
    ];

    foreach ($tables as $table) {
        echo "Processing table: $table\n";
        
        // Find existing foreign key constraints pointing to 'players' table
        $stmt = $db->prepare("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
              AND TABLE_NAME = ? 
              AND REFERENCED_TABLE_NAME = 'players'
        ");
        $stmt->execute([$table]);
        $constraints = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($constraints as $constraint) {
            echo "  Dropping foreign key constraint: $constraint\n";
            $db->exec("ALTER TABLE `$table` DROP FOREIGN KEY `$constraint`");
        }

        // Add new foreign key constraint referencing the 'members' table
        echo "  Adding foreign key constraint referencing 'members'\n";
        $db->exec("ALTER TABLE `$table` ADD CONSTRAINT `fk_{$table}_members` FOREIGN KEY (`player_id`) REFERENCES `members` (`id`) ON DELETE CASCADE");
    }

    // Re-enable foreign key checks
    $db->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "✓ Foreign keys migrated successfully!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
