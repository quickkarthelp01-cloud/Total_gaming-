<?php
// news.php – Frontend News Listing & Single Article Viewer
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';

$slug = trim($_GET['slug'] ?? '');
$post = null;
$posts = [];
$error_msg = '';

try {
    $pdo = db();
    
    if (!empty($slug)) {
        // Fetch single post
        $stmt = $pdo->prepare("
            SELECT n.*, a.username as author_name 
            FROM news n 
            LEFT JOIN admins a ON n.author_id = a.id 
            WHERE n.slug = ? AND n.status = 'Published'
        ");
        $stmt->execute([$slug]);
        $post = $stmt->fetch();
        
        if (!$post) {
            $error_msg = "Article not found.";
        }
    } else {
        // Fetch all published posts
        $stmt = $pdo->query("
            SELECT n.*, a.username as author_name 
            FROM news n 
            LEFT JOIN admins a ON n.author_id = a.id 
            WHERE n.status = 'Published' 
            ORDER BY n.published_at DESC
        ");
        $posts = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $error_msg = "Failed to connect to the database.";
}

// Meta setup
if ($post) {
    $page = 'news';
    $page_title = htmlspecialchars($post['title']) . " – Total Gaming News";
    $page_description = htmlspecialchars($post['excerpt'] ?? substr(strip_tags($post['content']), 0, 150));
} else {
    $page = 'news';
    $page_title = "The Pirate Gazette – Total Gaming Esports News";
    $page_description = "Keep up with the latest tournament standings, drops, rosters, and news from Total Gaming Esports.";
}

include __DIR__ . '/includes/header.php';
?>

<?php if ($post): ?>
    <!-- ════════════════ SINGLE POST VIEW ════════════════ -->
    <?php
    $banner_title = $post['title'];
    $banner_tag = "PIRATE GAZETTE";
    $banner_desc = "Published on " . date('d M Y', strtotime($post['published_at'])) . " by " . htmlspecialchars($post['author_name']);
    $breadcrumbs = [
        "News" => BASE_URL . "/news",
        $post['title'] => ""
    ];
    include __DIR__ . '/includes/banner.php';
    ?>
    
    <section class="section" style="background: var(--black-2); padding: 60px 0;">
        <div class="container max-w-4xl">
            <a href="<?= BASE_URL ?>/news" class="inline-flex items-center gap-2 text-gold hover:underline text-sm font-bold mb-8 transition-colors">
                <i class="fas fa-arrow-left"></i> Back to News
            </a>
            
            <div class="glass-card overflow-hidden" style="border: 1px solid rgba(245, 197, 66, 0.15);" data-aos="fade-up">
                <?php if (!empty($post['image_url'])): ?>
                    <div style="width:100%; max-height:480px; overflow:hidden;">
                        <img src="<?= BASE_URL ?>/<?= htmlspecialchars($post['image_url']) ?>" alt="<?= htmlspecialchars($post['title']) ?>" style="width:100%; height:auto; object-fit:cover;">
                    </div>
                <?php endif; ?>
                
                <div style="padding: 40px;">
                    <!-- Author & Date strip -->
                    <div style="display:flex; gap:16px; align-items:center; font-size:0.8rem; color:var(--gray-mid); margin-bottom:24px; border-bottom:1px solid var(--black-5); padding-bottom:16px;">
                        <div><i class="fas fa-user text-gold mr-1"></i> By <?= htmlspecialchars($post['author_name']) ?></div>
                        <div style="width:1px; height:12px; background:var(--black-5);"></div>
                        <div><i class="fas fa-calendar-alt text-gold mr-1"></i> <?= date('d M Y', strtotime($post['published_at'])) ?></div>
                    </div>
                    
                    <!-- Content -->
                    <article style="color:var(--gray-mid); font-size:1.05rem; line-height:1.8;" class="prose prose-invert max-w-none">
                        <?= nl2br($post['content']) ?>
                    </article>
                </div>
            </div>
        </div>
    </section>

<?php else: ?>
    <!-- ════════════════ POSTS LIST VIEW ════════════════ -->
    <?php
    $banner_title = "THE PIRATE GAZETTE";
    $banner_tag = "NEWS & UPDATES";
    $banner_desc = "Keep up with the latest tournament standings, drops, rosters, and news from Total Gaming Esports.";
    $breadcrumbs = ["News" => ""];
    include __DIR__ . '/includes/banner.php';
    ?>

    <section class="section" style="background: var(--black-2); padding: 80px 0;">
        <div class="container">
            <?php if (!empty($error_msg)): ?>
                <div class="p-6 bg-red-900/20 border border-red-500/30 text-red-400 text-sm rounded-lg max-w-xl mx-auto text-center">
                    <i class="fas fa-circle-exclamation mr-2"></i> <?= htmlspecialchars($error_msg) ?>
                </div>
            <?php elseif (empty($posts)): ?>
                <div class="text-center py-12" data-aos="fade-up">
                    <i class="fas fa-newspaper text-gold" style="font-size: 4rem; opacity: 0.3; margin-bottom: 20px;"></i>
                    <h3 style="font-family:'Bebas Neue',sans-serif; font-size: 1.8rem; letter-spacing:1px;" class="text-white">NO NEWS FOUND</h3>
                    <p style="color: var(--gray-mid); font-size:0.95rem; margin-top:8px;">Check back later for exciting announcements and matches.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <?php foreach ($posts as $post_item): ?>
                        <div class="glass-card flex flex-col h-full overflow-hidden hover:-translate-y-1 transition-transform duration-300" style="border: 1px solid var(--black-5);" data-aos="fade-up">
                            <!-- Image Wrap -->
                            <div style="position:relative; aspect-ratio:1.6; overflow:hidden; background: #111;">
                                <?php if (!empty($post_item['image_url'])): ?>
                                    <img src="<?= BASE_URL ?>/<?= htmlspecialchars($post_item['image_url']) ?>" alt="<?= htmlspecialchars($post_item['title']) ?>" style="width:100%; height:100%; object-fit:cover;">
                                <?php else: ?>
                                    <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; color: var(--gold); opacity: 0.15; font-size: 4rem;">
                                        <i class="fas fa-newspaper"></i>
                                    </div>
                                <?php endif; ?>
                                <div style="position:absolute; top:12px; left:12px; background:var(--gold); color:#000; font-size:0.7rem; font-weight:800; padding:4px 10px; border-radius:4px; text-transform:uppercase; letter-spacing:1px;">
                                    NEWS
                                </div>
                            </div>
                            
                            <!-- Card Body -->
                            <div style="padding: 24px;" class="flex-1 flex flex-col justify-between">
                                <div>
                                    <span style="font-size: 0.75rem; color:var(--gray-dark); display:block; margin-bottom:8px;">
                                        <i class="fas fa-calendar-alt mr-1"></i> <?= date('d M Y', strtotime($post_item['published_at'])) ?>
                                    </span>
                                    <h3 style="font-family:'Bebas Neue',sans-serif; font-size:1.6rem; letter-spacing:1px; line-height:1.2; margin-bottom:12px;" class="text-white hover:text-gold transition-colors">
                                        <a href="<?= BASE_URL ?>/news/<?= $post_item['slug'] ?>"><?= htmlspecialchars($post_item['title']) ?></a>
                                    </h3>
                                    <p style="color:var(--gray-mid); font-size:0.875rem; line-height:1.6; margin-bottom:16px;">
                                        <?= htmlspecialchars($post_item['excerpt'] ?: substr(strip_tags($post_item['content']), 0, 100) . '...') ?>
                                    </p>
                                </div>
                                
                                <a href="<?= BASE_URL ?>/news/<?= $post_item['slug'] ?>" class="btn btn-outline btn-full text-center" style="font-size: 0.8rem; padding: 10px;">
                                    Read Article <i class="fas fa-arrow-right ml-2" style="font-size:0.75rem;"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
