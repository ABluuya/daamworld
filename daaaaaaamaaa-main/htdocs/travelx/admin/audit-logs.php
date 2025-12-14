<?php
/**
 * Da.am World Admin - Audit Logs
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

if ($_SESSION['user_role'] !== ROLE_ADMIN) {
    redirect(SITE_URL . '/admin/');
}

$page_title = 'Үйлдлийн лог';

// Filters
$where = "1=1";
$params = [];

if (!empty($_GET['user'])) {
    $where .= " AND a.user_id = ?";
    $params[] = (int)$_GET['user'];
}

if (!empty($_GET['action'])) {
    $where .= " AND a.action LIKE ?";
    $params[] = '%' . $_GET['action'] . '%';
}

if (!empty($_GET['model'])) {
    $where .= " AND a.model = ?";
    $params[] = $_GET['model'];
}

if (!empty($_GET['date_from'])) {
    $where .= " AND a.created_at >= ?";
    $params[] = $_GET['date_from'] . ' 00:00:00';
}

if (!empty($_GET['date_to'])) {
    $where .= " AND a.created_at <= ?";
    $params[] = $_GET['date_to'] . ' 23:59:59';
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

$total = db()->fetchColumn("SELECT COUNT(*) FROM audit_logs a WHERE $where", $params);

$logs = db()->fetchAll(
    "SELECT a.*, u.name as user_name, u.email as user_email 
     FROM audit_logs a 
     LEFT JOIN users u ON a.user_id = u.id 
     WHERE $where 
     ORDER BY a.created_at DESC 
     LIMIT $limit OFFSET $offset",
    $params
);

$totalPages = ceil($total / $limit);

// Get filter options
$users = db()->fetchAll("SELECT id, name FROM users ORDER BY name");
$models = db()->fetchAll("SELECT DISTINCT model FROM audit_logs WHERE model IS NOT NULL ORDER BY model");

require_once __DIR__ . '/includes/header.php';
?>

<div class="data-table-container">
    <div class="data-table-filters">
        <form method="GET" class="flex gap-3 items-center flex-wrap w-full">
            <select name="user" class="form-control" style="width: 150px;">
                <option value="">Бүх хэрэглэгч</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?php echo $u['id']; ?>" <?php echo ($_GET['user'] ?? '') == $u['id'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($u['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <input type="text" name="action" class="form-control" placeholder="Үйлдэл хайх..."
                   value="<?php echo sanitize($_GET['action'] ?? ''); ?>" style="width: 150px;">
            
            <select name="model" class="form-control" style="width: 150px;">
                <option value="">Бүх модел</option>
                <?php foreach ($models as $m): ?>
                    <option value="<?php echo sanitize($m['model']); ?>" <?php echo ($_GET['model'] ?? '') == $m['model'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($m['model']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <input type="date" name="date_from" class="form-control" 
                   value="<?php echo $_GET['date_from'] ?? ''; ?>" style="width: 140px;">
            <input type="date" name="date_to" class="form-control"
                   value="<?php echo $_GET['date_to'] ?? ''; ?>" style="width: 140px;">
            
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-filter"></i> Шүүх
            </button>
            
            <?php if (!empty(array_filter($_GET))): ?>
                <a href="audit-logs.php" class="btn btn-outline btn-sm">Цэвэрлэх</a>
            <?php endif; ?>
        </form>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Огноо</th>
                <th>Хэрэглэгч</th>
                <th>Үйлдэл</th>
                <th>Модел</th>
                <th>ID</th>
                <th>IP хаяг</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logs)): ?>
                <tr>
                    <td colspan="6" class="text-center py-5">
                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Лог олдсонгүй</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td>
                            <span style="font-family: monospace; font-size: 0.875rem;">
                                <?php echo date('Y.m.d H:i:s', strtotime($log['created_at'])); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($log['user_name']): ?>
                                <strong><?php echo sanitize($log['user_name']); ?></strong>
                                <br><small class="text-muted"><?php echo sanitize($log['user_email']); ?></small>
                            <?php else: ?>
                                <span class="text-muted">System</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $actionClass = '';
                            $actionIcon = 'fas fa-info-circle';
                            
                            if (strpos($log['action'], 'create') !== false) {
                                $actionClass = 'text-success';
                                $actionIcon = 'fas fa-plus-circle';
                            } elseif (strpos($log['action'], 'update') !== false || strpos($log['action'], 'change') !== false) {
                                $actionClass = 'text-primary';
                                $actionIcon = 'fas fa-edit';
                            } elseif (strpos($log['action'], 'delete') !== false) {
                                $actionClass = 'text-danger';
                                $actionIcon = 'fas fa-trash';
                            } elseif (strpos($log['action'], 'login') !== false) {
                                $actionClass = 'text-info';
                                $actionIcon = 'fas fa-sign-in-alt';
                            } elseif (strpos($log['action'], 'logout') !== false) {
                                $actionClass = 'text-muted';
                                $actionIcon = 'fas fa-sign-out-alt';
                            }
                            ?>
                            <span class="<?php echo $actionClass; ?>">
                                <i class="<?php echo $actionIcon; ?>"></i>
                                <?php echo sanitize($log['action']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($log['model']): ?>
                                <span class="badge badge-info"><?php echo sanitize($log['model']); ?></span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo $log['model_id'] ?: '-'; ?>
                        </td>
                        <td>
                            <span style="font-family: monospace; font-size: 0.8rem;" class="text-muted">
                                <?php echo sanitize($log['ip_address']); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <?php if ($totalPages > 1): ?>
        <div class="data-table-footer">
            <div class="data-table-info">
                Нийт <?php echo number_format($total); ?> бүртгэл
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

