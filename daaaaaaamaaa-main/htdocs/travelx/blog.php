<?php
/**
 * Da.am World - Blog Page
 */

require_once __DIR__ . '/includes/database.php';

$page_title = 'Блог';
$page_description = 'Аяллын зөвлөмж, мэдээ мэдээлэл';

// Filters
$where = "p.is_published = 1";
$params = [];

if (!empty($_GET['category'])) {
    $where .= " AND p.category = ?";
    $params[] = $_GET['category'];
}

if (!empty($_GET['q'])) {
    $search = '%' . $_GET['q'] . '%';
    $where .= " AND (p.title LIKE ? OR p.excerpt LIKE ?)";
    $params[] = $search;
    $params[] = $search;
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 9;
$offset = ($page - 1) * $limit;

$total = db()->fetchColumn("SELECT COUNT(*) FROM blog_posts p WHERE $where", $params);
$totalPages = ceil($total / $limit);

$posts = db()->fetchAll(
    "SELECT p.*, u.name as author_name 
     FROM blog_posts p 
     LEFT JOIN users u ON p.author_id = u.id 
     WHERE $where 
     ORDER BY p.published_at DESC 
     LIMIT $limit OFFSET $offset", 
    $params
);

// Get categories
$categories = db()->fetchAll(
    "SELECT category, COUNT(*) as count 
     FROM blog_posts 
     WHERE is_published = 1 AND category IS NOT NULL 
     GROUP BY category ORDER BY count DESC"
);

// Get recent posts for sidebar
$recentPosts = db()->fetchAll(
    "SELECT id, title, slug, published_at, featured_image 
     FROM blog_posts 
     WHERE is_published = 1 
     ORDER BY published_at DESC LIMIT 5"
);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Header -->
<section style="background: linear-gradient(135deg, var(--primary), #E69500); padding: 60px 0; color: white;">
    <div class="container text-center">
        <h1 style="color: white;">Блог</h1>
        <p style="opacity: 0.9;">Аяллын зөвлөмж, туршлага, мэдээ мэдээлэл</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="grid" style="grid-template-columns: 1fr 300px; gap: 40px;">
            <!-- Posts Grid -->
            <div>
                <?php if (empty($posts)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-newspaper fa-4x text-muted mb-4"></i>
                        <h3>Нийтлэл олдсонгүй</h3>
                        <p class="text-muted">Удахгүй шинэ нийтлэлүүд нэмэгдэнэ</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-2" style="gap: 32px;">
                        <?php foreach ($posts as $post): ?>
                            <article class="card">
                                <div class="card-image">
                                    <img src="<?php echo $post['featured_image'] ? UPLOADS_URL . '/blog/' . $post['featured_image'] : 'https://images.unsplash.com/photo-1596401057633-54a8fe8ef647?w=400'; ?>" 
                                         alt="<?php echo sanitize($post['title']); ?>">
                                    <?php if ($post['category']): ?>
                                        <span class="card-badge"><?php echo sanitize($post['category']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body">
                                    <div class="flex items-center gap-4 mb-3" style="font-size: 0.875rem; color: var(--text-muted);">
                                        <span><i class="far fa-calendar"></i> <?php echo date('Y.m.d', strtotime($post['published_at'])); ?></span>
                                        <span><i class="far fa-user"></i> <?php echo sanitize($post['author_name']); ?></span>
                                    </div>
                                    <h3 class="card-title">
                                        <a href="<?php echo SITE_URL; ?>/blog-post.php?slug=<?php echo $post['slug']; ?>">
                                            <?php echo sanitize($post['title']); ?>
                                        </a>
                                    </h3>
                                    <p class="line-clamp-3"><?php echo sanitize($post['excerpt']); ?></p>
                                    <a href="<?php echo SITE_URL; ?>/blog-post.php?slug=<?php echo $post['slug']; ?>" class="btn btn-outline btn-sm">
                                        Дэлгэрэнгүй <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <nav class="pagination mt-5">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if ($i == $page): ?>
                                    <span class="active"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar -->
            <aside>
                <!-- Search -->
                <div class="card mb-4" style="padding: 20px;">
                    <h4 style="margin-bottom: 16px;">Хайлт</h4>
                    <form method="GET">
                        <div class="flex gap-2">
                            <input type="text" name="q" class="form-control" placeholder="Хайх..."
                                   value="<?php echo sanitize($_GET['q'] ?? ''); ?>">
                            <button type="submit" class="btn btn-primary btn-icon">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Categories -->
                <?php if (!empty($categories)): ?>
                    <div class="card mb-4" style="padding: 20px;">
                        <h4 style="margin-bottom: 16px;">Ангилал</h4>
                        <ul style="list-style: none;">
                            <li style="padding: 8px 0; border-bottom: 1px solid var(--border-color);">
                                <a href="<?php echo SITE_URL; ?>/blog.php" class="flex justify-between">
                                    <span>Бүгд</span>
                                    <span class="text-muted"><?php echo $total; ?></span>
                                </a>
                            </li>
                            <?php foreach ($categories as $cat): ?>
                                <li style="padding: 8px 0; border-bottom: 1px solid var(--border-color);">
                                    <a href="?category=<?php echo urlencode($cat['category']); ?>" class="flex justify-between">
                                        <span><?php echo sanitize($cat['category']); ?></span>
                                        <span class="text-muted"><?php echo $cat['count']; ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <!-- Recent Posts -->
                <?php if (!empty($recentPosts)): ?>
                    <div class="card" style="padding: 20px;">
                        <h4 style="margin-bottom: 16px;">Сүүлийн нийтлэлүүд</h4>
                        <?php foreach ($recentPosts as $recent): ?>
                            <div class="flex gap-3 mb-3" style="padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                                <img src="<?php echo $recent['featured_image'] ? UPLOADS_URL . '/blog/' . $recent['featured_image'] : 'https://via.placeholder.com/60'; ?>" 
                                     alt="" style="width: 60px; height: 60px; border-radius: var(--radius); object-fit: cover;">
                                <div>
                                    <a href="<?php echo SITE_URL; ?>/blog-post.php?slug=<?php echo $recent['slug']; ?>" 
                                       style="font-weight: 500; display: block; margin-bottom: 4px;">
                                        <?php echo sanitize($recent['title']); ?>
                                    </a>
                                    <small class="text-muted">
                                        <?php echo date('Y.m.d', strtotime($recent['published_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

