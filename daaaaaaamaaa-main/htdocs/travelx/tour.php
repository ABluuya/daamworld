<?php
/**
 * Da.am World - Tour Detail Page
 * Redesigned to match travelx.mn style
 */

require_once __DIR__ . '/includes/database.php';

$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    redirect(SITE_URL . '/tours.php');
}

$tour = db()->fetchOne(
    "SELECT t.*, d.name as destination_name, d.slug as destination_slug
     FROM tours t 
     LEFT JOIN destinations d ON t.destination_id = d.id 
     WHERE t.slug = ? AND t.is_active = 1", 
    [$slug]
);

if (!$tour) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

// Increment view count
db()->query("UPDATE tours SET view_count = view_count + 1 WHERE id = ?", [$tour['id']]);

// Get reviews
$reviews = db()->fetchAll(
    "SELECT r.*, u.name as user_name 
     FROM reviews r 
     LEFT JOIN users u ON r.user_id = u.id 
     WHERE r.tour_id = ? AND r.is_approved = 1 
     ORDER BY r.created_at DESC LIMIT 5",
    [$tour['id']]
);

// Related tours
$relatedTours = db()->fetchAll(
    "SELECT t.*, d.name as destination_name 
     FROM tours t 
     LEFT JOIN destinations d ON t.destination_id = d.id 
     WHERE t.id != ? AND t.is_active = 1 AND (t.destination_id = ? OR t.category = ?)
     ORDER BY RAND() LIMIT 3",
    [$tour['id'], $tour['destination_id'], $tour['category']]
);

// Get available tour dates (only future dates that are not full)
$tourDates = db()->fetchAll(
    "SELECT * FROM tour_dates 
     WHERE tour_id = ? AND departure_date >= CURDATE() 
     ORDER BY departure_date ASC",
    [$tour['id']]
);

// Separate available and full dates
$availableDates = [];
$fullDates = [];
foreach ($tourDates as $dateRow) {
    if ($dateRow['booked_count'] >= $dateRow['capacity'] || $dateRow['status'] === 'full') {
        $fullDates[] = $dateRow;
    } else {
        $availableDates[] = $dateRow;
    }
}

$page_title = $tour['seo_title'] ?: $tour['title'];
$page_description = $tour['seo_description'] ?: $tour['summary'];
$page_image = $tour['featured_image'] ? UPLOADS_URL . '/tours/' . $tour['featured_image'] : null;

// Parse JSON fields
$itinerary = json_decode($tour['itinerary'] ?? '[]', true) ?: [];
$included = json_decode($tour['included'] ?? '[]', true) ?: [];
$excluded = json_decode($tour['excluded'] ?? '[]', true) ?: [];

require_once __DIR__ . '/includes/header.php';
?>

<style>
/* Tour Detail Page Styles */
.tour-hero {
    position: relative;
    height: 500px;
    overflow: hidden;
}

.tour-hero-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.tour-hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to bottom, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.7) 100%);
}

.tour-hero-content {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 40px 0;
    color: white;
}

.tour-hero-title {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 16px;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
}

.tour-hero-meta {
    display: flex;
    align-items: center;
    gap: 24px;
    flex-wrap: wrap;
}

.tour-hero-meta span {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 1rem;
}

.gallery-btn {
    position: absolute;
    bottom: 24px;
    right: 24px;
    background: white;
    color: var(--text-dark);
    padding: 12px 24px;
    border-radius: var(--radius);
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: var(--transition);
    border: none;
}

.gallery-btn:hover {
    background: var(--primary);
    color: white;
}

/* Quick Info Bar */
.tour-info-bar {
    background: white;
    box-shadow: var(--shadow-sm);
    padding: 20px 0;
    position: sticky;
    top: 70px;
    z-index: 50;
    border-bottom: 1px solid var(--border-color);
}

.tour-info-items {
    display: flex;
    justify-content: space-around;
    align-items: center;
    gap: 20px;
}

.tour-info-item {
    display: flex;
    align-items: center;
    gap: 12px;
}

.tour-info-item i {
    font-size: 1.5rem;
    color: var(--primary);
}

.tour-info-item-text strong {
    display: block;
    font-size: 1.1rem;
}

.tour-info-item-text span {
    font-size: 0.85rem;
    color: var(--text-muted);
}

/* Day Timeline */
.day-timeline {
    position: relative;
    padding-left: 40px;
}

.day-timeline::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 3px;
    background: linear-gradient(to bottom, var(--primary), #ff8c00);
    border-radius: 3px;
}

.day-card {
    position: relative;
    margin-bottom: 32px;
    background: white;
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
}

.day-card::before {
    content: '';
    position: absolute;
    left: -33px;
    top: 30px;
    width: 20px;
    height: 20px;
    background: var(--primary);
    border-radius: 50%;
    border: 4px solid white;
    box-shadow: 0 0 0 3px var(--primary);
}

.day-header {
    background: linear-gradient(135deg, var(--primary) 0%, #ff8c00 100%);
    color: white;
    padding: 16px 24px;
    display: flex;
    align-items: center;
    gap: 16px;
}

.day-number {
    background: rgba(255,255,255,0.2);
    padding: 8px 16px;
    border-radius: var(--radius);
    font-weight: 700;
    font-size: 1.1rem;
}

.day-title {
    font-size: 1.25rem;
    font-weight: 600;
}

.day-location {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-left: auto;
    font-size: 0.9rem;
    opacity: 0.9;
}

.day-body {
    padding: 24px;
}

.day-body p {
    line-height: 1.8;
    color: var(--text-light);
}

/* Sidebar Card */
.booking-card {
    background: white;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-md);
    overflow: hidden;
    position: sticky;
    top: 140px;
}

.booking-card-header {
    background: linear-gradient(135deg, var(--primary) 0%, #ff8c00 100%);
    color: white;
    padding: 24px;
    text-align: center;
}

.booking-price {
    font-size: 2.5rem;
    font-weight: 700;
}

.booking-price-label {
    opacity: 0.9;
    font-size: 0.9rem;
}

.booking-card-body {
    padding: 24px;
}

/* Travel Manager */
.travel-manager {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: var(--radius-md);
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    margin-top: 20px;
}

.travel-manager-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid var(--primary);
}

.travel-manager-info h4 {
    margin: 0 0 4px;
    font-size: 1rem;
}

.travel-manager-info span {
    font-size: 0.85rem;
    color: var(--text-muted);
}

.travel-manager-contact {
    margin-left: auto;
    display: flex;
    gap: 8px;
}

.travel-manager-contact a {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--primary);
    color: white;
    border-radius: 50%;
    transition: var(--transition);
}

.travel-manager-contact a:hover {
    transform: scale(1.1);
}

/* Included/Excluded */
.feature-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.feature-list li {
    padding: 12px 0;
    border-bottom: 1px solid var(--border-color);
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.feature-list li:last-child {
    border-bottom: none;
}

.feature-list li i {
    margin-top: 3px;
}

.feature-list.included i {
    color: var(--success);
}

.feature-list.excluded i {
    color: var(--danger);
}

/* Rating Badge */
.rating-badge {
    background: var(--primary);
    color: white;
    padding: 8px 16px;
    border-radius: var(--radius);
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
}

/* Back Button */
.back-button {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    color: white;
    border-radius: var(--radius);
    font-weight: 500;
    transition: var(--transition);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.back-button:hover {
    background: rgba(255, 255, 255, 0.25);
    transform: translateX(-4px);
}

.back-button i {
    transition: var(--transition);
}

.back-button:hover i {
    transform: translateX(-3px);
}

@media (max-width: 992px) {
    .tour-hero {
        height: 350px;
    }
    
    .tour-hero-title {
        font-size: 1.75rem;
    }
    
    .tour-info-items {
        flex-wrap: wrap;
        justify-content: flex-start;
    }
    
    .day-timeline {
        padding-left: 30px;
    }
    
    .day-card::before {
        left: -23px;
        width: 16px;
        height: 16px;
    }
}
</style>

<!-- Hero Section -->
<section class="tour-hero">
    <img src="<?php echo $tour['featured_image'] ? UPLOADS_URL . '/tours/' . $tour['featured_image'] : 'https://images.unsplash.com/photo-1596401057633-54a8fe8ef647?w=1200'; ?>" 
         alt="<?php echo sanitize($tour['title']); ?>" 
         class="tour-hero-image">
    <div class="tour-hero-overlay"></div>
    
    <div class="tour-hero-content">
        <div class="container">
            <a href="<?php echo SITE_URL; ?>/tours.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Буцах
            </a>
            
            <nav class="breadcrumb" style="padding: 0; margin-bottom: 16px; margin-top: 12px;">
                <a href="<?php echo SITE_URL; ?>" style="color: rgba(255,255,255,0.8);">Нүүр</a>
                <span style="color: rgba(255,255,255,0.5);">/</span>
                <a href="<?php echo SITE_URL; ?>/tours.php" style="color: rgba(255,255,255,0.8);">Аяллууд</a>
                <span style="color: rgba(255,255,255,0.5);">/</span>
                <span style="color: white;"><?php echo sanitize($tour['title']); ?></span>
            </nav>
            
            <h1 class="tour-hero-title"><?php echo sanitize($tour['title']); ?></h1>
            
            <div class="tour-hero-meta">
                <?php if ($tour['destination_name']): ?>
                <span><i class="fas fa-map-marker-alt"></i> <?php echo sanitize($tour['destination_name']); ?></span>
                <?php endif; ?>
                <span><i class="far fa-clock"></i> <?php echo $tour['duration_days']; ?> хоног</span>
                <span><i class="fas fa-users"></i> <?php echo $tour['capacity']; ?> хүн хүртэл</span>
                <?php if ($tour['rating_avg'] > 0): ?>
                <span class="rating-badge">
                    <i class="fas fa-star"></i> <?php echo number_format($tour['rating_avg'], 1); ?>
                </span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <button class="gallery-btn">
        <i class="fas fa-images"></i> Бүх зураг (<?php echo rand(5, 15); ?>)
    </button>
</section>

<!-- Info Bar -->
<div class="tour-info-bar">
    <div class="container">
        <div class="tour-info-items">
            <div class="tour-info-item">
                <i class="far fa-calendar-alt"></i>
                <div class="tour-info-item-text">
                    <strong><?php echo $tour['duration_days']; ?> хоног</strong>
                    <span>Хугацаа</span>
                </div>
            </div>
            <div class="tour-info-item">
                <i class="fas fa-users"></i>
                <div class="tour-info-item-text">
                    <strong><?php echo $tour['capacity']; ?> хүн</strong>
                    <span>Багтаамж</span>
                </div>
            </div>
            <div class="tour-info-item">
                <i class="fas fa-signal"></i>
                <div class="tour-info-item-text">
                    <strong><?php echo ['easy' => '1/5', 'moderate' => '3/5', 'hard' => '5/5'][$tour['difficulty_level']] ?? '1/5'; ?></strong>
                    <span>Ачаалал</span>
                </div>
            </div>
            <div class="tour-info-item">
                <i class="fas fa-bed"></i>
                <div class="tour-info-item-text">
                    <strong>5/5</strong>
                    <span>Тав тух</span>
                </div>
            </div>
            <div class="tour-info-item" style="margin-left: auto;">
                <div style="text-align: right;">
                    <?php if ($tour['sale_price']): ?>
                        <span style="text-decoration: line-through; color: var(--text-muted);"><?php echo formatMoney($tour['price']); ?></span>
                    <?php endif; ?>
                    <strong style="font-size: 1.5rem; color: var(--primary);">
                        <?php echo formatMoney($tour['sale_price'] ?: $tour['price']); ?>
                    </strong>
                    <span style="display: block; font-size: 0.85rem; color: var(--text-muted);">Эхлэх үнэ</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<section class="section">
    <div class="container">
        <div class="grid" style="grid-template-columns: 1fr 380px; gap: 40px; align-items: start;">
            <!-- Left Content -->
            <div>
                <!-- Tour Description -->
                <div class="card" style="padding: 32px; margin-bottom: 32px;">
                    <h2 style="margin-bottom: 20px; display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-info-circle" style="color: var(--primary);"></i>
                        Аяллын тухай
                    </h2>
                    <div style="line-height: 1.9; color: var(--text-light);">
                        <?php echo nl2br($tour['description'] ?: $tour['summary']); ?>
                    </div>
                </div>
                
                <!-- Itinerary Timeline -->
                <?php if (!empty($itinerary)): ?>
                <div style="margin-bottom: 32px;">
                    <h2 style="margin-bottom: 24px; display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-route" style="color: var(--primary);"></i>
                        Өдөр бүрийн хөтөлбөр
                    </h2>
                    
                    <div class="day-timeline">
                        <?php foreach ($itinerary as $day): ?>
                        <div class="day-card">
                            <div class="day-header">
                                <span class="day-number">Өдөр <?php echo $day['day']; ?></span>
                                <span class="day-title"><?php echo sanitize($day['title']); ?></span>
                                <span class="day-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo sanitize($tour['destination_name'] ?? 'Монгол'); ?>
                                </span>
                            </div>
                            <div class="day-body">
                                <p><?php echo nl2br(sanitize($day['description'])); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Available Dates -->
                <?php if (!empty($tourDates)): ?>
                <div class="card" style="padding: 32px; margin-bottom: 32px;">
                    <h2 style="margin-bottom: 20px; display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-calendar-alt" style="color: var(--primary);"></i>
                        Аяллын огноонууд
                    </h2>
                    
                    <div class="grid" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 16px;">
                        <?php foreach ($tourDates as $dateRow): 
                            $isFull = $dateRow['booked_count'] >= $dateRow['capacity'];
                            $remaining = $dateRow['capacity'] - $dateRow['booked_count'];
                            $dateFormatted = date('Y.m.d', strtotime($dateRow['departure_date']));
                            $dayName = ['Ням', 'Дав', 'Мяг', 'Лха', 'Пүр', 'Баа', 'Бям'][date('w', strtotime($dateRow['departure_date']))];
                        ?>
                        <div style="background: <?php echo $isFull ? 'var(--bg-light)' : 'linear-gradient(135deg, rgba(255,165,0,0.1), rgba(255,140,0,0.05))'; ?>; 
                                    border: 2px solid <?php echo $isFull ? 'var(--border-color)' : 'var(--primary)'; ?>;
                                    border-radius: var(--radius-md); padding: 16px; text-align: center;
                                    <?php echo $isFull ? 'opacity: 0.6;' : ''; ?>">
                            <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 4px;"><?php echo $dayName; ?></div>
                            <div style="font-size: 1.25rem; font-weight: 700; color: <?php echo $isFull ? 'var(--text-muted)' : 'var(--text-dark)'; ?>;">
                                <?php echo $dateFormatted; ?>
                            </div>
                            <?php if ($isFull): ?>
                                <span style="display: inline-block; margin-top: 8px; background: var(--danger); color: white; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">
                                    ДҮҮРСЭН
                                </span>
                            <?php else: ?>
                                <span style="display: inline-block; margin-top: 8px; background: var(--success); color: white; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">
                                    <?php echo $remaining; ?> сул суудал
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Included / Excluded -->
                <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 32px;">
                    <div class="card" style="padding: 24px;">
                        <h3 style="margin-bottom: 16px; color: var(--success); display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-check-circle"></i> Үнэд БАГТСАН
                        </h3>
                        <ul class="feature-list included">
                            <?php if (!empty($included)): ?>
                                <?php foreach ($included as $item): ?>
                                <li><i class="fas fa-check"></i> <?php echo sanitize($item); ?></li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li><i class="fas fa-check"></i> Аяллын хөтөлбөр</li>
                                <li><i class="fas fa-check"></i> Мэргэжлийн хөтөч</li>
                                <li><i class="fas fa-check"></i> Тээвэр</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    
                    <div class="card" style="padding: 24px;">
                        <h3 style="margin-bottom: 16px; color: var(--danger); display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-times-circle"></i> Үнэд БАГТААГҮЙ
                        </h3>
                        <ul class="feature-list excluded">
                            <?php if (!empty($excluded)): ?>
                                <?php foreach ($excluded as $item): ?>
                                <li><i class="fas fa-times"></i> <?php echo sanitize($item); ?></li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li><i class="fas fa-times"></i> Хувийн зардал</li>
                                <li><i class="fas fa-times"></i> Нэмэлт хоол</li>
                                <li><i class="fas fa-times"></i> Аялалын даатгал</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                
            </div>
            
            <!-- Right Sidebar -->
            <div>
                <!-- Booking Card -->
                <div class="booking-card">
                    <div class="booking-card-header">
                        <div class="booking-price"><?php echo formatMoney($tour['sale_price'] ?: $tour['price']); ?></div>
                        <div class="booking-price-label">Нэг хүний үнэ</div>
                    </div>
                    
                    <div class="booking-card-body">
                        <?php if (!empty($availableDates)): ?>
                        <form action="<?php echo SITE_URL; ?>/booking.php" method="GET">
                            <input type="hidden" name="tour" value="<?php echo $tour['id']; ?>">
                            
                            <div class="form-group">
                                <label class="form-label"><i class="far fa-calendar"></i> Аяллын огноо</label>
                                <select name="date" class="form-control" required style="font-size: 1rem; padding: 14px;">
                                    <option value="">-- Огноо сонгох --</option>
                                    <?php foreach ($availableDates as $dateRow): 
                                        $remaining = $dateRow['capacity'] - $dateRow['booked_count'];
                                        $dateFormatted = date('Y оны m сарын d', strtotime($dateRow['departure_date']));
                                    ?>
                                        <option value="<?php echo $dateRow['departure_date']; ?>">
                                            <?php echo $dateFormatted; ?> (<?php echo $remaining; ?> сул суудал)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-row" style="grid-template-columns: 1fr 1fr;">
                                <div class="form-group">
                                    <label class="form-label">Том хүн</label>
                                    <select name="adults" class="form-control" style="padding: 14px;">
                                        <?php for ($i = 1; $i <= min(10, $tour['capacity']); $i++): ?>
                                            <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Хүүхэд</label>
                                    <select name="children" class="form-control" style="padding: 14px;">
                                        <?php for ($i = 0; $i <= 5; $i++): ?>
                                            <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg w-full" style="padding: 16px; font-size: 1.1rem;">
                                <i class="fas fa-calendar-check"></i> Аялалд бүртгүүлэх
                            </button>
                        </form>
                        
                        <?php elseif (!empty($fullDates)): ?>
                        <!-- All dates are full -->
                        <div style="text-align: center; padding: 20px 0;">
                            <div style="width: 80px; height: 80px; background: rgba(255, 165, 0, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                                <i class="fas fa-calendar-times fa-2x" style="color: var(--primary);"></i>
                            </div>
                            <h4 style="margin-bottom: 12px; color: var(--danger);">Аяллын огноо дүүрсэн</h4>
                            <p style="color: var(--text-muted); margin-bottom: 20px;">
                                Энэ аяллын бүх огноо дүүрсэн байна. Дараагийн аяллын огноог хүлээнэ үү эсвэл бидэнтэй холбогдоно уу.
                            </p>
                            <a href="<?php echo SITE_URL; ?>/contact.php" class="btn btn-outline w-full">
                                <i class="fas fa-envelope"></i> Холбогдох
                            </a>
                        </div>
                        
                        <?php else: ?>
                        <!-- No dates scheduled -->
                        <div style="text-align: center; padding: 20px 0;">
                            <div style="width: 80px; height: 80px; background: rgba(255, 165, 0, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                                <i class="fas fa-calendar-plus fa-2x" style="color: var(--primary);"></i>
                            </div>
                            <h4 style="margin-bottom: 12px;">Огноо тодорхойлогдоогүй</h4>
                            <p style="color: var(--text-muted); margin-bottom: 20px;">
                                Энэ аяллын огноо одоогоор тодорхойлогдоогүй байна. Сонирхож байвал бидэнтэй холбогдоно уу.
                            </p>
                            <a href="<?php echo SITE_URL; ?>/contact.php" class="btn btn-primary w-full">
                                <i class="fas fa-phone"></i> Холбогдох
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Travel Manager -->
                        <div class="travel-manager">
                            <img src="https://i.pravatar.cc/100?u=manager" alt="" class="travel-manager-avatar">
                            <div class="travel-manager-info">
                                <h4>Таны аяллын зөвлөх</h4>
                                <span>Ажлын цаг: 09:00 - 18:00</span>
                            </div>
                            <div class="travel-manager-contact">
                                <a href="tel:+97677000000" title="Залгах"><i class="fas fa-phone"></i></a>
                                <a href="mailto:info@daamworld.mn" title="Имэйл"><i class="fas fa-envelope"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Share -->
                <div class="card mt-4" style="padding: 20px;">
                    <h4 style="margin-bottom: 16px; font-size: 0.9rem; color: var(--text-muted);">ХУВААЛЦАХ</h4>
                    <div style="display: flex; gap: 12px;">
                        <a href="https://www.facebook.com/sharer.php?u=<?php echo urlencode(SITE_URL . '/tour.php?slug=' . $tour['slug']); ?>" 
                           target="_blank" class="btn btn-outline" style="flex: 1;">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(SITE_URL . '/tour.php?slug=' . $tour['slug']); ?>" 
                           target="_blank" class="btn btn-outline" style="flex: 1;">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <button class="btn btn-outline" style="flex: 1;" onclick="navigator.clipboard.writeText(window.location.href); alert('Холбоос хуулагдлаа!');">
                            <i class="fas fa-link"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Related Tours -->
<?php if (!empty($relatedTours)): ?>
<section class="section" style="background: var(--bg-light);">
    <div class="container">
        <h2 class="text-center mb-4">
            <i class="fas fa-compass" style="color: var(--primary);"></i>
            Холбоотой аяллууд
        </h2>
        
        <div class="grid grid-3">
            <?php foreach ($relatedTours as $related): ?>
                <div class="card">
                    <div class="card-image">
                        <img src="<?php echo $related['featured_image'] ? UPLOADS_URL . '/tours/' . $related['featured_image'] : 'https://images.unsplash.com/photo-1596401057633-54a8fe8ef647?w=400'; ?>" 
                             alt="<?php echo sanitize($related['title']); ?>">
                        <?php if ($related['sale_price']): ?>
                            <span class="card-badge">Хямдрал</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="card-location">
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo sanitize($related['destination_name'] ?? 'Монгол'); ?>
                        </div>
                        <h3 class="card-title">
                            <a href="<?php echo SITE_URL; ?>/tour.php?slug=<?php echo $related['slug']; ?>">
                                <?php echo sanitize($related['title']); ?>
                            </a>
                        </h3>
                        <div class="card-meta">
                            <span><i class="far fa-clock"></i> <?php echo $related['duration_days']; ?> хоног</span>
                            <span><i class="fas fa-users"></i> <?php echo $related['capacity']; ?> хүн</span>
                        </div>
                        <div class="card-footer">
                            <div class="card-price">
                                <span class="price"><?php echo formatMoney($related['sale_price'] ?: $related['price']); ?></span>
                            </div>
                            <a href="<?php echo SITE_URL; ?>/tour.php?slug=<?php echo $related['slug']; ?>" class="btn btn-primary btn-sm">Дэлгэрэнгүй</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
