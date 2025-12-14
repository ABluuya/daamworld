<?php
/**
 * Da.am World Admin - Dashboard
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$page_title = 'Dashboard';

// Get statistics
$stats = [
    'bookings_today' => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE DATE(created_at) = CURDATE()"),
    'bookings_pending' => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE status = 'pending'"),
    'bookings_month' => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())"),
    'bookings_last_month' => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE MONTH(created_at) = MONTH(CURDATE() - INTERVAL 1 MONTH) AND YEAR(created_at) = YEAR(CURDATE() - INTERVAL 1 MONTH)"),
    'total_tours' => db()->fetchColumn("SELECT COUNT(*) FROM tours WHERE is_active = 1"),
    'total_destinations' => db()->fetchColumn("SELECT COUNT(*) FROM destinations WHERE is_active = 1"),
    'total_users' => db()->fetchColumn("SELECT COUNT(*) FROM users"),
    'new_users_month' => db()->fetchColumn("SELECT COUNT(*) FROM users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())"),
    'revenue_today' => db()->fetchColumn("SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE DATE(created_at) = CURDATE() AND status IN ('confirmed', 'completed')"),
    'revenue_month' => db()->fetchColumn("SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND status IN ('confirmed', 'completed')"),
    'revenue_last_month' => db()->fetchColumn("SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE MONTH(created_at) = MONTH(CURDATE() - INTERVAL 1 MONTH) AND YEAR(created_at) = YEAR(CURDATE() - INTERVAL 1 MONTH) AND status IN ('confirmed', 'completed')"),
    'total_reviews' => db()->fetchColumn("SELECT COUNT(*) FROM reviews WHERE is_approved = 1"),
    'avg_rating' => db()->fetchColumn("SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE is_approved = 1"),
];

// Calculate percentage changes
$bookings_change = $stats['bookings_last_month'] > 0 ? round((($stats['bookings_month'] - $stats['bookings_last_month']) / $stats['bookings_last_month']) * 100) : 0;
$revenue_change = $stats['revenue_last_month'] > 0 ? round((($stats['revenue_month'] - $stats['revenue_last_month']) / $stats['revenue_last_month']) * 100) : 0;

// Monthly daily breakdown (last 30 days)
$daily_stats = db()->fetchAll(
    "SELECT 
        DATE(created_at) as date,
        COUNT(*) as bookings,
        COALESCE(SUM(CASE WHEN status IN ('confirmed', 'completed') THEN total_amount ELSE 0 END), 0) as revenue
     FROM bookings 
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     GROUP BY DATE(created_at)
     ORDER BY date ASC"
);

// Top tours this month
$top_tours = db()->fetchAll(
    "SELECT t.title, COUNT(b.id) as booking_count, COALESCE(SUM(b.total_amount), 0) as total_revenue
     FROM bookings b
     JOIN tours t ON b.tour_id = t.id
     WHERE b.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     GROUP BY t.id, t.title
     ORDER BY booking_count DESC
     LIMIT 5"
);

// Booking status breakdown this month
$status_breakdown = db()->fetchAll(
    "SELECT status, COUNT(*) as count
     FROM bookings
     WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())
     GROUP BY status"
);

// Recent bookings
$recent_bookings = db()->fetchAll(
    "SELECT b.*, t.title as tour_title 
     FROM bookings b 
     LEFT JOIN tours t ON b.tour_id = t.id 
     ORDER BY b.created_at DESC LIMIT 5"
);

// Recent activity
$recent_activity = db()->fetchAll(
    "SELECT a.*, u.name as user_name 
     FROM audit_logs a 
     LEFT JOIN users u ON a.user_id = u.id 
     ORDER BY a.created_at DESC LIMIT 10"
);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <div class="stat-card-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <?php if ($bookings_change != 0): ?>
            <div class="stat-card-change <?php echo $bookings_change >= 0 ? 'positive' : 'negative'; ?>">
                <i class="fas fa-arrow-<?php echo $bookings_change >= 0 ? 'up' : 'down'; ?>"></i> <?php echo abs($bookings_change); ?>%
            </div>
            <?php endif; ?>
        </div>
        <h3><?php echo $stats['bookings_month']; ?></h3>
        <p>Энэ сарын захиалга</p>
    </div>
    
    <div class="stat-card">
        <div class="stat-card-header">
            <div class="stat-card-icon success">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <?php if ($revenue_change != 0): ?>
            <div class="stat-card-change <?php echo $revenue_change >= 0 ? 'positive' : 'negative'; ?>">
                <i class="fas fa-arrow-<?php echo $revenue_change >= 0 ? 'up' : 'down'; ?>"></i> <?php echo abs($revenue_change); ?>%
            </div>
            <?php endif; ?>
        </div>
        <h3><?php echo formatMoney($stats['revenue_month']); ?></h3>
        <p>Энэ сарын орлого</p>
    </div>
    
    <div class="stat-card">
        <div class="stat-card-header">
            <div class="stat-card-icon info">
                <i class="fas fa-users"></i>
            </div>
            <?php if ($stats['new_users_month'] > 0): ?>
            <div class="stat-card-change positive">
                <i class="fas fa-plus"></i> <?php echo $stats['new_users_month']; ?> шинэ
            </div>
            <?php endif; ?>
        </div>
        <h3><?php echo $stats['total_users']; ?></h3>
        <p>Нийт хэрэглэгч</p>
    </div>
    
    <div class="stat-card">
        <div class="stat-card-header">
            <div class="stat-card-icon danger">
                <i class="fas fa-clock"></i>
            </div>
        </div>
        <h3><?php echo $stats['bookings_pending']; ?></h3>
        <p>Хүлээгдэж буй захиалга</p>
    </div>
</div>

<div class="grid" style="grid-template-columns: 2fr 1fr;">
    <!-- Recent Bookings -->
    <div class="data-table-container">
        <div class="data-table-header">
            <h3>Сүүлийн захиалгууд</h3>
            <a href="bookings.php" class="btn btn-sm btn-outline">Бүгдийг үзэх</a>
        </div>
        
        <table class="data-table">
            <thead>
                <tr>
                    <th>Код</th>
                    <th>Аялал</th>
                    <th>Зочин</th>
                    <th>Дүн</th>
                    <th>Төлөв</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_bookings as $booking): ?>
                    <tr>
                        <td><strong><?php echo $booking['booking_code']; ?></strong></td>
                        <td><?php echo sanitize($booking['tour_title']); ?></td>
                        <td><?php echo sanitize($booking['guest_name']); ?></td>
                        <td><?php echo formatMoney($booking['total_amount']); ?></td>
                        <td>
                            <?php
                            $statusClass = [
                                'pending' => 'warning',
                                'confirmed' => 'success',
                                'cancelled' => 'danger',
                                'refunded' => 'info',
                                'completed' => 'success'
                            ][$booking['status']] ?? 'info';
                            $statusText = [
                                'pending' => 'Хүлээгдэж буй',
                                'confirmed' => 'Баталгаажсан',
                                'cancelled' => 'Цуцалсан',
                                'refunded' => 'Буцаалт',
                                'completed' => 'Дууссан'
                            ][$booking['status']] ?? $booking['status'];
                            ?>
                            <span class="badge badge-<?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Recent Activity -->
    <div class="chart-card">
        <div class="chart-card-header">
            <h3>Сүүлийн үйлдлүүд</h3>
        </div>
        
        <ul class="activity-list">
            <?php foreach ($recent_activity as $activity): ?>
                <li class="activity-item">
                    <div class="activity-icon">
                        <?php
                        $icon = 'fas fa-info-circle';
                        if (strpos($activity['action'], 'login') !== false) $icon = 'fas fa-sign-in-alt';
                        elseif (strpos($activity['action'], 'create') !== false) $icon = 'fas fa-plus';
                        elseif (strpos($activity['action'], 'update') !== false) $icon = 'fas fa-edit';
                        elseif (strpos($activity['action'], 'delete') !== false) $icon = 'fas fa-trash';
                        ?>
                        <i class="<?php echo $icon; ?>"></i>
                    </div>
                    <div class="activity-content">
                        <p>
                            <strong><?php echo sanitize($activity['user_name'] ?? 'System'); ?></strong>
                            <?php echo sanitize($activity['action']); ?>
                            <?php if ($activity['model']): ?>
                                - <?php echo $activity['model']; ?> #<?php echo $activity['model_id']; ?>
                            <?php endif; ?>
                        </p>
                        <time><?php echo timeAgo($activity['created_at']); ?></time>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<!-- Monthly Stats -->
<div class="grid mt-4" style="grid-template-columns: 1fr 1fr;">
    <!-- Top Tours -->
    <div class="chart-card">
        <div class="chart-card-header">
            <h3><i class="fas fa-trophy" style="color: var(--primary);"></i> Шилдэг аяллууд (Сүүлийн 30 хоног)</h3>
        </div>
        <?php if (!empty($top_tours)): ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Аялал</th>
                    <th>Захиалга</th>
                    <th>Орлого</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($top_tours as $i => $tour): ?>
                <tr>
                    <td><strong><?php echo $i + 1; ?></strong></td>
                    <td><?php echo sanitize(mb_substr($tour['title'], 0, 30, 'UTF-8')); ?><?php echo mb_strlen($tour['title'], 'UTF-8') > 30 ? '...' : ''; ?></td>
                    <td><span class="badge badge-info"><?php echo $tour['booking_count']; ?></span></td>
                    <td><strong style="color: var(--success);"><?php echo formatMoney($tour['total_revenue']); ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div style="padding: 40px; text-align: center; color: var(--text-muted);">
            <i class="fas fa-inbox fa-3x"></i>
            <p style="margin-top: 10px;">Захиалга байхгүй байна</p>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Status Breakdown & Summary -->
    <div class="chart-card">
        <div class="chart-card-header">
            <h3><i class="fas fa-chart-pie" style="color: var(--primary);"></i> Энэ сарын дүн мэдээ</h3>
        </div>
        <div style="padding: 24px;">
            <!-- Status breakdown -->
            <h4 style="margin-bottom: 16px; font-size: 0.9rem; color: var(--text-muted); text-transform: uppercase;">Захиалгын төлөв</h4>
            <?php 
            $statusLabels = [
                'pending' => ['Хүлээгдэж буй', 'warning'],
                'confirmed' => ['Баталгаажсан', 'success'],
                'completed' => ['Дууссан', 'success'],
                'cancelled' => ['Цуцалсан', 'danger'],
                'refunded' => ['Буцаалт', 'info']
            ];
            $total_bookings = array_sum(array_column($status_breakdown, 'count'));
            ?>
            <?php if (!empty($status_breakdown)): ?>
                <?php foreach ($status_breakdown as $status): ?>
                <?php 
                    $label = $statusLabels[$status['status']] ?? [$status['status'], 'info'];
                    $percent = $total_bookings > 0 ? round(($status['count'] / $total_bookings) * 100) : 0;
                ?>
                <div style="margin-bottom: 12px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                        <span><?php echo $label[0]; ?></span>
                        <span><strong><?php echo $status['count']; ?></strong> (<?php echo $percent; ?>%)</span>
                    </div>
                    <div style="height: 8px; background: var(--bg-light); border-radius: 4px; overflow: hidden;">
                        <div style="height: 100%; width: <?php echo $percent; ?>%; background: var(--<?php echo $label[1]; ?>); border-radius: 4px;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: var(--text-muted);">Энэ сард захиалга байхгүй</p>
            <?php endif; ?>
            
            <!-- Summary stats -->
            <hr style="margin: 24px 0; border: none; border-top: 1px solid var(--border-color);">
            <h4 style="margin-bottom: 16px; font-size: 0.9rem; color: var(--text-muted); text-transform: uppercase;">Нэмэлт мэдээлэл</h4>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div style="background: var(--bg-light); padding: 16px; border-radius: var(--radius); text-align: center;">
                    <div style="font-size: 1.5rem; font-weight: 700; color: var(--primary);"><?php echo $stats['total_tours']; ?></div>
                    <div style="font-size: 0.85rem; color: var(--text-muted);">Нийт аялал</div>
                </div>
                <div style="background: var(--bg-light); padding: 16px; border-radius: var(--radius); text-align: center;">
                    <div style="font-size: 1.5rem; font-weight: 700; color: var(--info);"><?php echo $stats['total_destinations']; ?></div>
                    <div style="font-size: 0.85rem; color: var(--text-muted);">Газар нутаг</div>
                </div>
                <div style="background: var(--bg-light); padding: 16px; border-radius: var(--radius); text-align: center;">
                    <div style="font-size: 1.5rem; font-weight: 700; color: var(--success);"><?php echo $stats['total_reviews']; ?></div>
                    <div style="font-size: 0.85rem; color: var(--text-muted);">Үнэлгээ</div>
                </div>
                <div style="background: var(--bg-light); padding: 16px; border-radius: var(--radius); text-align: center;">
                    <div style="font-size: 1.5rem; font-weight: 700; color: var(--warning);">
                        <?php echo number_format($stats['avg_rating'], 1); ?> <i class="fas fa-star" style="font-size: 1rem;"></i>
                    </div>
                    <div style="font-size: 0.85rem; color: var(--text-muted);">Дундаж үнэлгээ</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Daily Stats (Last 7 days) -->
<div class="chart-card mt-4">
    <div class="chart-card-header">
        <h3><i class="fas fa-calendar-alt" style="color: var(--primary);"></i> Сүүлийн 7 хоногийн захиалга</h3>
    </div>
    <div style="padding: 24px;">
        <?php 
        // Get last 7 days stats
        $last_7_days = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $last_7_days[$date] = ['bookings' => 0, 'revenue' => 0];
        }
        foreach ($daily_stats as $day) {
            if (isset($last_7_days[$day['date']])) {
                $last_7_days[$day['date']] = $day;
            }
        }
        $max_bookings = max(array_column($last_7_days, 'bookings')) ?: 1;
        ?>
        <div style="display: flex; align-items: flex-end; justify-content: space-between; height: 150px; gap: 12px;">
            <?php foreach ($last_7_days as $date => $day): ?>
            <?php 
                $height = ($day['bookings'] / $max_bookings) * 100;
                $dayName = ['Ням', 'Дав', 'Мяг', 'Лха', 'Пүр', 'Баа', 'Бям'][date('w', strtotime($date))];
            ?>
            <div style="flex: 1; text-align: center;">
                <div style="margin-bottom: 8px; font-weight: 600; color: var(--text-dark);"><?php echo $day['bookings']; ?></div>
                <div style="height: <?php echo max($height, 5); ?>px; background: linear-gradient(180deg, var(--primary) 0%, #ff8c00 100%); border-radius: 4px 4px 0 0; min-height: 5px;"></div>
                <div style="margin-top: 8px; font-size: 0.8rem; color: var(--text-muted);"><?php echo $dayName; ?></div>
                <div style="font-size: 0.75rem; color: var(--text-muted);"><?php echo date('m/d', strtotime($date)); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

