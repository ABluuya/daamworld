<?php
/**
 * Da.am World - Tours Listing Page
 */

require_once __DIR__ . '/includes/database.php';

$page_title = 'Аяллууд';
$page_description = 'Монголын хамгийн сайн аяллуудыг үзэж, захиалаарай';

// Filters
$where = "t.is_active = 1";
$params = [];

// Destination filter
if (!empty($_GET['destination'])) {
    $where .= " AND t.destination_id = ?";
    $params[] = (int)$_GET['destination'];
}

// Category filter
if (!empty($_GET['category'])) {
    $where .= " AND t.category = ?";
    $params[] = $_GET['category'];
}

// Duration filter
if (!empty($_GET['duration'])) {
    switch ($_GET['duration']) {
        case '1-3':
            $where .= " AND t.duration_days BETWEEN 1 AND 3";
            break;
        case '4-7':
            $where .= " AND t.duration_days BETWEEN 4 AND 7";
            break;
        case '8+':
            $where .= " AND t.duration_days >= 8";
            break;
    }
}

// Price filter
if (!empty($_GET['price_min'])) {
    $where .= " AND COALESCE(t.sale_price, t.price) >= ?";
    $params[] = (int)$_GET['price_min'];
}
if (!empty($_GET['price_max'])) {
    $where .= " AND COALESCE(t.sale_price, t.price) <= ?";
    $params[] = (int)$_GET['price_max'];
}

// Search
if (!empty($_GET['q'])) {
    $search = '%' . $_GET['q'] . '%';
    $where .= " AND (t.title LIKE ? OR t.title_en LIKE ? OR t.summary LIKE ?)";
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

// Sorting
$orderBy = "t.is_featured DESC, t.created_at DESC";
if (!empty($_GET['sort'])) {
    switch ($_GET['sort']) {
        case 'price_low':
            $orderBy = "COALESCE(t.sale_price, t.price) ASC";
            break;
        case 'price_high':
            $orderBy = "COALESCE(t.sale_price, t.price) DESC";
            break;
        case 'rating':
            $orderBy = "t.rating_avg DESC";
            break;
        case 'popular':
            $orderBy = "t.view_count DESC";
            break;
        case 'duration':
            $orderBy = "t.duration_days ASC";
            break;
    }
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$total = db()->fetchColumn("SELECT COUNT(*) FROM tours t WHERE $where", $params);
$totalPages = ceil($total / $limit);

$tours = db()->fetchAll(
    "SELECT t.*, d.name as destination_name 
     FROM tours t 
     LEFT JOIN destinations d ON t.destination_id = d.id 
     WHERE $where 
     ORDER BY $orderBy 
     LIMIT $limit OFFSET $offset", 
    $params
);

// Get filter options
$destinations = db()->fetchAll("SELECT id, name FROM destinations WHERE is_active = 1 ORDER BY name");
$categories = [
    'adventure' => 'Адал явдал',
    'nature' => 'Байгаль',
    'cultural' => 'Соёл',
    'wildlife' => 'Амьтан',
    'historical' => 'Түүх'
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Header -->
<section class="section" style="background: linear-gradient(135deg, rgba(255,165,0,0.1), rgba(255,165,0,0.02)); padding: 40px 0;">
    <div class="container">
        <nav class="breadcrumb">
            <a href="<?php echo SITE_URL; ?>">Нүүр</a>
            <span>/</span>
            <span>Аяллууд</span>
        </nav>
        <h1>Бүх аяллууд</h1>
        <p class="text-muted">Нийт <?php echo $total; ?> аялал олдлоо</p>
    </div>
</section>

<section class="section" style="padding-top: 0;">
    <div class="container">
        <div class="grid" style="grid-template-columns: 280px 1fr; gap: 32px;">
            <!-- Filters Sidebar -->
            <aside>
                <form method="GET" class="form-card" style="position: sticky; top: 90px;">
                    <div class="form-card-header">
                        <h3 style="margin: 0;">Шүүлтүүр</h3>
                    </div>
                    <div class="form-card-body">
                        <!-- Search -->
                        <div class="form-group">
                            <label class="form-label">Хайлт</label>
                            <input type="text" name="q" class="form-control" placeholder="Аялал хайх..."
                                   value="<?php echo sanitize($_GET['q'] ?? ''); ?>">
                        </div>
                        
                        <!-- Destination -->
                        <div class="form-group">
                            <label class="form-label">Газар нутаг</label>
                            <select name="destination" class="form-control">
                                <option value="">Бүгд</option>
                                <?php foreach ($destinations as $dest): ?>
                                    <option value="<?php echo $dest['id']; ?>" 
                                            <?php echo ($_GET['destination'] ?? '') == $dest['id'] ? 'selected' : ''; ?>>
                                        <?php echo sanitize($dest['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Category -->
                        <div class="form-group">
                            <label class="form-label">Категори</label>
                            <select name="category" class="form-control">
                                <option value="">Бүгд</option>
                                <?php foreach ($categories as $key => $label): ?>
                                    <option value="<?php echo $key; ?>"
                                            <?php echo ($_GET['category'] ?? '') == $key ? 'selected' : ''; ?>>
                                        <?php echo $label; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Duration -->
                        <div class="form-group">
                            <label class="form-label">Хугацаа</label>
                            <select name="duration" class="form-control">
                                <option value="">Бүгд</option>
                                <option value="1-3" <?php echo ($_GET['duration'] ?? '') == '1-3' ? 'selected' : ''; ?>>1-3 хоног</option>
                                <option value="4-7" <?php echo ($_GET['duration'] ?? '') == '4-7' ? 'selected' : ''; ?>>4-7 хоног</option>
                                <option value="8+" <?php echo ($_GET['duration'] ?? '') == '8+' ? 'selected' : ''; ?>>8+ хоног</option>
                            </select>
                        </div>
                        
                        <!-- Price Range -->
                        <div class="form-group">
                            <label class="form-label">Үнэ (₮)</label>
                            <div class="flex gap-2">
                                <input type="number" name="price_min" class="form-control" placeholder="Хамгийн бага"
                                       value="<?php echo $_GET['price_min'] ?? ''; ?>">
                                <input type="number" name="price_max" class="form-control" placeholder="Хамгийн их"
                                       value="<?php echo $_GET['price_max'] ?? ''; ?>">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-full">
                            <i class="fas fa-filter"></i> Шүүх
                        </button>
                        
                        <?php if (!empty($_GET)): ?>
                            <a href="tours.php" class="btn btn-outline w-full mt-2">Цэвэрлэх</a>
                        <?php endif; ?>
                    </div>
                </form>
            </aside>
            
            <!-- Tours Grid -->
            <div>
                <!-- Sort -->
                <div class="flex justify-between items-center mb-4">
                    <p class="text-muted" style="margin: 0;">
                        <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total); ?> / <?php echo $total; ?> аялал
                    </p>
                    
                    <form class="flex items-center gap-2">
                        <?php foreach ($_GET as $key => $value): ?>
                            <?php if ($key !== 'sort' && $key !== 'page'): ?>
                                <input type="hidden" name="<?php echo $key; ?>" value="<?php echo sanitize($value); ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        
                        <label style="white-space: nowrap;">Эрэмбэлэх:</label>
                        <select name="sort" class="form-control" style="width: auto;" onchange="this.form.submit()">
                            <option value="">Онцлох</option>
                            <option value="price_low" <?php echo ($_GET['sort'] ?? '') == 'price_low' ? 'selected' : ''; ?>>Үнэ: Бага → Их</option>
                            <option value="price_high" <?php echo ($_GET['sort'] ?? '') == 'price_high' ? 'selected' : ''; ?>>Үнэ: Их → Бага</option>
                            <option value="rating" <?php echo ($_GET['sort'] ?? '') == 'rating' ? 'selected' : ''; ?>>Үнэлгээ</option>
                            <option value="popular" <?php echo ($_GET['sort'] ?? '') == 'popular' ? 'selected' : ''; ?>>Алдартай</option>
                            <option value="duration" <?php echo ($_GET['sort'] ?? '') == 'duration' ? 'selected' : ''; ?>>Хугацаа</option>
                        </select>
                    </form>
                </div>
                
                <?php if (empty($tours)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-search fa-4x text-muted mb-4"></i>
                        <h3>Аялал олдсонгүй</h3>
                        <p class="text-muted">Өөр шүүлтүүр ашиглаж үзнэ үү</p>
                        <a href="tours.php" class="btn btn-primary mt-3">Бүх аяллыг үзэх</a>
                    </div>
                <?php else: ?>
                    <div class="grid grid-3">
                        <?php foreach ($tours as $tour): ?>
                            <div class="card">
                                <div class="card-image">
                                    <img src="<?php echo $tour['featured_image'] ? UPLOADS_URL . '/tours/' . $tour['featured_image'] : 'https://images.unsplash.com/photo-1596401057633-54a8fe8ef647?w=400'; ?>" 
                                         alt="<?php echo sanitize($tour['title']); ?>">
                                    
                                    <?php if ($tour['sale_price']): ?>
                                        <span class="card-badge sale">
                                            -<?php echo round((1 - $tour['sale_price'] / $tour['price']) * 100); ?>%
                                        </span>
                                    <?php elseif ($tour['is_featured']): ?>
                                        <span class="card-badge">Онцлох</span>
                                    <?php endif; ?>
                                    
                                    <div class="card-wishlist" data-tour-id="<?php echo $tour['id']; ?>">
                                        <i class="far fa-heart"></i>
                                    </div>
                                </div>
                                
                                <div class="card-body">
                                    <div class="card-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo sanitize($tour['destination_name'] ?? 'Монгол'); ?>
                                    </div>
                                    
                                    <h3 class="card-title">
                                        <a href="<?php echo SITE_URL; ?>/tour.php?slug=<?php echo $tour['slug']; ?>">
                                            <?php echo sanitize($tour['title']); ?>
                                        </a>
                                    </h3>
                                    
                                    <div class="card-rating">
                                        <span class="stars">
                                            <?php 
                                            $rating = $tour['rating_avg'] ?: 5;
                                            for ($i = 1; $i <= 5; $i++):
                                                echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                            endfor;
                                            ?>
                                        </span>
                                        <span>(<?php echo $tour['review_count']; ?>)</span>
                                    </div>
                                    
                                    <div class="card-meta">
                                        <span><i class="far fa-clock"></i> <?php echo $tour['duration_days']; ?> хоног</span>
                                        <span><i class="fas fa-users"></i> <?php echo $tour['capacity']; ?></span>
                                    </div>
                                    
                                    <div class="card-footer">
                                        <div class="card-price">
                                            <?php if ($tour['sale_price']): ?>
                                                <span class="price"><?php echo formatMoney($tour['sale_price']); ?></span>
                                                <span class="old-price"><?php echo formatMoney($tour['price']); ?></span>
                                            <?php else: ?>
                                                <span class="price"><?php echo formatMoney($tour['price']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <a href="<?php echo SITE_URL; ?>/tour.php?slug=<?php echo $tour['slug']; ?>" class="btn btn-primary btn-sm">
                                            Дэлгэрэнгүй
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <nav class="pagination mt-5">
                            <?php if ($page > 1): ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <?php if ($i == $page): ?>
                                    <span class="active"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

