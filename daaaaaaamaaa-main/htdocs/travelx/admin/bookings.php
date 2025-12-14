<?php
/**
 * Da.am World Admin - Bookings Management
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$page_title = 'Захиалгууд';

// Handle status change
if (isset($_POST['change_status']) && isset($_POST['csrf_token']) && verifyCSRFToken($_POST['csrf_token'])) {
    $bookingId = (int)$_POST['booking_id'];
    $newStatus = $_POST['new_status'];
    
    $validStatuses = ['pending', 'confirmed', 'cancelled', 'refunded', 'completed'];
    if (in_array($newStatus, $validStatuses)) {
        $updateData = ['status' => $newStatus];
        
        if ($newStatus === 'confirmed') {
            $updateData['confirmed_at'] = date('Y-m-d H:i:s');
        } elseif ($newStatus === 'cancelled') {
            $updateData['cancelled_at'] = date('Y-m-d H:i:s');
        }
        
        db()->update('bookings', $updateData, 'id = ?', [$bookingId]);
        Auth::logAction($_SESSION['user_id'], 'status_change', 'bookings', $bookingId, ['new_status' => $newStatus]);
        
        $_SESSION['flash_message'] = 'Захиалгын төлөв шинэчлэгдлээ';
        $_SESSION['flash_type'] = 'success';
    }
    redirect('bookings.php');
}

// Filters
$where = "1=1";
$params = [];

if (!empty($_GET['search'])) {
    $search = '%' . $_GET['search'] . '%';
    $where .= " AND (b.booking_code LIKE ? OR b.guest_name LIKE ? OR b.guest_email LIKE ?)";
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

if (!empty($_GET['status'])) {
    $where .= " AND b.status = ?";
    $params[] = $_GET['status'];
}

if (!empty($_GET['date_from'])) {
    $where .= " AND b.created_at >= ?";
    $params[] = $_GET['date_from'] . ' 00:00:00';
}

if (!empty($_GET['date_to'])) {
    $where .= " AND b.created_at <= ?";
    $params[] = $_GET['date_to'] . ' 23:59:59';
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$total = db()->fetchColumn("SELECT COUNT(*) FROM bookings b WHERE $where", $params);

$bookings = db()->fetchAll(
    "SELECT b.*, t.title as tour_title, u.name as user_name
     FROM bookings b 
     LEFT JOIN tours t ON b.tour_id = t.id 
     LEFT JOIN users u ON b.user_id = u.id
     WHERE $where 
     ORDER BY b.created_at DESC 
     LIMIT $limit OFFSET $offset", 
    $params
);

$totalPages = ceil($total / $limit);

// Statistics
$stats = [
    'pending' => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE status = 'pending'"),
    'confirmed' => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'"),
    'cancelled' => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE status = 'cancelled'"),
    'total_revenue' => db()->fetchColumn("SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE status IN ('confirmed', 'completed')"),
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Quick Stats -->
<div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-card-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning);">
            <i class="fas fa-clock"></i>
        </div>
        <h3><?php echo $stats['pending']; ?></h3>
        <p>Хүлээгдэж буй</p>
    </div>
    <div class="stat-card">
        <div class="stat-card-icon success">
            <i class="fas fa-check"></i>
        </div>
        <h3><?php echo $stats['confirmed']; ?></h3>
        <p>Баталгаажсан</p>
    </div>
    <div class="stat-card">
        <div class="stat-card-icon danger">
            <i class="fas fa-times"></i>
        </div>
        <h3><?php echo $stats['cancelled']; ?></h3>
        <p>Цуцалсан</p>
    </div>
    <div class="stat-card">
        <div class="stat-card-icon">
            <i class="fas fa-money-bill"></i>
        </div>
        <h3><?php echo formatMoney($stats['total_revenue']); ?></h3>
        <p>Нийт орлого</p>
    </div>
</div>

<div class="data-table-container">
    <div class="data-table-filters">
        <form method="GET" class="flex gap-3 items-center flex-wrap w-full">
            <input type="text" name="search" class="form-control" placeholder="Код, нэр, имэйлээр хайх..." 
                   value="<?php echo sanitize($_GET['search'] ?? ''); ?>" style="width: 220px;">
            
            <select name="status" class="form-control" style="width: 160px;">
                <option value="">Бүх төлөв</option>
                <option value="pending" <?php echo ($_GET['status'] ?? '') == 'pending' ? 'selected' : ''; ?>>Хүлээгдэж буй</option>
                <option value="confirmed" <?php echo ($_GET['status'] ?? '') == 'confirmed' ? 'selected' : ''; ?>>Баталгаажсан</option>
                <option value="cancelled" <?php echo ($_GET['status'] ?? '') == 'cancelled' ? 'selected' : ''; ?>>Цуцалсан</option>
                <option value="refunded" <?php echo ($_GET['status'] ?? '') == 'refunded' ? 'selected' : ''; ?>>Буцаалт</option>
                <option value="completed" <?php echo ($_GET['status'] ?? '') == 'completed' ? 'selected' : ''; ?>>Дууссан</option>
            </select>
            
            <input type="date" name="date_from" class="form-control" placeholder="Эхлэх огноо"
                   value="<?php echo $_GET['date_from'] ?? ''; ?>" style="width: 150px;">
            <input type="date" name="date_to" class="form-control" placeholder="Дуусах огноо"
                   value="<?php echo $_GET['date_to'] ?? ''; ?>" style="width: 150px;">
            
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-search"></i> Хайх
            </button>
            
            <?php if (!empty($_GET['search']) || !empty($_GET['status']) || !empty($_GET['date_from'])): ?>
                <a href="bookings.php" class="btn btn-outline btn-sm">Цэвэрлэх</a>
            <?php endif; ?>
            
            <div class="flex gap-2" style="margin-left: auto;">
                <button type="button" class="btn btn-sm btn-outline" data-export="csv" data-table="bookings">
                    <i class="fas fa-download"></i> CSV татах
                </button>
            </div>
        </form>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Код</th>
                <th>Аялал</th>
                <th>Зочин</th>
                <th>Огноо</th>
                <th>Дүн</th>
                <th>Төлөв</th>
                <th>Үүсгэсэн</th>
                <th class="actions-col">Үйлдэл</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($bookings)): ?>
                <tr>
                    <td colspan="8" class="text-center py-5">
                        <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Захиалга олдсонгүй</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td>
                            <strong style="font-family: monospace;"><?php echo $booking['booking_code']; ?></strong>
                        </td>
                        <td>
                            <a href="<?php echo SITE_URL; ?>/admin/tour-edit.php?id=<?php echo $booking['tour_id']; ?>">
                                <?php echo sanitize($booking['tour_title']); ?>
                            </a>
                        </td>
                        <td>
                            <div>
                                <strong><?php echo sanitize($booking['guest_name']); ?></strong>
                                <br><small class="text-muted"><?php echo $booking['guest_email']; ?></small>
                            </div>
                        </td>
                        <td>
                            <?php echo date('Y.m.d', strtotime($booking['tour_date'])); ?>
                            <br><small class="text-muted"><?php echo $booking['guests_adult']; ?> том<?php echo $booking['guests_child'] ? ', ' . $booking['guests_child'] . ' хүүхэд' : ''; ?></small>
                        </td>
                        <td><strong><?php echo formatMoney($booking['total_amount']); ?></strong></td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                <input type="hidden" name="change_status" value="1">
                                <select name="new_status" class="form-control" style="width: auto; padding: 4px 8px; font-size: 0.8rem;"
                                        onchange="this.form.submit()">
                                    <option value="pending" <?php echo $booking['status'] == 'pending' ? 'selected' : ''; ?>>Хүлээгдэж буй</option>
                                    <option value="confirmed" <?php echo $booking['status'] == 'confirmed' ? 'selected' : ''; ?>>Баталгаажсан</option>
                                    <option value="cancelled" <?php echo $booking['status'] == 'cancelled' ? 'selected' : ''; ?>>Цуцалсан</option>
                                    <option value="refunded" <?php echo $booking['status'] == 'refunded' ? 'selected' : ''; ?>>Буцаалт</option>
                                    <option value="completed" <?php echo $booking['status'] == 'completed' ? 'selected' : ''; ?>>Дууссан</option>
                                </select>
                            </form>
                        </td>
                        <td><?php echo date('Y.m.d H:i', strtotime($booking['created_at'])); ?></td>
                        <td>
                            <div class="table-actions">
                                <a href="booking-view.php?id=<?php echo $booking['id']; ?>" class="table-action" title="Дэлгэрэнгүй">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <?php if ($totalPages > 1): ?>
        <div class="data-table-footer">
            <div class="data-table-info">
                Нийт <?php echo $total; ?> захиалгаас <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total); ?> харуулж байна
            </div>
            <div class="pagination">
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>" 
                       class="<?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

