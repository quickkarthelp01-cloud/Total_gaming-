<?php
// api/player.php – Retrieve player details in JSON format
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site.php';

try {
    $pdo = db();
    
    // Check if slug is provided
    if (isset($_GET['slug']) && !empty(trim($_GET['slug']))) {
        $slug = trim($_GET['slug']);
        $stmt = $pdo->prepare("SELECT m.*, g.name as game_name, g.slug as game_slug, s.total_earnings, s.tournament_wins, s.mvp_awards, s.top_3_finishes, s.matches_played, s.kill_record, s.damage_record, s.championship_titles 
                             FROM members m 
                             LEFT JOIN game_titles g ON m.game_title_id = g.id
                             LEFT JOIN player_statistics s ON m.id = s.player_id 
                             WHERE m.slug = ? AND m.category = 'Player'");
        $stmt->execute([$slug]);
        $player = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($player) {
            // Map keys to match old player schema fields
            $player['game_tag'] = $player['ign'];
            $player['image_url'] = $player['profile_image'];
            $player['cover_banner'] = $player['banner_image'];
            $player['division'] = $player['game_name'];
            
            // Get achievements
            $stmt = $pdo->prepare("SELECT achievement_name, description FROM player_achievements WHERE player_id = ?");
            $stmt->execute([$player['id']]);
            $player['achievements_list'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get social links
            $socials = json_decode($player['social_links'] ?? '{}', true);
            if (empty($socials) || !isset($socials['youtube'])) {
                $stmt = $pdo->prepare("SELECT youtube, instagram, twitter, facebook, discord FROM player_social_links WHERE player_id = ?");
                $stmt->execute([$player['id']]);
                $socials = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
                    'youtube' => '', 'instagram' => '', 'twitter' => '', 'facebook' => '', 'discord' => ''
                ];
            }
            $player['social_links'] = $socials;
            
            // Get timeline milestones
            $stmt = $pdo->prepare("SELECT milestone_year, description FROM player_timeline WHERE player_id = ? ORDER BY milestone_year DESC, id DESC");
            $stmt->execute([$player['id']]);
            $player['timeline'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get tournaments
            $stmt = $pdo->prepare("SELECT tournament_name, tournament_date, placement, team_name, prize_money FROM player_tournaments WHERE player_id = ? ORDER BY tournament_date DESC");
            $stmt->execute([$player['id']]);
            $player['tournaments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Get gallery
            $stmt = $pdo->prepare("SELECT image_url FROM player_gallery WHERE player_id = ? ORDER BY id ASC");
            $stmt->execute([$player['id']]);
            $player['gallery'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

            echo json_encode(['success' => true, 'data' => $player]);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Player not found']);
        }
    } else {
        // Retrieve all players
        $division = $_GET['division'] ?? null;
        $status = $_GET['status'] ?? 'Active';
        
        $sql = "SELECT m.id, m.slug, m.ign as game_tag, m.real_name, m.role, m.country, m.status, g.name as division, m.profile_image as image_url, m.is_igl, m.sort_order 
                FROM members m 
                LEFT JOIN game_titles g ON m.game_title_id = g.id 
                WHERE m.category = 'Player'";
        $params = [];
        
        if ($division) {
            $sql .= " AND g.name = ?";
            $params[] = $division;
        }
        if ($status && $status !== 'all') {
            $sql .= " AND m.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY m.sort_order ASC, m.ign ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $players]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}
