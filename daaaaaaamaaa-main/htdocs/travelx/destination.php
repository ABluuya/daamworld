<?php
/**
 * Da.am World - Destination Detail Page
 */

require_once __DIR__ . '/includes/database.php';

$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    redirect(SITE_URL . '/destinations.php');
}

$destination = db()->fetchOne(
    "SELECT * FROM destinations WHERE slug = ? AND is_active = 1", 
    [$slug]
);

if (!$destination) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

// Increment view count
db()->query("UPDATE destinations SET view_count = view_count + 1 WHERE id = ?", [$destination['id']]);

// Get tours in this destination
$tours = db()->fetchAll(
    "SELECT * FROM tours WHERE destination_id = ? AND is_active = 1 ORDER BY is_featured DESC, view_count DESC LIMIT 6",
    [$destination['id']]
);

$page_title = $destination['seo_title'] ?: $destination['name'];
$page_description = $destination['seo_description'] ?: $destination['summary'];
$page_image = $destination['featured_image'] ? UPLOADS_URL . '/destinations/' . $destination['featured_image'] : null;

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="hero" style="background-image: url('<?php echo $destination['featured_image'] ? UPLOADS_URL . '/destinations/' . $destination['featured_image'] : 'https://images.unsplash.com/photo-1596401057633-54a8fe8ef647?w=1920'; ?>'); min-height: 400px;">
    <div class="container">
        <div class="hero-content">
            <nav class="breadcrumb" style="justify-content: center; padding: 0; margin-bottom: 20px;">
                <a href="<?php echo SITE_URL; ?>" style="color: rgba(255,255,255,0.8);">Нүүр</a>
                <span style="color: rgba(255,255,255,0.5);">/</span>
                <a href="<?php echo SITE_URL; ?>/destinations.php" style="color: rgba(255,255,255,0.8);">Газар нутаг</a>
                <span style="color: rgba(255,255,255,0.5);">/</span>
                <span style="color: white;"><?php echo sanitize($destination['name']); ?></span>
            </nav>
            
            <h1><?php echo sanitize($destination['name']); ?></h1>
            
            <?php if ($destination['name_en']): ?>
                <p style="opacity: 0.8; font-size: 1.25rem;"><?php echo sanitize($destination['name_en']); ?></p>
            <?php endif; ?>
            
            <div class="flex gap-4 justify-center mt-4" style="font-size: 0.9rem;">
                <?php if ($destination['region']): ?>
                    <span><i class="fas fa-map-marker-alt"></i> <?php echo sanitize($destination['region']); ?></span>
                <?php endif; ?>
                <span><i class="far fa-eye"></i> <?php echo number_format($destination['view_count']); ?> үзсэн</span>
            </div>
        </div>
    </div>
</section>

<!-- Content -->
<section class="section">
    <div class="container">
        <div class="grid" style="grid-template-columns: 2fr 1fr; gap: 40px; align-items: start;">
            <div>
                <!-- Description -->
                <div class="card" style="padding: 32px; margin-bottom: 32px;">
                    <h2>Тухай</h2>
                    <div class="content">
                        <?php echo nl2br($destination['description'] ?: $destination['summary']); ?>
                    </div>
                </div>
                
                <!-- Tours -->
                <?php if (!empty($tours)): ?>
                    <h2>Энэ газрын аяллууд</h2>
                    <div class="grid grid-2" style="margin-top: 20px;">
                        <?php foreach ($tours as $tour): ?>
                            <div class="card">
                                <div class="card-image">
                                    <img src="<?php echo $tour['featured_image'] ? UPLOADS_URL . '/tours/' . $tour['featured_image'] : 'https://images.unsplash.com/photo-1596401057633-54a8fe8ef647?w=400'; ?>" 
                                         alt="<?php echo sanitize($tour['title']); ?>">
                                    <?php if ($tour['sale_price']): ?>
                                        <span class="card-badge sale">Хямдрал</span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body">
                                    <h3 class="card-title">
                                        <a href="<?php echo SITE_URL; ?>/tour.php?slug=<?php echo $tour['slug']; ?>">
                                            <?php echo sanitize($tour['title']); ?>
                                        </a>
                                    </h3>
                                    <div class="card-meta">
                                        <span><i class="far fa-clock"></i> <?php echo $tour['duration_days']; ?> хоног</span>
                                    </div>
                                    <div class="card-price">
                                        <span class="price"><?php echo formatMoney($tour['sale_price'] ?: $tour['price']); ?></span>
                                        <?php if ($tour['sale_price']): ?>
                                            <span class="old-price"><?php echo formatMoney($tour['price']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="text-center mt-4">
                        <a href="<?php echo SITE_URL; ?>/tours.php?destination=<?php echo $destination['id']; ?>" class="btn btn-outline">
                            Бүх аяллыг үзэх <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar -->
            <div style="position: sticky; top: 90px;">
                <!-- Quick Info -->
                <div class="card" style="padding: 24px; margin-bottom: 20px;">
                    <h3>Мэдээлэл</h3>
                    
                    <div style="margin-top: 16px;">
                        <?php if ($destination['region']): ?>
                            <div class="flex items-center gap-3 mb-3" style="padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                                <i class="fas fa-map-marker-alt" style="color: var(--primary); width: 20px;"></i>
                                <div>
                                    <small class="text-muted">Бүс нутаг</small>
                                    <p style="margin: 0; font-weight: 500;"><?php echo sanitize($destination['region']); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="flex items-center gap-3 mb-3" style="padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                            <i class="fas fa-route" style="color: var(--primary); width: 20px;"></i>
                            <div>
                                <small class="text-muted">Аяллууд</small>
                                <p style="margin: 0; font-weight: 500;"><?php echo count($tours); ?> аялал</p>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-3">
                            <i class="fas fa-eye" style="color: var(--primary); width: 20px;"></i>
                            <div>
                                <small class="text-muted">Үзэлт</small>
                                <p style="margin: 0; font-weight: 500;"><?php echo number_format($destination['view_count']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Map -->
                <?php if ($destination['latitude'] && $destination['longitude']): ?>
                    <div class="card" style="padding: 24px;">
                        <h3>Байршил</h3>
                        <div style="margin-top: 16px; border-radius: var(--radius); overflow: hidden; height: 200px;">
                            <iframe 
                                src="https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d10000!2d<?php echo $destination['longitude']; ?>!3d<?php echo $destination['latitude']; ?>!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!5e0!3m2!1sen!2smn!4v1"
                                width="100%" 
                                height="100%" 
                                style="border:0;" 
                                allowfullscreen="" 
                                loading="lazy">
                            </iframe>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- CTA -->
                <div class="card mt-4" style="padding: 24px; background: linear-gradient(135deg, var(--primary), #E69500); color: white; text-align: center;">
                    <h3 style="color: white;">Аялалд бэлэн үү?</h3>
                    <p style="color: rgba(255,255,255,0.9); margin-bottom: 16px;">
                        <?php echo sanitize($destination['name']); ?>-руу аялал захиалах
                    </p>
                    <a href="<?php echo SITE_URL; ?>/tours.php?destination=<?php echo $destination['id']; ?>" class="btn btn-white">
                        <i class="fas fa-search"></i> Аялал хайх
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

