<?php
/**
 * Da.am World Admin - Blog Posts Management
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$page_title = 'Блог нийтлэлүүд';
$page_actions = '<a href="blog-edit.php" class="btn btn-primary"><i class="fas fa-plus"></i> Шинэ нийтлэл</a>';

// Handle delete
if (isset($_GET['delete']) && isset($_GET['csrf']) && verifyCSRFToken($_GET['csrf'])) {
    $id = (int)$_GET['delete'];
    db()->delete('blog_posts', 'id = ?', [$id]);
    Auth::logAction($_SESSION['user_id'], 'delete', 'blog_posts', $id);
    $_SESSION['flash_message'] = 'Нийтлэл устгагдлаа';
    $_SESSION['flash_type'] = 'success';
    redirect('blog.php');
}

// Toggle publish
if (isset($_GET['toggle']) && isset($_GET['csrf']) && verifyCSRFToken($_GET['csrf'])) {
    $id = (int)$_GET['toggle'];
    $post = db()->fetchOne("SELECT is_published FROM blog_posts WHERE id = ?", [$id]);
    if ($post) {
        $newStatus = $post['is_published'] ? 0 : 1;
        db()->update('blog_posts', [
            'is_published' => $newStatus,
            'published_at' => $newStatus ? date('Y-m-d H:i:s') : null
        ], 'id = ?', [$id]);
        Auth::logAction($_SESSION['user_id'], $newStatus ? 'publish' : 'unpublish', 'blog_posts', $id);
    }
    redirect('blog.php');
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$total = db()->fetchColumn("SELECT COUNT(*) FROM blog_posts");

$posts = db()->fetchAll(
    "SELECT p.*, u.name as author_name 
     FROM blog_posts p 
     LEFT JOIN users u ON p.author_id = u.id 
     ORDER BY p.created_at DESC 
     LIMIT $limit OFFSET $offset"
);

$totalPages = ceil($total / $limit);

require_once __DIR__ . '/includes/header.php';
?>

<div class="data-table-container">
    <table class="data-table">
        <thead>
            <tr>
                <th>Нийтлэл</th>
                <th>Зохиогч</th>
                <th>Ангилал</th>
                <th>Төлөв</th>
                <th>Үзэлт</th>
                <th>Огноо</th>
                <th class="actions-col">Үйлдэл</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($posts)): ?>
                <tr>
                    <td colspan="7" class="text-center py-5">
                        <i class="fas fa-newspaper fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Нийтлэл байхгүй байна</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <tr>
                        <td>
                            <div class="item-cell">
                                <img src="<?php echo $post['featured_image'] ? UPLOADS_URL . '/blog/' . $post['featured_image'] : 'https://via.placeholder.com/50'; ?>" alt="">
                                <div class="item-cell-info">
                                    <strong><?php echo sanitize($post['title']); ?></strong>
                                    <span>/<?php echo $post['slug']; ?></span>
                                </div>
                            </div>
                        </td>
                        <td><?php echo sanitize($post['author_name'] ?? '-'); ?></td>
                        <td><?php echo sanitize($post['category'] ?? '-'); ?></td>
                        <td>
                            <?php if ($post['is_published']): ?>
                                <span class="badge badge-success">Нийтлэгдсэн</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Ноорог</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo number_format($post['view_count']); ?></td>
                        <td>
                            <?php echo $post['published_at'] ? date('Y.m.d', strtotime($post['published_at'])) : date('Y.m.d', strtotime($post['created_at'])); ?>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="blog-edit.php?id=<?php echo $post['id']; ?>" class="table-action edit" title="Засах">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="blog.php?toggle=<?php echo $post['id']; ?>&csrf=<?php echo generateCSRFToken(); ?>" 
                                   class="table-action" 
                                   title="<?php echo $post['is_published'] ? 'Нуух' : 'Нийтлэх'; ?>">
                                    <i class="fas fa-<?php echo $post['is_published'] ? 'eye-slash' : 'eye'; ?>"></i>
                                </a>
                                <a href="blog.php?delete=<?php echo $post['id']; ?>&csrf=<?php echo generateCSRFToken(); ?>" 
                                   class="table-action delete" 
                                   data-delete
                                   data-name="<?php echo sanitize($post['title']); ?>"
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
            <div class="data-table-info">Нийт <?php echo $total; ?> нийтлэл</div>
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

