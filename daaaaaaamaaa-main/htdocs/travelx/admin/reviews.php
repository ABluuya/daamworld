<?php
/**
 * Da.am World Admin - Reviews Management
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$page_title = 'Үнэлгээнүүд';

// Handle approve/reject
if (isset($_GET['action']) && isset($_GET['id']) && isset($_GET['csrf']) && verifyCSRFToken($_GET['csrf'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        db()->update('reviews', ['is_approved' => 1], 'id = ?', [$id]);
        
        // Update tour rating
        $review = db()->fetchOne("SELECT tour_id FROM reviews WHERE id = ?", [$id]);
        if ($review) {
            $stats = db()->fetchOne(
                "SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM reviews WHERE tour_id = ? AND is_approved = 1",
                [$review['tour_id']]
            );
            db()->update('tours', [
                'rating_avg' => round($stats['avg_rating'], 1),
                'review_count' => $stats['count']
            ], 'id = ?', [$review['tour_id']]);
        }
        
        Auth::logAction($_SESSION['user_id'], 'approve', 'reviews', $id);
        $_SESSION['flash_message'] = 'Үнэлгээ баталгаажлаа';
        $_SESSION['flash_type'] = 'success';
    } elseif ($action === 'reject') {
        db()->update('reviews', ['is_approved' => 0], 'id = ?', [$id]);
        Auth::logAction($_SESSION['user_id'], 'reject', 'reviews', $id);
        $_SESSION['flash_message'] = 'Үнэлгээ татгалзлаа';
        $_SESSION['flash_type'] = 'warning';
    } elseif ($action === 'delete') {
        db()->delete('reviews', 'id = ?', [$id]);
        Auth::logAction($_SESSION['user_id'], 'delete', 'reviews', $id);
        $_SESSION['flash_message'] = 'Үнэлгээ устгагдлаа';
        $_SESSION['flash_type'] = 'success';
    }
    
    redirect('reviews.php');
}

// Filters
$filter = $_GET['filter'] ?? 'pending';
$where = "1=1";
$params = [];

if ($filter === 'pending') {
    $where .= " AND r.is_approved = 0";
} elseif ($filter === 'approved') {
    $where .= " AND r.is_approved = 1";
}

// Fetch reviews
$reviews = db()->fetchAll(
    "SELECT r.*, t.title as tour_title, t.slug as tour_slug 
     FROM reviews r 
     LEFT JOIN tours t ON r.tour_id = t.id 
     WHERE $where 
     ORDER BY r.created_at DESC",
    $params
);

// Counts
$pendingCount = db()->fetchColumn("SELECT COUNT(*) FROM reviews WHERE is_approved = 0");
$approvedCount = db()->fetchColumn("SELECT COUNT(*) FROM reviews WHERE is_approved = 1");

require_once __DIR__ . '/includes/header.php';
?>

<!-- Filter Tabs -->
<div class="tabs mb-4">
    <a href="?filter=pending" class="tab <?php echo $filter === 'pending' ? 'active' : ''; ?>">
        Хүлээгдэж буй (<?php echo $pendingCount; ?>)
    </a>
    <a href="?filter=approved" class="tab <?php echo $filter === 'approved' ? 'active' : ''; ?>">
        Баталгаажсан (<?php echo $approvedCount; ?>)
    </a>
    <a href="?filter=all" class="tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
        Бүгд
    </a>
</div>

<div class="data-table-container">
    <table class="data-table">
        <thead>
            <tr>
                <th>Аялал</th>
                <th>Зохиогч</th>
                <th>Үнэлгээ</th>
                <th>Сэтгэгдэл</th>
                <th>Огноо</th>
                <th>Төлөв</th>
                <th class="actions-col">Үйлдэл</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($reviews)): ?>
                <tr>
                    <td colspan="7" class="text-center py-5">
                        <i class="fas fa-star fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Үнэлгээ байхгүй</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <tr>
                        <td>
                            <a href="<?php echo SITE_URL; ?>/tour.php?slug=<?php echo $review['tour_slug']; ?>" target="_blank">
                                <?php echo sanitize($review['tour_title']); ?>
                            </a>
                        </td>
                        <td>
                            <strong><?php echo sanitize($review['name']); ?></strong>
                            <br><small class="text-muted"><?php echo sanitize($review['email']); ?></small>
                        </td>
                        <td>
                            <span style="color: var(--primary);">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="<?php echo $i <= $review['rating'] ? 'fas' : 'far'; ?> fa-star"></i>
                                <?php endfor; ?>
                            </span>
                        </td>
                        <td style="max-width: 300px;">
                            <?php if ($review['title']): ?>
                                <strong><?php echo sanitize($review['title']); ?></strong><br>
                            <?php endif; ?>
                            <span class="line-clamp-2"><?php echo sanitize($review['content']); ?></span>
                        </td>
                        <td><?php echo date('Y.m.d H:i', strtotime($review['created_at'])); ?></td>
                        <td>
                            <?php if ($review['is_approved']): ?>
                                <span class="badge badge-success">Баталгаажсан</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Хүлээгдэж буй</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="table-actions">
                                <?php if (!$review['is_approved']): ?>
                                    <a href="?action=approve&id=<?php echo $review['id']; ?>&csrf=<?php echo generateCSRFToken(); ?>" 
                                       class="table-action" style="color: var(--success);" title="Батлах">
                                        <i class="fas fa-check"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="?action=reject&id=<?php echo $review['id']; ?>&csrf=<?php echo generateCSRFToken(); ?>" 
                                       class="table-action" style="color: var(--warning);" title="Татгалзах">
                                        <i class="fas fa-times"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="?action=delete&id=<?php echo $review['id']; ?>&csrf=<?php echo generateCSRFToken(); ?>" 
                                   class="table-action delete" 
                                   data-delete
                                   data-name="энэ үнэлгээг"
                                   title="Устгах">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

