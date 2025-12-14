<?php
/**
 * Da.am World Admin - Tours Management
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$page_title = 'Аяллууд';
$page_actions = '<a href="tour-edit.php" class="btn btn-primary"><i class="fas fa-plus"></i> Шинэ аялал</a>';

// Handle delete action
if (isset($_GET['delete']) && isset($_GET['csrf']) && verifyCSRFToken($_GET['csrf'])) {
    $id = (int)$_GET['delete'];
    db()->delete('tours', 'id = ?', [$id]);
    Auth::logAction($_SESSION['user_id'], 'delete', 'tours', $id);
    $_SESSION['flash_message'] = 'Аялал амжилттай устгагдлаа';
    $_SESSION['flash_type'] = 'success';
    redirect('tours.php');
}

// Filters
$where = "1=1";
$params = [];

if (!empty($_GET['search'])) {
    $search = '%' . $_GET['search'] . '%';
    $where .= " AND (t.title LIKE ? OR t.title_en LIKE ?)";
    $params[] = $search;
    $params[] = $search;
}

if (!empty($_GET['destination'])) {
    $where .= " AND t.destination_id = ?";
    $params[] = (int)$_GET['destination'];
}

if (!empty($_GET['status'])) {
    $where .= " AND t.is_active = ?";
    $params[] = $_GET['status'] == 'active' ? 1 : 0;
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$total = db()->fetchColumn(
    "SELECT COUNT(*) FROM tours t WHERE $where", 
    $params
);

$tours = db()->fetchAll(
    "SELECT t.*, d.name as destination_name 
     FROM tours t 
     LEFT JOIN destinations d ON t.destination_id = d.id 
     WHERE $where 
     ORDER BY t.created_at DESC 
     LIMIT $limit OFFSET $offset", 
    $params
);

$destinations = db()->fetchAll("SELECT id, name FROM destinations WHERE is_active = 1 ORDER BY name");

$totalPages = ceil($total / $limit);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Filters -->
<div class="data-table-container">
    <div class="data-table-filters">
        <form method="GET" class="flex gap-3 items-center w-full">
            <input type="text" name="search" class="form-control" placeholder="Хайх..." 
                   value="<?php echo sanitize($_GET['search'] ?? ''); ?>" style="width: 200px;">
            
            <select name="destination" class="form-control" style="width: 180px;">
                <option value="">Бүх газар</option>
                <?php foreach ($destinations as $dest): ?>
                    <option value="<?php echo $dest['id']; ?>" <?php echo ($_GET['destination'] ?? '') == $dest['id'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($dest['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <select name="status" class="form-control" style="width: 150px;">
                <option value="">Бүх төлөв</option>
                <option value="active" <?php echo ($_GET['status'] ?? '') == 'active' ? 'selected' : ''; ?>>Идэвхтэй</option>
                <option value="inactive" <?php echo ($_GET['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Идэвхгүй</option>
            </select>
            
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-search"></i> Хайх
            </button>
            
            <?php if (!empty($_GET['search']) || !empty($_GET['destination']) || !empty($_GET['status'])): ?>
                <a href="tours.php" class="btn btn-outline btn-sm">Цэвэрлэх</a>
            <?php endif; ?>
            
            <div class="flex gap-2" style="margin-left: auto;">
                <button type="button" class="btn btn-sm btn-outline" data-export="csv" data-table="tours">
                    <i class="fas fa-download"></i> CSV
                </button>
            </div>
        </form>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th class="checkbox-col">
                    <input type="checkbox">
                </th>
                <th>Аялал</th>
                <th>Газар</th>
                <th>Хоног</th>
                <th>Үнэ</th>
                <th>Төлөв</th>
                <th>Үзэлт</th>
                <th class="actions-col">Үйлдэл</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($tours)): ?>
                <tr>
                    <td colspan="8" class="text-center py-5">
                        <i class="fas fa-route fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Аялал олдсонгүй</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($tours as $tour): ?>
                    <tr>
                        <td><input type="checkbox" value="<?php echo $tour['id']; ?>"></td>
                        <td>
                            <div class="item-cell">
                                <img src="<?php echo $tour['featured_image'] ? UPLOADS_URL . '/tours/' . $tour['featured_image'] : 'https://via.placeholder.com/50'; ?>" alt="">
                                <div class="item-cell-info">
                                    <strong><?php echo sanitize($tour['title']); ?></strong>
                                    <span>/<?php echo $tour['slug']; ?></span>
                                </div>
                            </div>
                        </td>
                        <td><?php echo sanitize($tour['destination_name'] ?? '-'); ?></td>
                        <td><?php echo $tour['duration_days']; ?> хоног</td>
                        <td>
                            <?php if ($tour['sale_price']): ?>
                                <strong style="color: var(--danger);"><?php echo formatMoney($tour['sale_price']); ?></strong>
                                <br><small class="text-muted" style="text-decoration: line-through;"><?php echo formatMoney($tour['price']); ?></small>
                            <?php else: ?>
                                <strong><?php echo formatMoney($tour['price']); ?></strong>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($tour['is_active']): ?>
                                <span class="badge badge-success">Идэвхтэй</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Идэвхгүй</span>
                            <?php endif; ?>
                            <?php if ($tour['is_featured']): ?>
                                <span class="badge badge-primary">Онцлох</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo number_format($tour['view_count']); ?></td>
                        <td>
                            <div class="table-actions">
                                <a href="tour-edit.php?id=<?php echo $tour['id']; ?>" class="table-action edit" title="Засах">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?php echo SITE_URL; ?>/tour.php?slug=<?php echo $tour['slug']; ?>" 
                                   class="table-action" title="Үзэх" target="_blank">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="tours.php?delete=<?php echo $tour['id']; ?>&csrf=<?php echo generateCSRFToken(); ?>" 
                                   class="table-action delete" 
                                   data-delete
                                   data-name="<?php echo sanitize($tour['title']); ?>"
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
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="data-table-footer">
            <div class="data-table-info">
                Нийт <?php echo $total; ?> аялалаас <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total); ?> харуулж байна
            </div>
            
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>" 
                       class="<?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

