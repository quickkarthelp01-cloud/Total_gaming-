<?php
// admin/dashboard.php – Administrator Dashboard

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';

try {
    $db = db();
    
    // Fetch stats
    $revenue_stmt = $db->query("SELECT SUM(total) as total FROM orders WHERE payment_status = 'Paid'");
    $total_revenue = (float)($revenue_stmt->fetch()['total'] ?? 0);
    
    $players_stmt = $db->query("SELECT COUNT(*) as count FROM members WHERE category = 'Player' AND status = 'Active'");
    $active_players = (int)($players_stmt->fetch()['count'] ?? 0);
    
    $partners_stmt = $db->query("SELECT COUNT(*) as count FROM partners WHERE is_active = 1");
    $active_partners = (int)($partners_stmt->fetch()['count'] ?? 0);
    
    $products_stmt = $db->query("SELECT COUNT(*) as count FROM products WHERE is_active = 1");
    $active_products = (int)($products_stmt->fetch()['count'] ?? 0);
    
    // Fetch Recent Orders (Limit 5)
    $orders_stmt = $db->query("
        SELECT * FROM orders 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $recent_orders = $orders_stmt->fetchAll();
    
    // Fetch Recent Activity Logs (Limit 5)
    $logs_stmt = $db->query("
        SELECT l.*, a.username 
        FROM activity_logs l
        LEFT JOIN admins a ON l.admin_id = a.id
        ORDER BY l.created_at DESC 
        LIMIT 5
    ");
    $recent_logs = $logs_stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Dashboard Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">COMMAND CENTER</h1>
            <p class="text-xs text-gray-400">Roster, Merch, and Portal Management Operations.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="h-2 w-2 rounded-full bg-green-500 animate-ping"></span>
            <span class="text-xs text-green-400 font-semibold uppercase tracking-wider">All Systems Operational</span>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Revenue Card -->
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-5 relative overflow-hidden group hover:border-gold-500/30 transition-all duration-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Total Sales Revenue</p>
                    <h3 class="text-2xl font-bold text-white mt-1">₹<?= number_format($total_revenue, 2) ?></h3>
                </div>
                <div class="p-3 bg-gold-500/10 border border-gold-500/20 text-gold-500 rounded-lg group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-indian-rupee-sign text-lg"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-[10px] text-gray-500">
                <i class="fa-solid fa-arrow-up text-green-400 mr-1.5"></i>
                <span class="text-green-400 font-semibold mr-1.5">+12.4%</span>
                <span>from last week</span>
            </div>
        </div>

        <!-- Roster Card -->
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-5 relative overflow-hidden group hover:border-gold-500/30 transition-all duration-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Active Fleet Rosters</p>
                    <h3 class="text-2xl font-bold text-white mt-1"><?= $active_players ?> Players</h3>
                </div>
                <div class="p-3 bg-gold-500/10 border border-gold-500/20 text-gold-500 rounded-lg group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-gamepad text-lg"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-[10px] text-gray-500">
                <i class="fa-solid fa-shield-halved text-gold-500 mr-1.5"></i>
                <span>Free Fire MAX Competitive Division</span>
            </div>
        </div>

        <!-- Partners Card -->
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-5 relative overflow-hidden group hover:border-gold-500/30 transition-all duration-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Fleet Alliances</p>
                    <h3 class="text-2xl font-bold text-white mt-1"><?= $active_partners ?> Sponsors</h3>
                </div>
                <div class="p-3 bg-gold-500/10 border border-gold-500/20 text-gold-500 rounded-lg group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-handshake text-lg"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-[10px] text-gray-500">
                <i class="fa-solid fa-circle-check text-green-400 mr-1.5"></i>
                <span>iQOO Title Sponsor active</span>
            </div>
        </div>

        <!-- Catalog Card -->
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-5 relative overflow-hidden group hover:border-gold-500/30 transition-all duration-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Captain's Catalog</p>
                    <h3 class="text-2xl font-bold text-white mt-1"><?= $active_products ?> Products</h3>
                </div>
                <div class="p-3 bg-gold-500/10 border border-gold-500/20 text-gold-500 rounded-lg group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-shirt text-lg"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-[10px] text-gray-500">
                <i class="fa-solid fa-truck text-gray-400 mr-1.5"></i>
                <span>In-Stock Merch and Jerseys</span>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Sales & Traffic Trend (Left) -->
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-5 lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-white uppercase tracking-wider">Fleet Sales &amp; Traffic Trends</h3>
                <span class="text-xs text-gray-400">Last 7 Days</span>
            </div>
            <div class="h-80 w-full relative">
                <canvas id="salesTrafficChart"></canvas>
            </div>
        </div>

        <!-- Roster and Contacts Split (Right) -->
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-white uppercase tracking-wider">Roster Divisions</h3>
                <span class="text-xs text-gray-400"> Roster Split</span>
            </div>
            <div class="h-80 w-full relative flex items-center justify-center">
                <canvas id="rosterChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Bottom Tables Section -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent Orders Table (Left) -->
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-5 lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-white uppercase tracking-wider">Recent Orders</h3>
                <a href="orders.php" class="text-xs text-gold-500 font-bold hover:underline">View All Orders</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-700/50">
                            <th class="py-3 px-4 text-xs font-semibold text-gold-500 uppercase tracking-wider">Order No.</th>
                            <th class="py-3 px-4 text-xs font-semibold text-gold-500 uppercase tracking-wider">Customer</th>
                            <th class="py-3 px-4 text-xs font-semibold text-gold-500 uppercase tracking-wider">Total</th>
                            <th class="py-3 px-4 text-xs font-semibold text-gold-500 uppercase tracking-wider">Payment</th>
                            <th class="py-3 px-4 text-xs font-semibold text-gold-500 uppercase tracking-wider">Order Status</th>
                            <th class="py-3 px-4 text-xs font-semibold text-gold-500 uppercase tracking-wider text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800/40">
                        <?php if (empty($recent_orders)): ?>
                            <tr>
                                <td colspan="6" class="py-6 text-center text-gray-500 text-sm">No orders recorded yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_orders as $ord): ?>
                                <tr>
                                    <td class="py-3.5 px-4 text-sm font-semibold text-white"><?= htmlspecialchars($ord['order_number']) ?></td>
                                    <td class="py-3.5 px-4 text-sm text-gray-300"><?= htmlspecialchars($ord['customer_name']) ?></td>
                                    <td class="py-3.5 px-4 text-sm font-semibold text-white">₹<?= number_format($ord['total'], 2) ?></td>
                                    <td class="py-3.5 px-4 text-xs">
                                        <span class="inline-block px-2 py-0.5 rounded font-semibold uppercase tracking-wider <?= ($ord['payment_status'] === 'Paid') ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20' ?>">
                                            <?= htmlspecialchars($ord['payment_status']) ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs">
                                        <span class="inline-block px-2 py-0.5 rounded font-semibold uppercase tracking-wider <?= ($ord['order_status'] === 'Delivered') ? 'bg-green-500/10 text-green-400 border border-green-500/20' : (($ord['order_status'] === 'Processing' || $ord['order_status'] === 'Shipped') ? 'bg-blue-500/10 text-blue-400 border border-blue-500/20' : 'bg-gray-500/10 text-gray-400 border border-gray-500/20') ?>">
                                            <?= htmlspecialchars($ord['order_status']) ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <a href="orders.php?id=<?= $ord['id'] ?>" class="text-xs text-gold-500 font-bold bg-gold-500/10 border border-gold-500/20 px-2 py-1 rounded hover:bg-gold-500 hover:text-black transition-colors">
                                            Manage
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Audit Log Panel (Right) -->
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-white uppercase tracking-wider">Audit Log</h3>
                <a href="logs.php" class="text-xs text-gold-500 font-bold hover:underline">View Logs</a>
            </div>
            <div class="space-y-4">
                <?php if (empty($recent_logs)): ?>
                    <div class="text-center py-6 text-gray-500 text-sm">No activity logged yet.</div>
                <?php else: ?>
                    <?php foreach ($recent_logs as $log): ?>
                        <div class="flex gap-3 text-xs border-b border-gray-800/40 pb-3 last:border-b-0 last:pb-0">
                            <div class="h-6 w-6 rounded bg-charcoal-700 text-gold-500 flex items-center justify-center border border-gold-500/10 shrink-0 font-semibold uppercase">
                                <?= strtoupper(substr($log['username'] ?? 'S', 0, 1)) ?>
                            </div>
                            <div class="overflow-hidden">
                                <p class="text-gray-300"><span class="font-semibold text-white"><?= htmlspecialchars($log['username'] ?? 'System') ?></span> - <?= htmlspecialchars($log['action']) ?></p>
                                <p class="text-[10px] text-gray-500 mt-0.5 truncate"><?= htmlspecialchars($log['details'] ?? '') ?></p>
                                <span class="text-[9px] text-gray-600 block mt-1"><?= date('M d, H:i', strtotime($log['created_at'])) ?> | IP: <?= htmlspecialchars($log['ip_address']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Chart Script -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Fetch Chart Data from API
    fetch("api/chart-data.php")
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                console.error(data.error);
                return;
            }
            
            // 1. Sales & Traffic Trend (Double Axis Chart)
            const ctxSales = document.getElementById("salesTrafficChart").getContext("2d");
            new Chart(ctxSales, {
                type: "line",
                data: {
                    labels: data.sales.labels,
                    datasets: [
                        {
                            label: "Revenue (INR)",
                            data: data.sales.revenue,
                            borderColor: "#F5C542",
                            backgroundColor: "rgba(245, 197, 66, 0.05)",
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            yAxisID: "y"
                        },
                        {
                            label: "Web Traffic (Visitors)",
                            data: data.traffic.visitors,
                            borderColor: "rgba(156, 163, 175, 0.4)",
                            backgroundColor: "transparent",
                            borderWidth: 2,
                            borderDash: [5, 5],
                            fill: false,
                            tension: 0.3,
                            yAxisID: "y1"
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: { color: "#e5e7eb" }
                        }
                    },
                    scales: {
                        x: {
                            grid: { color: "rgba(75, 85, 99, 0.15)" },
                            ticks: { color: "#9ca3af" }
                        },
                        y: {
                            position: "left",
                            grid: { color: "rgba(75, 85, 99, 0.15)" },
                            ticks: { color: "#9ca3af" }
                        },
                        y1: {
                            position: "right",
                            grid: { drawOnChartArea: false },
                            ticks: { color: "#9ca3af" }
                        }
                    }
                }
            });
            
            // 2. Roster Distribution Doughnut Chart
            const ctxRoster = document.getElementById("rosterChart").getContext("2d");
            new Chart(ctxRoster, {
                type: "doughnut",
                data: {
                    labels: data.rosters.labels,
                    datasets: [{
                        data: data.rosters.counts,
                        backgroundColor: [
                            "#F5C542", // Gold
                            "#3b82f6", // Blue
                            "#8b5cf6", // Purple
                            "#10b981", // Emerald
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: "bottom",
                            labels: { color: "#e5e7eb", boxWidth: 12 }
                        }
                    },
                    cutout: "70%"
                }
            });
        });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
