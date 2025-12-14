<?php
/**
 * Da.am World Admin - Users Management
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

// Only full admins can manage users
if ($_SESSION['user_role'] !== ROLE_ADMIN) {
    redirect(SITE_URL . '/admin/');
}

$page_title = 'Хэрэглэгчид';

// Handle actions
if (isset($_GET['action']) && isset($_GET['id']) && verifyCSRFToken($_GET['csrf'] ?? '')) {
    $id = (int)$_GET['id'];
    
    if ($_GET['action'] === 'toggle') {
        $user = db()->fetchOne("SELECT is_active FROM users WHERE id = ?", [$id]);
        if ($user) {
            $newStatus = $user['is_active'] ? 0 : 1;
            db()->update('users', ['is_active' => $newStatus], 'id = ?', [$id]);
            Auth::logAction($_SESSION['user_id'], $newStatus ? 'activate_user' : 'deactivate_user', 'users', $id);
            $_SESSION['flash_message'] = 'Хэрэглэгчийн төлөв шинэчлэгдлээ';
            $_SESSION['flash_type'] = 'success';
        }
    }
    
    redirect('users.php');
}

// Filters
$where = "1=1";
$params = [];

if (!empty($_GET['search'])) {
    $search = '%' . $_GET['search'] . '%';
    $where .= " AND (name LIKE ? OR email LIKE ?)";
    $params[] = $search;
    $params[] = $search;
}

if (!empty($_GET['role'])) {
    $where .= " AND role = ?";
    $params[] = $_GET['role'];
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$total = db()->fetchColumn("SELECT COUNT(*) FROM users WHERE $where", $params);

$users = db()->fetchAll(
    "SELECT u.*, 
            (SELECT COUNT(*) FROM bookings WHERE user_id = u.id) as booking_count
     FROM users u
     WHERE $where 
     ORDER BY u.created_at DESC 
     LIMIT $limit OFFSET $offset", 
    $params
);

$totalPages = ceil($total / $limit);

require_once __DIR__ . '/includes/header.php';
?>

<div class="data-table-container">
    <div class="data-table-filters">
        <form method="GET" class="flex gap-3 items-center w-full">
            <input type="text" name="search" class="form-control" placeholder="Нэр, имэйлээр хайх..." 
                   value="<?php echo sanitize($_GET['search'] ?? ''); ?>" style="width: 250px;">
            
            <select name="role" class="form-control" style="width: 150px;">
                <option value="">Бүх роль</option>
                <option value="admin" <?php echo ($_GET['role'] ?? '') == 'admin' ? 'selected' : ''; ?>>Админ</option>
                <option value="editor" <?php echo ($_GET['role'] ?? '') == 'editor' ? 'selected' : ''; ?>>Редактор</option>
                <option value="user" <?php echo ($_GET['role'] ?? '') == 'user' ? 'selected' : ''; ?>>Хэрэглэгч</option>
            </select>
            
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-search"></i> Хайх
            </button>
            
            <?php if (!empty($_GET['search']) || !empty($_GET['role'])): ?>
                <a href="users.php" class="btn btn-outline btn-sm">Цэвэрлэх</a>
            <?php endif; ?>
            
            <div style="margin-left: auto;">
                <button type="button" class="btn btn-sm btn-outline" data-export="csv" data-table="users">
                    <i class="fas fa-download"></i> CSV
                </button>
            </div>
        </form>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Хэрэглэгч</th>
                <th>Роль</th>
                <th>Захиалга</th>
                <th>Төлөв</th>
                <th>Сүүлд нэвтэрсэн</th>
                <th>Бүртгүүлсэн</th>
                <th class="actions-col">Үйлдэл</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($users)): ?>
                <tr>
                    <td colspan="7" class="text-center py-5">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Хэрэглэгч олдсонгүй</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <div class="item-cell">
                                <img src="https://i.pravatar.cc/50?u=<?php echo $user['email']; ?>" alt="" 
                                     style="border-radius: 50%;">
                                <div class="item-cell-info">
                                    <strong><?php echo sanitize($user['name']); ?></strong>
                                    <span><?php echo sanitize($user['email']); ?></span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php
                            $roleClass = ['admin' => 'danger', 'editor' => 'warning', 'user' => 'info'][$user['role']] ?? 'info';
                            $roleLabel = ['admin' => 'Админ', 'editor' => 'Редактор', 'user' => 'Хэрэглэгч'][$user['role']] ?? $user['role'];
                            ?>
                            <span class="badge badge-<?php echo $roleClass; ?>"><?php echo $roleLabel; ?></span>
                        </td>
                        <td><?php echo $user['booking_count']; ?></td>
                        <td>
                            <?php if ($user['is_active']): ?>
                                <span class="badge badge-success">Идэвхтэй</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Түр хаагдсан</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo $user['last_login'] ? date('Y.m.d H:i', strtotime($user['last_login'])) : '-'; ?>
                        </td>
                        <td><?php echo date('Y.m.d', strtotime($user['created_at'])); ?></td>
                        <td>
                            <div class="table-actions">
                                <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                    <a href="users.php?action=toggle&id=<?php echo $user['id']; ?>&csrf=<?php echo generateCSRFToken(); ?>" 
                                       class="table-action" 
                                       title="<?php echo $user['is_active'] ? 'Түр хаах' : 'Идэвхжүүлэх'; ?>">
                                        <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check'; ?>"></i>
                                    </a>
                                <?php endif; ?>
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
                Нийт <?php echo $total; ?> хэрэглэгч
            </div>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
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

