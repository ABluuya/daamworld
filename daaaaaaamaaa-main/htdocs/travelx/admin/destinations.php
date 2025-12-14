<?php
/**
 * Da.am World Admin - Destinations Management
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$page_title = 'Газар нутаг';
$page_actions = '<a href="destination-edit.php" class="btn btn-primary"><i class="fas fa-plus"></i> Шинээр нэмэх</a>';

// Handle delete action
if (isset($_GET['delete']) && isset($_GET['csrf']) && verifyCSRFToken($_GET['csrf'])) {
    $id = (int)$_GET['delete'];
    db()->delete('destinations', 'id = ?', [$id]);
    Auth::logAction($_SESSION['user_id'], 'delete', 'destinations', $id);
    $_SESSION['flash_message'] = 'Газар нутаг амжилттай устгагдлаа';
    $_SESSION['flash_type'] = 'success';
    redirect('destinations.php');
}

// Filters
$where = "1=1";
$params = [];

if (!empty($_GET['search'])) {
    $search = '%' . $_GET['search'] . '%';
    $where .= " AND (name LIKE ? OR name_en LIKE ? OR region LIKE ?)";
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

if (!empty($_GET['region'])) {
    $where .= " AND region = ?";
    $params[] = $_GET['region'];
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$total = db()->fetchColumn("SELECT COUNT(*) FROM destinations WHERE $where", $params);

$destinations = db()->fetchAll(
    "SELECT d.*, 
            (SELECT COUNT(*) FROM tours WHERE destination_id = d.id) as tour_count
     FROM destinations d
     WHERE $where 
     ORDER BY d.created_at DESC 
     LIMIT $limit OFFSET $offset", 
    $params
);

$regions = db()->fetchAll("SELECT DISTINCT region FROM destinations WHERE region IS NOT NULL ORDER BY region");

$totalPages = ceil($total / $limit);

require_once __DIR__ . '/includes/header.php';
?>

<div class="data-table-container">
    <div class="data-table-filters">
        <form method="GET" class="flex gap-3 items-center w-full">
            <input type="text" name="search" class="form-control" placeholder="Хайх..." 
                   value="<?php echo sanitize($_GET['search'] ?? ''); ?>" style="width: 200px;">
            
            <select name="region" class="form-control" style="width: 180px;">
                <option value="">Бүх бүс</option>
                <?php foreach ($regions as $r): ?>
                    <option value="<?php echo sanitize($r['region']); ?>" 
                            <?php echo ($_GET['region'] ?? '') == $r['region'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($r['region']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-search"></i> Хайх
            </button>
            
            <?php if (!empty($_GET['search']) || !empty($_GET['region'])): ?>
                <a href="destinations.php" class="btn btn-outline btn-sm">Цэвэрлэх</a>
            <?php endif; ?>
        </form>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th class="checkbox-col"><input type="checkbox"></th>
                <th>Газар</th>
                <th>Бүс нутаг</th>
                <th>Аяллууд</th>
                <th>Төлөв</th>
                <th>Үзэлт</th>
                <th class="actions-col">Үйлдэл</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($destinations)): ?>
                <tr>
                    <td colspan="7" class="text-center py-5">
                        <i class="fas fa-map-marker-alt fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Газар нутаг олдсонгүй</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($destinations as $dest): ?>
                    <tr>
                        <td><input type="checkbox" value="<?php echo $dest['id']; ?>"></td>
                        <td>
                            <div class="item-cell">
                                <img src="<?php echo $dest['featured_image'] ? UPLOADS_URL . '/destinations/' . $dest['featured_image'] : 'https://via.placeholder.com/50'; ?>" alt="">
                                <div class="item-cell-info">
                                    <strong><?php echo sanitize($dest['name']); ?></strong>
                                    <span>/<?php echo $dest['slug']; ?></span>
                                </div>
                            </div>
                        </td>
                        <td><?php echo sanitize($dest['region'] ?? '-'); ?></td>
                        <td><?php echo $dest['tour_count']; ?> аялал</td>
                        <td>
                            <?php if ($dest['is_active']): ?>
                                <span class="badge badge-success">Идэвхтэй</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Идэвхгүй</span>
                            <?php endif; ?>
                            <?php if ($dest['is_featured']): ?>
                                <span class="badge badge-primary">Онцлох</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo number_format($dest['view_count']); ?></td>
                        <td>
                            <div class="table-actions">
                                <a href="destination-edit.php?id=<?php echo $dest['id']; ?>" class="table-action edit" title="Засах">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?php echo SITE_URL; ?>/destination.php?slug=<?php echo $dest['slug']; ?>" 
                                   class="table-action" title="Үзэх" target="_blank">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="destinations.php?delete=<?php echo $dest['id']; ?>&csrf=<?php echo generateCSRFToken(); ?>" 
                                   class="table-action delete" 
                                   data-delete
                                   data-name="<?php echo sanitize($dest['name']); ?>"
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
    
    <?php if ($totalPages > 1): ?>
        <div class="data-table-footer">
            <div class="data-table-info">
                Нийт <?php echo $total; ?> газраас <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total); ?> харуулж байна
            </div>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

