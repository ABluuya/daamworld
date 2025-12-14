<?php
/**
 * Da.am World Admin - Contact Messages
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$page_title = 'Мессежүүд';

// Mark as read
if (isset($_GET['read']) && isset($_GET['csrf']) && verifyCSRFToken($_GET['csrf'])) {
    $id = (int)$_GET['read'];
    db()->update('contact_messages', ['is_read' => 1], 'id = ?', [$id]);
    redirect('messages.php?view=' . $id);
}

// Delete
if (isset($_GET['delete']) && isset($_GET['csrf']) && verifyCSRFToken($_GET['csrf'])) {
    $id = (int)$_GET['delete'];
    db()->delete('contact_messages', 'id = ?', [$id]);
    Auth::logAction($_SESSION['user_id'], 'delete', 'contact_messages', $id);
    $_SESSION['flash_message'] = 'Мессеж устгагдлаа';
    $_SESSION['flash_type'] = 'success';
    redirect('messages.php');
}

// View single message
$viewMessage = null;
if (isset($_GET['view'])) {
    $viewMessage = db()->fetchOne("SELECT * FROM contact_messages WHERE id = ?", [(int)$_GET['view']]);
    if ($viewMessage && !$viewMessage['is_read']) {
        db()->update('contact_messages', ['is_read' => 1], 'id = ?', [$viewMessage['id']]);
    }
}

// Fetch messages
$filter = $_GET['filter'] ?? 'all';
$where = "1=1";
if ($filter === 'unread') {
    $where .= " AND is_read = 0";
}

$messages = db()->fetchAll("SELECT * FROM contact_messages WHERE $where ORDER BY created_at DESC");

$unreadCount = db()->fetchColumn("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0");

require_once __DIR__ . '/includes/header.php';
?>

<div class="grid" style="grid-template-columns: 350px 1fr; gap: 24px;">
    <!-- Messages List -->
    <div>
        <div class="tabs mb-3">
            <a href="?filter=all" class="tab <?php echo $filter === 'all' ? 'active' : ''; ?>">Бүгд</a>
            <a href="?filter=unread" class="tab <?php echo $filter === 'unread' ? 'active' : ''; ?>">
                Уншаагүй (<?php echo $unreadCount; ?>)
            </a>
        </div>
        
        <div class="card" style="padding: 0; max-height: 600px; overflow-y: auto;">
            <?php if (empty($messages)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-envelope fa-3x text-muted mb-3"></i>
                    <p class="text-muted">Мессеж байхгүй</p>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                    <a href="?view=<?php echo $msg['id']; ?>" 
                       class="flex gap-3" 
                       style="padding: 16px; border-bottom: 1px solid var(--border-color); <?php echo (!$msg['is_read'] ? 'background: rgba(255,165,0,0.05);' : ''); ?> <?php echo ($viewMessage && $viewMessage['id'] == $msg['id'] ? 'background: var(--bg-light);' : ''); ?>">
                        <div style="flex: 1; min-width: 0;">
                            <div class="flex justify-between items-center mb-1">
                                <strong style="<?php echo !$msg['is_read'] ? 'color: var(--text-dark);' : 'color: var(--text-light);'; ?>">
                                    <?php echo sanitize($msg['name']); ?>
                                </strong>
                                <small class="text-muted"><?php echo timeAgo($msg['created_at']); ?></small>
                            </div>
                            <p class="text-muted truncate" style="margin: 0; font-size: 0.875rem;">
                                <?php echo sanitize($msg['subject'] ?: substr($msg['message'], 0, 50)); ?>
                            </p>
                        </div>
                        <?php if (!$msg['is_read']): ?>
                            <span style="width: 8px; height: 8px; background: var(--primary); border-radius: 50%; flex-shrink: 0; margin-top: 6px;"></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Message Detail -->
    <div class="card" style="padding: 24px;">
        <?php if ($viewMessage): ?>
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h3 style="margin-bottom: 8px;">
                        <?php echo sanitize($viewMessage['subject'] ?: 'Гарчиггүй'); ?>
                    </h3>
                    <div class="flex gap-4 text-muted" style="font-size: 0.875rem;">
                        <span><i class="fas fa-user"></i> <?php echo sanitize($viewMessage['name']); ?></span>
                        <span><i class="fas fa-envelope"></i> <?php echo sanitize($viewMessage['email']); ?></span>
                        <?php if ($viewMessage['phone']): ?>
                            <span><i class="fas fa-phone"></i> <?php echo sanitize($viewMessage['phone']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex gap-2">
                    <a href="mailto:<?php echo $viewMessage['email']; ?>?subject=Re: <?php echo urlencode($viewMessage['subject'] ?? 'Da.am World'); ?>" 
                       class="btn btn-primary btn-sm">
                        <i class="fas fa-reply"></i> Хариу бичих
                    </a>
                    <a href="?delete=<?php echo $viewMessage['id']; ?>&csrf=<?php echo generateCSRFToken(); ?>" 
                       class="btn btn-outline btn-sm"
                       data-delete
                       data-name="энэ мессежийг">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </div>
            
            <div style="padding: 20px; background: var(--bg-light); border-radius: var(--radius); margin-bottom: 16px;">
                <?php echo nl2br(sanitize($viewMessage['message'])); ?>
            </div>
            
            <small class="text-muted">
                <i class="far fa-clock"></i>
                <?php echo date('Y.m.d H:i', strtotime($viewMessage['created_at'])); ?>
            </small>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-envelope-open fa-4x text-muted mb-3"></i>
                <h3>Мессеж сонгоно уу</h3>
                <p class="text-muted">Зүүн талаас мессеж сонгоод уншина уу</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

