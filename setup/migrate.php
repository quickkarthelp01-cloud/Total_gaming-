<?php
// setup/migrate.php – Database migration to new game_titles and members tables
require_once __DIR__ . '/../config/database.php';

try {
    $db = db();
    echo "Starting database migration...\n";

    // 1. Create game_titles table
    $db->exec("CREATE TABLE IF NOT EXISTS `game_titles` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(150) NOT NULL,
        `slug` varchar(150) NOT NULL UNIQUE,
        `icon` varchar(500) DEFAULT NULL,
        `banner` varchar(500) DEFAULT NULL,
        `description` text DEFAULT NULL,
        `status` enum('Enabled','Disabled') DEFAULT 'Enabled',
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
    echo "✓ Table 'game_titles' created/verified.\n";

    // Disable foreign key checks to allow dropping cleanly
    $db->exec("SET FOREIGN_KEY_CHECKS = 0;");

    // 2. Create members table
    $db->exec("DROP TABLE IF EXISTS `members`;");
    $db->exec("CREATE TABLE `members` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `category` enum('Player','Content Crew','Command Center') NOT NULL,
        `game_title_id` int(11) DEFAULT NULL,
        `ign` varchar(150) DEFAULT NULL,
        `real_name` varchar(150) DEFAULT NULL,
        `role` varchar(150) DEFAULT NULL,
        `country` varchar(100) DEFAULT 'India',
        `join_date` date DEFAULT NULL,
        `earnings` decimal(15,2) DEFAULT 0.00,
        `achievements` text DEFAULT NULL,
        `banner_image` varchar(500) DEFAULT NULL,
        `profile_image` varchar(500) DEFAULT NULL,
        `social_links` text DEFAULT NULL,
        `biography` text DEFAULT NULL,
        `slug` varchar(150) NOT NULL UNIQUE,
        `status` enum('Active','Inactive','Substitute','Former') DEFAULT 'Active',
        `experience` varchar(100) DEFAULT NULL,
        `description` text DEFAULT NULL,
        `is_igl` tinyint(1) DEFAULT 0,
        `sort_order` int(11) DEFAULT 0,
        `liquipedia_url` varchar(500) DEFAULT NULL,
        `previous_teams` varchar(300) DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `fk_members_game_titles` (`game_title_id`),
        CONSTRAINT `fk_members_game_titles` FOREIGN KEY (`game_title_id`) REFERENCES `game_titles` (`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
    echo "✓ Table 'members' created/verified.\n";

    // Re-enable foreign key checks
    $db->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // 3. Seed Default Game Titles
    $default_titles = [
        ['name' => 'Free Fire MAX', 'slug' => 'free-fire-max', 'description' => 'Elite squads dominating Free Fire MAX battlegrounds.'],
        ['name' => 'BGMI', 'slug' => 'bgmi', 'description' => 'Battlegrounds Mobile India division.'],
        ['name' => 'MOBA', 'slug' => 'moba', 'description' => 'Multiplayer Online Battle Arena division.'],
        ['name' => 'Future Titles', 'slug' => 'future-titles', 'description' => 'Upcoming competitive gaming titles.']
    ];

    $title_check = $db->query("SELECT COUNT(*) FROM game_titles")->fetchColumn();
    if ($title_check == 0) {
        $insert_title = $db->prepare("INSERT INTO game_titles (name, slug, description, status) VALUES (?, ?, ?, 'Enabled')");
        foreach ($default_titles as $title) {
            $insert_title->execute([$title['name'], $title['slug'], $title['description']]);
        }
        echo "✓ Default game titles seeded.\n";
    }

    // Get mapping of game title names to their IDs
    $titles_map = $db->query("SELECT id, name FROM game_titles")->fetchAll(PDO::FETCH_KEY_PAIR);
    $titles_ids = array_flip($titles_map);

    // 4. Migrate players -> members
    $players_table_exists = $db->query("SHOW TABLES LIKE 'players'")->rowCount() > 0;
    if ($players_table_exists) {
        $players = $db->query("SELECT * FROM players")->fetchAll();
        $insert_member = $db->prepare("INSERT INTO members (
            id, category, game_title_id, ign, real_name, role, country, join_date, 
            achievements, banner_image, profile_image, biography, slug, status, 
            experience, description, is_igl, sort_order, liquipedia_url, previous_teams, created_at, earnings, social_links
        ) VALUES (
            ?, 'Player', ?, ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?, ?, ?, ?, ?
        )");

        foreach ($players as $p) {
            // Fetch total earnings from stats if exists
            $earnings = 0.00;
            $stats_table_exists = $db->query("SHOW TABLES LIKE 'player_statistics'")->rowCount() > 0;
            if ($stats_table_exists) {
                $stmt = $db->prepare("SELECT total_earnings FROM player_statistics WHERE player_id = ?");
                $stmt->execute([$p['id']]);
                $earnings = $stmt->fetchColumn() ?: 0.00;
            }

            // Fetch social links from player_social_links if exists
            $socials = ['youtube' => '', 'instagram' => '', 'twitter' => '', 'facebook' => '', 'discord' => ''];
            $socials_table_exists = $db->query("SHOW TABLES LIKE 'player_social_links'")->rowCount() > 0;
            if ($socials_table_exists) {
                $stmt = $db->prepare("SELECT * FROM player_social_links WHERE player_id = ?");
                $stmt->execute([$p['id']]);
                $s_data = $stmt->fetch();
                if ($s_data) {
                    $socials = [
                        'youtube' => $s_data['youtube'] ?? '',
                        'instagram' => $s_data['instagram'] ?? '',
                        'twitter' => $s_data['twitter'] ?? '',
                        'facebook' => $s_data['facebook'] ?? '',
                        'discord' => $s_data['discord'] ?? ''
                    ];
                }
            }

            // Map division string to game_title_id
            $game_title_id = $titles_ids[$p['division']] ?? $titles_ids['Free Fire MAX'] ?? null;

            $insert_member->execute([
                $p['id'],
                $game_title_id,
                $p['game_tag'],
                $p['real_name'],
                $p['role'],
                $p['country'],
                $p['join_date'],
                $p['achievements'],
                $p['cover_banner'],
                $p['image_url'],
                $p['biography'],
                $p['slug'],
                $p['status'],
                $p['experience'],
                $p['description'],
                $p['is_igl'],
                $p['sort_order'],
                $p['liquipedia_url'],
                $p['previous_teams'],
                $p['created_at'],
                $earnings,
                json_encode($socials)
            ]);
        }
        echo "✓ Migrated " . count($players) . " players to members.\n";
    }

    // 5. Migrate creators -> members
    $creators_table_exists = $db->query("SHOW TABLES LIKE 'creators'")->rowCount() > 0;
    if ($creators_table_exists) {
        $creators = $db->query("SELECT * FROM creators")->fetchAll();
        $insert_creator = $db->prepare("INSERT INTO members (
            category, ign, real_name, role, description, profile_image, 
            biography, slug, sort_order, created_at, social_links
        ) VALUES (
            'Content Crew', ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?
        )");

        foreach ($creators as $c) {
            $socials = [
                'youtube' => $c['youtube_url'] ?? '',
                'instagram' => $c['instagram_url'] ?? '',
                'twitter' => $c['twitter_url'] ?? '',
                'facebook' => '',
                'discord' => ''
            ];

            // De-duplicate slug check
            $slug = $c['slug'];
            $check_slug = $db->prepare("SELECT COUNT(*) FROM members WHERE slug = ?");
            $check_slug->execute([$slug]);
            if ($check_slug->fetchColumn() > 0) {
                $slug .= '-crew';
            }

            $insert_creator->execute([
                $c['game_tag'] ?? $c['name'],
                $c['name'],
                $c['role'] ?? 'Content Creator',
                $c['speciality'] ?? '',
                $c['image_url'],
                $c['bio'],
                $slug,
                $c['sort_order'],
                $c['created_at'],
                json_encode($socials)
            ]);
        }
        echo "✓ Migrated " . count($creators) . " creators to members.\n";
    }

    // 6. Migrate staff -> members
    $staff_table_exists = $db->query("SHOW TABLES LIKE 'staff'")->rowCount() > 0;
    if ($staff_table_exists) {
        $staff = $db->query("SELECT * FROM staff")->fetchAll();
        $insert_staff = $db->prepare("INSERT INTO members (
            category, ign, real_name, role, profile_image, 
            biography, slug, sort_order, created_at, social_links
        ) VALUES (
            'Command Center', ?, ?, ?, ?, 
            ?, ?, ?, ?, ?
        )");

        foreach ($staff as $s) {
            $socials = [
                'youtube' => '',
                'instagram' => $s['social_instagram'] ?? '',
                'twitter' => $s['social_twitter'] ?? '',
                'facebook' => '',
                'discord' => ''
            ];

            // De-duplicate slug check
            $slug = $s['slug'];
            $check_slug = $db->prepare("SELECT COUNT(*) FROM members WHERE slug = ?");
            $check_slug->execute([$slug]);
            if ($check_slug->fetchColumn() > 0) {
                $slug .= '-staff';
            }

            $insert_staff->execute([
                $s['game_tag'] ?? $s['name'],
                $s['name'],
                $s['role'] ?? 'Staff Member',
                $s['image_url'],
                $s['bio'],
                $slug,
                $s['sort_order'],
                $s['created_at'],
                json_encode($socials)
            ]);
        }
        echo "✓ Migrated " . count($staff) . " staff to members.\n";
    }

    // 7. Redirect foreign key constraints of player child tables from 'players' to 'members'
    echo "Redirecting player child table foreign keys to 'members' table...\n";
    $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $child_tables = [
        'player_statistics',
        'player_achievements',
        'player_tournaments',
        'player_gallery',
        'player_social_links',
        'player_timeline'
    ];
    foreach ($child_tables as $table) {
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
            $db->exec("ALTER TABLE `$table` DROP FOREIGN KEY `$constraint`");
        }
        
        // Safely drop the new constraint if it already exists from a previous partial run
        try {
            $db->exec("ALTER TABLE `$table` DROP FOREIGN KEY `fk_{$table}_members`");
        } catch (PDOException $e) {
            // Ignore error if it doesn't exist
        }

        // Clean up orphaned records to prevent foreign key constraint violations
        $db->exec("DELETE FROM `$table` WHERE `player_id` NOT IN (SELECT `id` FROM `members`)");

        $db->exec("ALTER TABLE `$table` ADD CONSTRAINT `fk_{$table}_members` FOREIGN KEY (`player_id`) REFERENCES `members` (`id`) ON DELETE CASCADE");
    }
    $db->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "✓ Player child tables foreign keys redirected.\n";

    echo "✓ Database migration completed successfully!\n";
} catch (Exception $e) {
    die("Error during migration: " . $e->getMessage() . "\n");
}
