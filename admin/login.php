<?php
// admin/login.php – Administrator Login Screen

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($identity) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        try {
            $db = db();
            // Fetch admin with their role name
            $stmt = $db->prepare("
                SELECT a.*, r.name as role_name 
                FROM admins a 
                JOIN roles r ON a.role_id = r.id 
                WHERE (a.username = ? OR a.email = ?) AND a.status = 'Active'
            ");
            $stmt->execute([$identity, $identity]);
            $admin = $stmt->fetch();
            
            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Fetch and cache permissions
                $perm_stmt = $db->prepare("
                    SELECT p.slug 
                    FROM permissions p
                    JOIN role_permissions rp ON p.id = rp.permission_id
                    WHERE rp.role_id = ?
                ");
                $perm_stmt->execute([$admin['role_id']]);
                $permissions = $perm_stmt->fetchAll(PDO::FETCH_COLUMN);
                
                // Store session variables
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_role_id'] = $admin['role_id'];
                $_SESSION['admin_role_name'] = $admin['role_name'];
                $_SESSION['admin_permissions'] = $permissions;
                
                // Update last login
                $update_stmt = $db->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
                $update_stmt->execute([$admin['id']]);
                
                // Log action
                require_once __DIR__ . '/includes/auth.php';
                log_activity('Login', 'Admin logged in successfully');
                
                header("Location: index.php");
                exit;
            } else {
                $error = "Invalid username/email or password, or account is disabled.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-black">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anchor Link | TG Admin Login</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/style.css">
    <!-- Tailwind CSS Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        gold: {
                            400: '#FAD05A',
                            500: '#F5C542',
                            600: '#D5A72B'
                        },
                        charcoal: {
                            900: '#0E0E10',
                            800: '#141416',
                            700: '#1A1A1E'
                        }
                    },
                    fontFamily: {
                        heading: ['Bebas Neue', 'sans-serif'],
                        body: ['Outfit', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: radial-gradient(circle at center, #18140B 0%, #000000 100%);
        }
        .gold-glow {
            box-shadow: 0 0 25px rgba(245, 197, 66, 0.15);
        }
        .gold-border-focus:focus {
            border-color: #F5C542;
            box-shadow: 0 0 0 2px rgba(245, 197, 66, 0.25);
        }
    </style>
</head>
<body class="bg-black text-white font-body">
    <?php
    $banner_title = "ADMIN LOGIN";
    $banner_tag = "COMMAND CENTER";
    $banner_desc = "Board the Black Fleet Command Center. Authorized personnel only.";
    $breadcrumbs = ["Admin Login" => ""];
    include __DIR__ . '/../includes/banner.php';
    ?>
    <div class="flex items-center justify-center py-12 px-4">
        <div class="w-full max-w-md">
        <!-- Logo Header -->
        <div class="text-center mb-8">
            <div class="inline-flex p-3 bg-black/40 border border-gold-500/20 rounded-full mb-4 gold-glow">
                <?= tg_logo('h-16 w-16 object-contain') ?>
            </div>
            <h1 class="text-4xl font-heading text-white tracking-widest">THE BLACK FLEET</h1>
            <p class="text-xs text-gold-500 tracking-widest font-semibold uppercase mt-1">Command Center Admin Login</p>
        </div>

        <!-- Login Card -->
        <div class="bg-charcoal-800/80 backdrop-blur-md border border-gold-500/20 rounded-2xl p-8 gold-glow">
            <?php if (!empty($error)): ?>
                <div class="bg-red-500/10 border border-red-500/30 text-red-400 text-sm rounded-lg p-4 mb-6 flex items-start gap-3">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-6">
                <!-- Identity Input -->
                <div>
                    <label for="identity" class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Username or Email</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-500">
                            <i class="fa-solid fa-user"></i>
                        </span>
                        <input type="text" id="identity" name="identity" required
                            class="w-full pl-10 pr-4 py-3 bg-charcoal-900 border border-gray-700/50 rounded-xl text-white placeholder-gray-500 focus:outline-none gold-border-focus transition-all duration-200"
                            placeholder="Enter username or email">
                    </div>
                </div>

                <!-- Password Input -->
                <div>
                    <div class="flex justify-between items-center mb-2">
                        <label for="password" class="block text-xs font-semibold text-gray-400 uppercase tracking-wider">Password</label>
                    </div>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-500">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input type="password" id="password" name="password" required
                            class="w-full pl-10 pr-4 py-3 bg-charcoal-900 border border-gray-700/50 rounded-xl text-white placeholder-gray-500 focus:outline-none gold-border-focus transition-all duration-200"
                            placeholder="••••••••">
                    </div>
                </div>

                <!-- Action Button -->
                <button type="submit"
                    class="w-full bg-gradient-to-r from-gold-600 to-gold-500 hover:from-gold-500 hover:to-gold-400 text-black font-semibold py-3.5 px-4 rounded-xl shadow-lg transition-all duration-200 transform hover:-translate-y-0.5 active:translate-y-0 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-anchor"></i>
                    <span>BOARD THE SHIP</span>
                </button>
            </form>
        </div>

        <!-- Back Link -->
        <div class="text-center mt-6">
            <a href="<?= BASE_URL ?>/" class="text-xs text-gray-500 hover:text-gold-500 transition-colors duration-200">
                <i class="fa-solid fa-arrow-left-long mr-2"></i>Return to Public Headquarters
            </a>
        </div>
        </div>
    </div>
</body>
</html>
