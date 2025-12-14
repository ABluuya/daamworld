<?php
/**
 * Da.am World Admin - Coupons/Promotions Management
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$page_title = 'Купон / Хөнгөлөлт';
$page_actions = '<button type="button" class="btn btn-primary" onclick="openModal()"><i class="fas fa-plus"></i> Шинэ купон</button>';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create' || $action === 'update') {
        $data = [
            'code' => strtoupper(trim($_POST['code'])),
            'description' => trim($_POST['description']),
            'discount_type' => $_POST['discount_type'],
            'discount_amount' => (int)$_POST['discount_amount'],
            'min_order_amount' => (int)($_POST['min_order_amount'] ?? 0),
            'max_discount_amount' => (int)($_POST['max_discount_amount'] ?? 0) ?: null,
            'valid_from' => $_POST['valid_from'] ?: null,
            'valid_to' => $_POST['valid_to'] ?: null,
            'usage_limit' => (int)($_POST['usage_limit'] ?? 0) ?: null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        if ($action === 'create') {
            // Check if code exists
            $existing = db()->fetchOne("SELECT id FROM coupons WHERE code = ?", [$data['code']]);
            if ($existing) {
                $_SESSION['flash_message'] = 'Энэ код бүртгэлтэй байна';
                $_SESSION['flash_type'] = 'danger';
            } else {
                $id = db()->insert('coupons', $data);
                Auth::logAction($_SESSION['user_id'], 'create', 'coupons', $id);
                $_SESSION['flash_message'] = 'Купон амжилттай нэмэгдлээ';
                $_SESSION['flash_type'] = 'success';
            }
        } else {
            $id = (int)$_POST['id'];
            db()->update('coupons', $data, 'id = ?', [$id]);
            Auth::logAction($_SESSION['user_id'], 'update', 'coupons', $id);
            $_SESSION['flash_message'] = 'Купон шинэчлэгдлээ';
            $_SESSION['flash_type'] = 'success';
        }
    }
    
    redirect('coupons.php');
}

// Handle delete
if (isset($_GET['delete']) && isset($_GET['csrf']) && verifyCSRFToken($_GET['csrf'])) {
    $id = (int)$_GET['delete'];
    db()->delete('coupons', 'id = ?', [$id]);
    Auth::logAction($_SESSION['user_id'], 'delete', 'coupons', $id);
    $_SESSION['flash_message'] = 'Купон устгагдлаа';
    $_SESSION['flash_type'] = 'success';
    redirect('coupons.php');
}

// Toggle active
if (isset($_GET['toggle']) && isset($_GET['csrf']) && verifyCSRFToken($_GET['csrf'])) {
    $id = (int)$_GET['toggle'];
    $coupon = db()->fetchOne("SELECT is_active FROM coupons WHERE id = ?", [$id]);
    if ($coupon) {
        db()->update('coupons', ['is_active' => $coupon['is_active'] ? 0 : 1], 'id = ?', [$id]);
        Auth::logAction($_SESSION['user_id'], 'toggle', 'coupons', $id);
    }
    redirect('coupons.php');
}

// Get edit data
$editCoupon = null;
if (isset($_GET['edit'])) {
    $editCoupon = db()->fetchOne("SELECT * FROM coupons WHERE id = ?", [(int)$_GET['edit']]);
}

// Fetch coupons
$coupons = db()->fetchAll("SELECT * FROM coupons ORDER BY created_at DESC");

require_once __DIR__ . '/includes/header.php';
?>

<div class="data-table-container">
    <table class="data-table">
        <thead>
            <tr>
                <th>Код</th>
                <th>Тайлбар</th>
                <th>Хөнгөлөлт</th>
                <th>Хүчинтэй хугацаа</th>
                <th>Ашигласан</th>
                <th>Төлөв</th>
                <th class="actions-col">Үйлдэл</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($coupons)): ?>
                <tr>
                    <td colspan="7" class="text-center py-5">
                        <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Купон байхгүй байна</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($coupons as $coupon): ?>
                    <tr>
                        <td>
                            <strong style="font-family: monospace; font-size: 1rem; color: var(--primary);">
                                <?php echo sanitize($coupon['code']); ?>
                            </strong>
                        </td>
                        <td><?php echo sanitize($coupon['description'] ?: '-'); ?></td>
                        <td>
                            <?php if ($coupon['discount_type'] === 'percentage'): ?>
                                <strong><?php echo $coupon['discount_amount']; ?>%</strong>
                                <?php if ($coupon['max_discount_amount']): ?>
                                    <br><small class="text-muted">Max: <?php echo formatMoney($coupon['max_discount_amount']); ?></small>
                                <?php endif; ?>
                            <?php else: ?>
                                <strong><?php echo formatMoney($coupon['discount_amount']); ?></strong>
                            <?php endif; ?>
                            <?php if ($coupon['min_order_amount']): ?>
                                <br><small class="text-muted">Min: <?php echo formatMoney($coupon['min_order_amount']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($coupon['valid_from'] || $coupon['valid_to']): ?>
                                <?php echo $coupon['valid_from'] ? date('Y.m.d', strtotime($coupon['valid_from'])) : ''; ?>
                                -
                                <?php echo $coupon['valid_to'] ? date('Y.m.d', strtotime($coupon['valid_to'])) : ''; ?>
                                <?php 
                                $now = time();
                                $expired = $coupon['valid_to'] && strtotime($coupon['valid_to']) < $now;
                                $notStarted = $coupon['valid_from'] && strtotime($coupon['valid_from']) > $now;
                                if ($expired): ?>
                                    <br><span class="badge badge-danger">Дууссан</span>
                                <?php elseif ($notStarted): ?>
                                    <br><span class="badge badge-warning">Эхлээгүй</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">Хязгааргүй</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo $coupon['usage_count']; ?>
                            <?php if ($coupon['usage_limit']): ?>
                                / <?php echo $coupon['usage_limit']; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($coupon['is_active']): ?>
                                <span class="badge badge-success">Идэвхтэй</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Идэвхгүй</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="?edit=<?php echo $coupon['id']; ?>" class="table-action edit" title="Засах">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?toggle=<?php echo $coupon['id']; ?>&csrf=<?php echo generateCSRFToken(); ?>" 
                                   class="table-action" 
                                   title="<?php echo $coupon['is_active'] ? 'Идэвхгүй болгох' : 'Идэвхжүүлэх'; ?>">
                                    <i class="fas fa-<?php echo $coupon['is_active'] ? 'toggle-on' : 'toggle-off'; ?>"></i>
                                </a>
                                <a href="?delete=<?php echo $coupon['id']; ?>&csrf=<?php echo generateCSRFToken(); ?>" 
                                   class="table-action delete" 
                                   data-delete
                                   data-name="<?php echo sanitize($coupon['code']); ?>"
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

<!-- Create/Edit Modal -->
<div class="modal-overlay <?php echo $editCoupon ? 'active' : ''; ?>" id="couponModal">
    <div class="modal" style="max-width: 500px;">
        <div class="modal-header">
            <h3><?php echo $editCoupon ? 'Купон засах' : 'Шинэ купон'; ?></h3>
            <div class="modal-close" onclick="closeModal()">
                <i class="fas fa-times"></i>
            </div>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="<?php echo $editCoupon ? 'update' : 'create'; ?>">
                <?php if ($editCoupon): ?>
                    <input type="hidden" name="id" value="<?php echo $editCoupon['id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label class="form-label required">Купон код</label>
                    <input type="text" name="code" class="form-control" required
                           value="<?php echo sanitize($editCoupon['code'] ?? ''); ?>"
                           placeholder="SUMMER2024" style="text-transform: uppercase;">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Тайлбар</label>
                    <input type="text" name="description" class="form-control"
                           value="<?php echo sanitize($editCoupon['description'] ?? ''); ?>"
                           placeholder="Зуны хямдрал">
                </div>
                
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label class="form-label required">Хөнгөлөлтийн төрөл</label>
                        <select name="discount_type" class="form-control" required>
                            <option value="percentage" <?php echo ($editCoupon['discount_type'] ?? '') === 'percentage' ? 'selected' : ''; ?>>Хувиар (%)</option>
                            <option value="fixed" <?php echo ($editCoupon['discount_type'] ?? '') === 'fixed' ? 'selected' : ''; ?>>Тогтмол дүн (₮)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Хөнгөлөлтийн хэмжээ</label>
                        <input type="number" name="discount_amount" class="form-control" required min="1"
                               value="<?php echo $editCoupon['discount_amount'] ?? ''; ?>"
                               placeholder="10">
                    </div>
                </div>
                
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label class="form-label">Хамгийн бага захиалга (₮)</label>
                        <input type="number" name="min_order_amount" class="form-control" min="0"
                               value="<?php echo $editCoupon['min_order_amount'] ?? ''; ?>"
                               placeholder="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Max хөнгөлөлт (₮)</label>
                        <input type="number" name="max_discount_amount" class="form-control" min="0"
                               value="<?php echo $editCoupon['max_discount_amount'] ?? ''; ?>"
                               placeholder="Хязгааргүй">
                        <div class="form-hint">Зөвхөн хувиар хөнгөлөхөд</div>
                    </div>
                </div>
                
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label class="form-label">Эхлэх огноо</label>
                        <input type="datetime-local" name="valid_from" class="form-control"
                               value="<?php echo $editCoupon['valid_from'] ? date('Y-m-d\TH:i', strtotime($editCoupon['valid_from'])) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Дуусах огноо</label>
                        <input type="datetime-local" name="valid_to" class="form-control"
                               value="<?php echo $editCoupon['valid_to'] ? date('Y-m-d\TH:i', strtotime($editCoupon['valid_to'])) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Ашиглах лимит</label>
                    <input type="number" name="usage_limit" class="form-control" min="0"
                           value="<?php echo $editCoupon['usage_limit'] ?? ''; ?>"
                           placeholder="Хязгааргүй">
                </div>
                
                <div class="form-check">
                    <input type="checkbox" name="is_active" id="is_active" value="1"
                           <?php echo ($editCoupon['is_active'] ?? 1) ? 'checked' : ''; ?>>
                    <label for="is_active">Идэвхтэй</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Цуцлах</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Хадгалах
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('couponModal').classList.add('active');
}

function closeModal() {
    window.location.href = 'coupons.php';
}

<?php if ($editCoupon): ?>
// Auto open modal when editing
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('couponModal').classList.add('active');
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

