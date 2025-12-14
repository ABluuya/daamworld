<?php
/**
 * Da.am World - Destinations Listing Page
 */

require_once __DIR__ . '/includes/database.php';

$page_title = 'Газар нутаг';
$page_description = 'Монголын үзэсгэлэнт газар нутгуудыг судлаарай';

// Filters
$where = "is_active = 1";
$params = [];

if (!empty($_GET['region'])) {
    $where .= " AND region = ?";
    $params[] = $_GET['region'];
}

if (!empty($_GET['q'])) {
    $search = '%' . $_GET['q'] . '%';
    $where .= " AND (name LIKE ? OR name_en LIKE ? OR summary LIKE ?)";
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

$total = db()->fetchColumn("SELECT COUNT(*) FROM destinations WHERE $where", $params);
$totalPages = ceil($total / $limit);

$destinations = db()->fetchAll(
    "SELECT d.*, 
            (SELECT COUNT(*) FROM tours WHERE destination_id = d.id AND is_active = 1) as tour_count
     FROM destinations d 
     WHERE $where 
     ORDER BY d.is_featured DESC, d.view_count DESC 
     LIMIT $limit OFFSET $offset", 
    $params
);

// Get regions for filter
$regions = db()->fetchAll("SELECT DISTINCT region FROM destinations WHERE region IS NOT NULL AND is_active = 1 ORDER BY region");

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Header -->
<section style="background: linear-gradient(135deg, var(--primary), #E69500); padding: 60px 0; color: white;">
    <div class="container text-center">
        <h1 style="color: white;">Газар нутаг</h1>
        <p style="opacity: 0.9;">Монголын хамгийн үзэсгэлэнт газруудыг нээж илрүүлээрэй</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <!-- Filters -->
        <div class="flex justify-between items-center mb-4 flex-wrap gap-3">
            <form method="GET" class="flex gap-3 items-center">
                <select name="region" class="form-control" style="width: auto;" onchange="this.form.submit()">
                    <option value="">Бүх бүс нутаг</option>
                    <?php foreach ($regions as $r): ?>
                        <option value="<?php echo sanitize($r['region']); ?>" 
                                <?php echo ($_GET['region'] ?? '') == $r['region'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($r['region']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <input type="text" name="q" class="form-control" placeholder="Хайх..."
                       value="<?php echo sanitize($_GET['q'] ?? ''); ?>" style="width: 200px;">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-search"></i>
                </button>
            </form>
            
            <p class="text-muted" style="margin: 0;">Нийт <?php echo $total; ?> газар</p>
        </div>
        
        <?php if (empty($destinations)): ?>
            <div class="text-center py-5">
                <i class="fas fa-map-marker-alt fa-4x text-muted mb-4"></i>
                <h3>Газар олдсонгүй</h3>
                <a href="destinations.php" class="btn btn-primary mt-3">Бүгдийг үзэх</a>
            </div>
        <?php else: ?>
            <div class="grid grid-4">
                <?php foreach ($destinations as $dest): ?>
                    <a href="<?php echo SITE_URL; ?>/destination.php?slug=<?php echo $dest['slug']; ?>" class="destination-card">
                        <img src="<?php echo $dest['featured_image'] ? UPLOADS_URL . '/destinations/' . $dest['featured_image'] : 'https://images.unsplash.com/photo-1596401057633-54a8fe8ef647?w=400'; ?>" 
                             alt="<?php echo sanitize($dest['name']); ?>">
                        <div class="destination-card-content">
                            <h3><?php echo sanitize($dest['name']); ?></h3>
                            <span>
                                <?php echo sanitize($dest['region']); ?>
                                <?php if ($dest['tour_count']): ?>
                                    • <?php echo $dest['tour_count']; ?> аялал
                                <?php endif; ?>
                            </span>
                        </div>
                    </a>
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
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

