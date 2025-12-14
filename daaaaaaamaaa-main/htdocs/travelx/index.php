<?php
/**
 * Da.am World - Homepage
 * Нүүр хуудас
 */

require_once __DIR__ . '/includes/database.php';

$page_title = 'Нүүр хуудас';
$page_description = 'Монголын хамгийн сайн аяллууд - Таны дараагийн адал явдал эндээс';

// Fetch featured destinations
$destinations = db()->fetchAll(
    "SELECT * FROM destinations WHERE is_featured = 1 AND is_active = 1 ORDER BY view_count DESC LIMIT 4"
);

// Fetch featured tours
$tours = db()->fetchAll(
    "SELECT t.*, d.name as destination_name 
     FROM tours t 
     LEFT JOIN destinations d ON t.destination_id = d.id 
     WHERE t.is_featured = 1 AND t.is_active = 1 
     ORDER BY t.view_count DESC LIMIT 6"
);

// Fetch recent blog posts
$posts = db()->fetchAll(
    "SELECT p.*, u.name as author_name 
     FROM blog_posts p 
     LEFT JOIN users u ON p.author_id = u.id 
     WHERE p.is_published = 1 
     ORDER BY p.published_at DESC LIMIT 3"
);

// Fetch "Why Choose Us" features
$featuresJson = db()->fetchColumn("SELECT setting_value FROM site_settings WHERE setting_key = 'why_choose_us_features'");
$whyChooseUsFeatures = $featuresJson ? json_decode($featuresJson, true) : [
    ['icon' => 'fas fa-shield-alt', 'title' => 'Найдвартай', 'description' => 'Бүх аяллууд баталгаажсан, даатгалтай'],
    ['icon' => 'fas fa-dollar-sign', 'title' => 'Хямд үнэ', 'description' => 'Шилдэг үнийн санал, хямдралууд'],
    ['icon' => 'fas fa-headset', 'title' => '24/7 Дэмжлэг', 'description' => 'Аялалын турш тусламж авах боломжтой'],
    ['icon' => 'fas fa-star', 'title' => 'Өндөр чанар', 'description' => 'Туршлагатай хөтөч, тав тухтай үйлчилгээ'],
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero" style="background-image: url('https://images.unsplash.com/photo-1596401057633-54a8fe8ef647?w=1920');">
    <div class="container">
        <div class="hero-content">
            <h1>Монголын хамгийн сайн аяллууд</h1>
            <p>Таны дараагийн адал явдал эндээс эхлэнэ</p>
            
            <!-- Search Form -->
            <form action="<?php echo SITE_URL; ?>/search.php" method="GET" class="search-form">
                <div class="search-form-grid">
                    <div class="search-form-group">
                        <label>Хаашаа?</label>
                        <select name="destination" class="form-control">
                            <option value="">Бүх газар</option>
                            <?php foreach ($destinations as $dest): ?>
                                <option value="<?php echo $dest['id']; ?>"><?php echo sanitize($dest['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="search-form-group">
                        <label>Хэзээ?</label>
                        <input type="date" name="date" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="search-form-group">
                        <label>Зочид</label>
                        <select name="guests">
                            <option value="">Хүний тоо</option>
                            <?php for ($i = 1; $i <= 10; $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?> хүн</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="search-form-group" style="justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-search"></i> Аяллыг хайх
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Featured Destinations -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <h2>Алдартай газар нутгууд</h2>
            <p>Монголын хамгийн үзэсгэлэнт, түүхэн газруудыг судлаарай</p>
        </div>
        
        <div class="grid grid-4">
            <?php foreach ($destinations as $dest): ?>
                <a href="<?php echo SITE_URL; ?>/destination.php?slug=<?php echo $dest['slug']; ?>" class="destination-card">
                    <img src="<?php echo $dest['featured_image'] ? UPLOADS_URL . '/destinations/' . $dest['featured_image'] : 'https://images.unsplash.com/photo-1596401057633-54a8fe8ef647?w=400'; ?>" 
                         alt="<?php echo sanitize($dest['name']); ?>">
                    <div class="destination-card-content">
                        <h3><?php echo sanitize($dest['name']); ?></h3>
                        <span><?php echo sanitize($dest['region']); ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-5">
            <a href="<?php echo SITE_URL; ?>/destinations.php" class="btn btn-outline">
                Бүх газрыг үзэх <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- Popular Tours -->
<section class="section" style="background: var(--bg-light);">
    <div class="container">
        <div class="section-header">
            <h2>Онцлох аяллууд</h2>
            <p>Хамгийн их эрэлттэй, хэрэглэгчдийн үнэлгээ өндөртэй аяллууд</p>
        </div>
        
        <div class="grid grid-3">
            <?php foreach ($tours as $tour): ?>
                <div class="card">
                    <div class="card-image">
                        <img src="<?php echo $tour['featured_image'] ? UPLOADS_URL . '/tours/' . $tour['featured_image'] : 'https://images.unsplash.com/photo-1596401057633-54a8fe8ef647?w=400'; ?>" 
                             alt="<?php echo sanitize($tour['title']); ?>">
                        
                        <?php if ($tour['sale_price']): ?>
                            <span class="card-badge sale">Хямдрал</span>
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
                            <span>(<?php echo $tour['review_count']; ?> үнэлгээ)</span>
                        </div>
                        
                        <div class="card-meta">
                            <span><i class="far fa-clock"></i> <?php echo $tour['duration_days']; ?> хоног</span>
                            <span><i class="fas fa-users"></i> <?php echo $tour['capacity']; ?> хүртэл</span>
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
        
        <div class="text-center mt-5">
            <a href="<?php echo SITE_URL; ?>/tours.php" class="btn btn-primary">
                Бүх аяллыг үзэх <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- Why Choose Us -->
<?php if (!empty($whyChooseUsFeatures)): ?>
<section class="section">
    <div class="container">
        <div class="section-header">
            <h2>Яагаад биднийг сонгох вэ?</h2>
            <p>Da.am World нь танд хамгийн шилдэг аяллын үйлчилгээг санал болгоно</p>
        </div>
        
        <div class="grid grid-<?php echo min(count($whyChooseUsFeatures), 4); ?>">
            <?php foreach ($whyChooseUsFeatures as $feature): ?>
            <div class="text-center">
                <div style="width: 80px; height: 80px; background: rgba(255,165,0,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="<?php echo sanitize($feature['icon']); ?> fa-2x" style="color: var(--primary);"></i>
                </div>
                <h4><?php echo sanitize($feature['title']); ?></h4>
                <p><?php echo sanitize($feature['description']); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Latest Blog Posts -->
<?php if (!empty($posts)): ?>
<section class="section">
    <div class="container">
        <div class="section-header">
            <h2>Блогийн сүүлийн нийтлэлүүд</h2>
            <p>Аяллын зөвлөмж, мэдээлэл, туршлага</p>
        </div>
        
        <div class="grid grid-3">
            <?php foreach ($posts as $post): ?>
                <div class="card">
                    <div class="card-image">
                        <img src="<?php echo $post['featured_image'] ? UPLOADS_URL . '/blog/' . $post['featured_image'] : 'https://images.unsplash.com/photo-1596401057633-54a8fe8ef647?w=400'; ?>" 
                             alt="<?php echo sanitize($post['title']); ?>">
                    </div>
                    <div class="card-body">
                        <div class="card-location">
                            <i class="far fa-calendar"></i>
                            <?php echo date('Y.m.d', strtotime($post['published_at'])); ?>
                        </div>
                        <h3 class="card-title">
                            <a href="<?php echo SITE_URL; ?>/blog/<?php echo $post['slug']; ?>">
                                <?php echo sanitize($post['title']); ?>
                            </a>
                        </h3>
                        <p class="line-clamp-2"><?php echo sanitize($post['excerpt']); ?></p>
                        <a href="<?php echo SITE_URL; ?>/blog/<?php echo $post['slug']; ?>" class="btn btn-sm btn-outline">
                            Дэлгэрэнгүй <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-5">
            <a href="<?php echo SITE_URL; ?>/blog.php" class="btn btn-outline">
                Бүх нийтлэлийг үзэх <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

