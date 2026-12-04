<?php
// setup/top_fans_install.php – Top Fans Database Installer & Seeder
// Run this file by visiting http://localhost/TG/setup/top_fans_install.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site.php';

try {
    $pdo = db();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<h1>TG Esports – Top Fans Expanded Setup</h1>";
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$log = [];

function runSQL(PDO $pdo, string $sql, string $label): void {
    global $log;
    try {
        $pdo->exec($sql);
        $log[] = "✅ $label";
    } catch (PDOException $e) {
        $log[] = "❌ $label: " . $e->getMessage();
    }
}

// Drop existing tables for clean recreate
runSQL($pdo, "SET FOREIGN_KEY_CHECKS = 0", "Disable foreign key checks");
runSQL($pdo, "DROP TABLE IF EXISTS `game_scores`", "Drop `game_scores` table");
runSQL($pdo, "DROP TABLE IF EXISTS `leaderboards`", "Drop `leaderboards` table");
runSQL($pdo, "DROP TABLE IF EXISTS `fan_user_achievements`", "Drop `fan_user_achievements` table");
runSQL($pdo, "DROP TABLE IF EXISTS `fan_users`", "Drop `fan_users` table");
runSQL($pdo, "DROP TABLE IF EXISTS `games`", "Drop `games` table");
runSQL($pdo, "DROP TABLE IF EXISTS `fan_achievements`", "Drop `fan_achievements` table");
runSQL($pdo, "SET FOREIGN_KEY_CHECKS = 1", "Enable foreign key checks");

// 1. Create games table
runSQL($pdo, "CREATE TABLE `games` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(150) NOT NULL UNIQUE,
    `status` ENUM('Enabled','Disabled') DEFAULT 'Enabled',
    `thumbnail` VARCHAR(500) DEFAULT NULL,
    `difficulty` VARCHAR(50) DEFAULT 'Medium',
    `time_limit` INT DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Create `games` table");

// 2. Create fan_users table
runSQL($pdo, "CREATE TABLE `fan_users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `fan_uuid` VARCHAR(100) NOT NULL UNIQUE,
    `display_name` VARCHAR(150) NOT NULL,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `email` VARCHAR(150) DEFAULT NULL,
    `country` VARCHAR(100) DEFAULT 'India',
    `avatar` VARCHAR(255) DEFAULT 'ninja',
    `level` INT DEFAULT 1,
    `xp` INT DEFAULT 0,
    `coins` INT DEFAULT 0,
    `highest_score` INT DEFAULT 0,
    `favorite_game` VARCHAR(150) DEFAULT NULL,
    `status` ENUM('Active','Banned') DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Create `fan_users` table");

// 3. Create game_scores table
runSQL($pdo, "CREATE TABLE `game_scores` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `game_id` INT NOT NULL,
    `score` INT NOT NULL,
    `accuracy` DECIMAL(5,2) DEFAULT NULL,
    `combo` INT DEFAULT 0,
    `time_taken` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `fan_users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`game_id`) REFERENCES `games`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Create `game_scores` table");

// 4. Create leaderboards table
runSQL($pdo, "CREATE TABLE `leaderboards` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `game_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `best_score` INT NOT NULL,
    `rank` INT DEFAULT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`game_id`) REFERENCES `games`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `fan_users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `idx_game_user` (`game_id`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Create `leaderboards` table");

// 5. Create fan_achievements table
runSQL($pdo, "CREATE TABLE `fan_achievements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL UNIQUE,
    `icon` VARCHAR(255) DEFAULT NULL,
    `description` TEXT NOT NULL,
    `condition` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Create `fan_achievements` table");

// 6. Create fan_user_achievements table
runSQL($pdo, "CREATE TABLE `fan_user_achievements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `achievement_id` INT NOT NULL,
    `earned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `fan_users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`achievement_id`) REFERENCES `fan_achievements`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `idx_user_ach` (`user_id`, `achievement_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "Create `fan_user_achievements` table");

// 7. Inject Permission `manage_top_fans`
try {
    $stmt = $pdo->prepare("SELECT id FROM permissions WHERE slug = 'manage_top_fans' LIMIT 1");
    $stmt->execute();
    $pid = $stmt->fetchColumn();
    if (!$pid) {
        $pdo->exec("INSERT INTO permissions (name, slug) VALUES ('Manage Top Fans', 'manage_top_fans')");
        $pid = $pdo->lastInsertId();
        $log[] = "✅ Registered permission 'manage_top_fans'";
    } else {
        $log[] = "ℹ️ Permission 'manage_top_fans' already exists";
    }

    // Assign to Super Admin role
    $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = 'Super Admin' LIMIT 1");
    $stmt->execute();
    $rid = $stmt->fetchColumn();
    if ($rid && $pid) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM role_permissions WHERE role_id = ? AND permission_id = ?");
        $stmt->execute([$rid, $pid]);
        if ($stmt->fetchColumn() == 0) {
            $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)")->execute([$rid, $pid]);
            $log[] = "✅ Assigned 'manage_top_fans' permission to Super Admin role";
        }
    }
} catch (PDOException $e) {
    $log[] = "❌ Permission installation failed: " . $e->getMessage();
}

// 8. Seed Games
$default_games = [
    [
        'name' => 'Snake',
        'slug' => 'snake',
        'difficulty' => 'Easy',
        'time_limit' => null,
        'description' => 'Classic snake game with TG styling. Eat food, grow your snake, and survive. Watch out for the borders and your own tail!',
        'thumbnail' => 'assets/images/games/snake.png'
    ],
    [
        'name' => 'Tic Tac Toe',
        'slug' => 'tictactoe',
        'difficulty' => 'Easy',
        'time_limit' => null,
        'description' => 'Play the ultimate game of X and O. Face off against our local AI (Easy, Medium, or Hard) or challenge your friend in a local PvP match.',
        'thumbnail' => 'assets/images/games/tictactoe.png'
    ],
    [
        'name' => 'Aim Challenge',
        'slug' => 'aim',
        'difficulty' => 'Medium',
        'time_limit' => 30,
        'description' => 'Click the moving targets as fast and accurately as possible before the timer runs out. Golden targets award extra points!',
        'thumbnail' => 'assets/images/games/aim.png'
    ],
    [
        'name' => 'Reflex Test',
        'slug' => 'reflex',
        'difficulty' => 'Hard',
        'time_limit' => null,
        'description' => 'Wait for the screen to turn green and click instantly. Measure your response speed in milliseconds and see if you have lightning-fast reflexes!',
        'thumbnail' => 'assets/images/games/reflex.png'
    ],
    [
        'name' => 'Memory Match',
        'slug' => 'memory',
        'difficulty' => 'Medium',
        'time_limit' => 60,
        'description' => 'Flip cards and find matching pairs of gaming items. Clear the board in the fewest moves and fastest time possible.',
        'thumbnail' => 'assets/images/games/memory.png'
    ]
];

foreach ($default_games as $g) {
    try {
        $stmt = $pdo->prepare("INSERT INTO games (name, slug, difficulty, time_limit, description, thumbnail) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$g['name'], $g['slug'], $g['difficulty'], $g['time_limit'], $g['description'], $g['thumbnail']]);
        $log[] = "✅ Seeded game '{$g['name']}'";
    } catch (PDOException $e) {
        $log[] = "❌ Seeding game '{$g['name']}' failed: " . $e->getMessage();
    }
}

// 9. Seed Achievements
$default_achievements = [
    [
        'title' => '🥉 First Game',
        'icon' => 'fa-solid fa-gamepad text-amber-600',
        'description' => 'Complete your first match on any game.',
        'condition' => 'first_game'
    ],
    [
        'title' => '🥈 First Win',
        'icon' => 'fa-solid fa-trophy text-slate-400',
        'description' => 'Win your first match against AI in Tic Tac Toe.',
        'condition' => 'first_win'
    ],
    [
        'title' => '🐍 Snake Master',
        'icon' => 'fa-solid fa-crown text-yellow-500',
        'description' => 'Grow your snake to a length of 25 in Snake Challenge.',
        'condition' => 'snake_length_25'
    ],
    [
        'title' => '⚡ Reflex King',
        'icon' => 'fa-solid fa-bolt text-purple-500',
        'description' => 'Record a reaction time under 180ms in the Reflex Test.',
        'condition' => 'reflex_180'
    ],
    [
        'title' => '🧠 Memory Expert',
        'icon' => 'fa-solid fa-brain text-pink-500',
        'description' => 'Match all memory cards in under 30 seconds.',
        'condition' => 'memory_time_30'
    ],
    [
        'title' => '💯 1000 Club',
        'icon' => 'fa-solid fa-star text-blue-500',
        'description' => 'Reach 1,000+ points on any game.',
        'condition' => 'score_1000'
    ],
    [
        'title' => '🏆 Champion',
        'icon' => 'fa-solid fa-ranking-star text-gold-500',
        'description' => 'Reach a score of 2,000+ points on any game.',
        'condition' => 'score_2000'
    ],
    [
        'title' => '🔥 Daily Grinder',
        'icon' => 'fa-solid fa-fire text-red-500',
        'description' => 'Play a total of 5 mini-games or local multiplayer sessions.',
        'condition' => 'game_participation_5'
    ]
];

foreach ($default_achievements as $a) {
    try {
        $stmt = $pdo->prepare("INSERT INTO fan_achievements (title, icon, description, `condition`) VALUES (?, ?, ?, ?)");
        $stmt->execute([$a['title'], $a['icon'], $a['description'], $a['condition']]);
        $log[] = "✅ Seeded achievement badge '{$a['title']}'";
    } catch (PDOException $e) {
        $log[] = "❌ Seeding achievement '{$a['title']}' failed: " . $e->getMessage();
    }
}

echo "<ul>";
foreach ($log as $line) {
    echo "<li>$line</li>";
}
echo "</ul>";
echo "<h3>Database setup complete. You can close this window.</h3>";
